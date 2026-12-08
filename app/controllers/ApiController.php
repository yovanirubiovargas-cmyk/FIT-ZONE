<?php
$raiz = dirname(__DIR__, 2);
require_once $raiz . '/app/models/Tienda.php';
require_once $raiz . '/app/models/ConsultasTienda.php';
require_once $raiz . '/app/services/StripeService.php';

require_once __DIR__ . '/CuentaController.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$accion = $_GET['action'] ?? 'state';
try {
    $db = base();
    $cuerpo = $accion === 'photo' ? '' : file_get_contents('php://input', false, null, 0, 65537);
    if (strlen($cuerpo) > 65536) fallo('La solicitud es demasiado grande.',413);
    if ($accion === 'webhook') {
        recibirAvisoStripe($db, $cuerpo);
        responder(['ok'=>true]);
    }
    iniciarSesionTienda();
    if ($accion === 'avisos') responder(avisos($db));
    // clave publica para que el celular se pueda suscribir a las notificaciones
    if ($accion === 'vapid') {
        require_once $raiz . '/app/services/NotificacionesPush.php';
        $claves = clavesVapid();
        responder(['publica' => $claves['publica']]);
    }
    if ($accion === 'avatar' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $foto = obtenerFotoPerfil($db, isset($_SESSION['usuario']) ? (int) $_SESSION['usuario'] : null);
        if (!$foto) fallo('Sin foto.',404);
        header('Content-Type: ' . $foto['tipo']);
        echo $foto['foto'];
        exit;
    }
    if ($accion === 'admin' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        if (!esAdmin($db)) fallo('Acceso solo para administración.',403);
        $datosAdmin = datosAdministracion($db, true);
        responder(['promos'=>$datosAdmin['promociones'],
            'coupons'=>$datosAdmin['cupones'],
            'orders'=>$datosAdmin['pedidos']]);
    }
    if ($accion === 'state' && $_SERVER['REQUEST_METHOD'] === 'GET') responder(estado($db));
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fallo('Método no permitido.',405);
    if (!hash_equals($_SESSION['csrf'],$_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) fallo('Actualiza la página para continuar.',403);
    $datos = isset($_POST['pantalla']) ? $_POST : json_decode($cuerpo ?: '{}',true,512,JSON_THROW_ON_ERROR);
    if (!is_array($datos)) fallo('Solicitud inválida.');
    $extra = [];
    switch ($accion) {
        case 'coupon':
            $codigo = strtoupper(trim((string)($datos['code'] ?? '')));
            if (isset($_POST['quitar'])) $codigo = '';
            if ($codigo && !cuponEstaActivo($db, $codigo)) fallo('Este cupón no está activo.');
            $_SESSION['cupon'] = $codigo;
            break;
        case 'photo':
            if (!isset($_SESSION['usuario'])) fallo('Inicia sesión para guardar tu foto.',401);
            $archivo = $_FILES['foto'] ?? null;
            if (!$archivo || $archivo['error'] !== UPLOAD_ERR_OK || $archivo['size'] > 2*1024*1024) fallo('Elige una foto de hasta 2 MB.');
            $info = getimagesize($archivo['tmp_name']);
            if (!$info || !in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)) fallo('Elige una foto JPG, PNG o WebP.');
            guardarFotoPerfil($db, (int) $_SESSION['usuario'], file_get_contents($archivo['tmp_name']), $info['mime']);
            break;
        case 'manage':
            if (!esAdmin($db)) fallo('Acceso solo para administración.',403);
            require_once __DIR__ . '/PromocionesController.php';
            administrar($db,$datos);
            break;
        case 'register':
        case 'login':
            accederCuenta($db, $datos, $accion === 'register');
            break;
        case 'profile':
            editarCuenta($db, $datos);
            break;
        case 'logout':
            $_SESSION = ['propietario'=>bin2hex(random_bytes(24)),'csrf'=>bin2hex(random_bytes(32)),'carrito'=>[]];
            session_regenerate_id(true);
            break;
        case 'suscribir':
            require_once $raiz . '/app/services/NotificacionesPush.php';
            guardarSuscripcion($db, $datos);
            break;
        case 'probar-aviso':
            require_once $raiz . '/app/services/NotificacionesPush.php';
            enviarPush($db, 'Notificación de prueba de Fit Zone', $_SESSION['propietario'], $_SESSION['usuario'] ?? null);
            break;
        case 'agregar':
            $id = $datos['id'] ?? '';
            $talla = $datos['size'] ?? '';
            $linea = $id . '/' . $talla;
            $cantidadActual = $_SESSION['carrito'][$linea]['qty'] ?? 0;
            guardarCantidad($db, $id, $talla, $cantidadActual + 1);
            break;
        case 'cart':
            $cantidad = $datos['qty'] ?? null;
            if (isset($_POST['pantalla'])) $cantidad = filter_var($cantidad, FILTER_VALIDATE_INT);
            if (isset($_POST['quitar'])) $cantidad = 0;
            guardarCantidad($db, $datos['id'] ?? '', $datos['size'] ?? '', $cantidad);
            break;
        case 'envio':
            if (!$_SESSION['carrito']) fallo('Tu carrito está vacío.');
            $direccion = direccionDeEnvio($datos);
            $direccion['key'] = bin2hex(random_bytes(16));
            $_SESSION['envio'] = $direccion;
            break;
        case 'checkout':
            if (isset($_POST['pantalla'])) {
                if (!isset($_SESSION['envio']) || $_SESSION['envio']['key'] !== ($datos['key'] ?? '')) fallo('Vuelve a revisar el envío.');
                $datos = $_SESSION['envio'] + ['expectedNet' => $datos['expectedNet'] ?? -1];
            }
            $extra = cobrar($db,$datos);
            break;
        case 'confirm':
            $extra = confirmarRetorno($db, $datos);
            break;
        default:
            fallo('Acción no encontrada.',404);
    }
    if (isset($_POST['pantalla'])) {
        if (isset($extra['redirect'])) { header('Location: ' . $extra['redirect'], true, 303); exit; }
        $destinos = ['agregar'=>'bolsa','cart'=>'bolsa','coupon'=>'bolsa','envio'=>'resumen','checkout'=>'pago','manage'=>'admin'];
        if ($accion === 'checkout') {
            $_SESSION['recibo'] = $extra + ['demo'=>modo() === 'demo'];
            $_SESSION['vibrar'] = true;
        }
        $destino = $destinos[$accion] ?? 'perfil';
        header('Location: index.php?abrir=' . $destino, true, 303);
        exit;
    }
    responder($extra + estado($db));
} catch (JsonException $error) {
    fallo('El formato de la solicitud no es válido.',400);
} catch (Throwable $error) {
    error_log('Fit Zone: ' . $error->getMessage());
    fallo('No se pudo completar la operación. Inténtalo nuevamente.',500);
}
