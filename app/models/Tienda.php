<?php

require_once __DIR__ . '/Catalogo.php';
require_once dirname(__DIR__) . '/config/ajustes.php';

function responder(array $datos, int $codigo = 200) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function fallo(string $mensaje, int $codigo = 422) {
    if (isset($_POST['pantalla'], $_SESSION['csrf'])) {
        $_SESSION['mensaje'] = $mensaje;
        $volver = 'index.php?abrir=' . rawurlencode((string)$_POST['pantalla']);
        if ($_POST['pantalla'] === 'producto') $volver = 'index.php?prenda=' . rawurlencode($_POST['id'] ?? '');
        header('Location: ' . $volver, true, 303);
        exit;
    }
    if (($_GET['payment'] ?? '') === 'return' && basename($_SERVER['SCRIPT_NAME']) === 'index.php') {
        throw new DomainException($mensaje);
    }
    responder(['error' => $mensaje], $codigo);
}

function base(): PDO {
    // conexion a la base de datos
    $host = getenv('FITZONE_DB_HOST') ?: '127.0.0.1';
    $puerto = getenv('FITZONE_DB_PORT') ?: '3306';
    $nombre = getenv('FITZONE_DB_NAME') ?: 'fitzone_tienda';
    $usuario = getenv('FITZONE_DB_USER') ?: 'root';
    $clave = getenv('FITZONE_DB_PASS') ?: '';

    $dsn = "mysql:host={$host};port={$puerto};dbname={$nombre};charset=utf8mb4";
    $db = new PDO($dsn, $usuario, $clave, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    sincronizarCatalogo($db);
    return $db;
}

function consulta(PDO $db, string $sql, array $valores): PDOStatement {
    $consulta = $db->prepare($sql);
    $consulta->execute($valores);
    return $consulta;
}

function campo(array $datos, string $nombre, int $minimo, int $maximo): string {
    $valor = $datos[$nombre] ?? null;
    if (!is_string($valor) || strlen(trim($valor)) < $minimo || strlen(trim($valor)) > $maximo) {
        fallo('Revisa el campo ' . (['name'=>'nombre','street'=>'calle y número','city'=>'ciudad','state'=>'estado','zip'=>'código postal','password'=>'contraseña','key'=>'identificador del pedido'][$nombre] ?? $nombre) . '.');
    }
    return trim($valor);
}

function correo(array $datos): string {
    $email = strtolower(campo($datos, 'email', 3, 254));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fallo('Escribe un correo válido.');
    return $email;
}

function modo(): string {
    $clave = getenv('STRIPE_SECRET_KEY');
    if (!$clave) return 'demo';
    return str_starts_with($clave, 'sk_test_') ? 'stripe' : 'invalid';
}

function estado(PDO $db): array {
    $usuario = null;
    if (isset($_SESSION['usuario'])) {
        $usuario = consulta($db,'SELECT nombre AS name,email,EXISTS(SELECT 1 FROM perfiles WHERE usuario=usuarios.id) AS foto FROM usuarios WHERE id=?',[$_SESSION['usuario']])->fetch() ?: null;
    }
    $pedidos = consulta($db, 'SELECT id,total,estado AS status,creado AS created FROM pedidos
        WHERE propietario=? OR usuario=? ORDER BY creado DESC,id DESC LIMIT 50',
        [$_SESSION['propietario'], $_SESSION['usuario'] ?? null])->fetchAll();
    return ['user'=>$usuario,'cart'=>array_values($_SESSION['carrito']),'orders'=>$pedidos,
            'csrf'=>$_SESSION['csrf'],'mode'=>modo(),'admin'=>esAdmin($db),'totals'=>totales($db),'notices'=>avisos($db),'products'=>prendas($db)];
}

function direccionDeEnvio(array $datos): array {
    $direccion = ['name'=>campo($datos,'name',2,120),'email'=>correo($datos)];
    foreach (['street','city','state'] as $campo) $direccion[$campo] = campo($datos,$campo,2,180);
    $direccion['zip'] = campo($datos,'zip',5,5);
    if (!preg_match('/^[0-9]{5}$/D',$direccion['zip'])) fallo('El código postal debe tener cinco dígitos.');
    $direccion['shipping'] = $datos['shipping'] ?? '';
    if (!in_array($direccion['shipping'],['standard','express'],true)) fallo('Selecciona un método de envío.');
    return $direccion;
}

function cobrar(PDO $db, array $datos): array {
    $modo = modo();
    if ($modo === 'invalid') fallo('Configura STRIPE_SECRET_KEY con una clave de prueba que comience por sk_test_. No se aceptan claves live.',503);
    $direccion = direccionDeEnvio($datos);
    $intento = campo($datos,'key',12,100);
    $pedido = consulta($db,'SELECT * FROM pedidos WHERE propietario=? AND intento=?',[$_SESSION['propietario'],$intento])->fetch();
    if (!$pedido) {
        $carrito = array_values($_SESSION['carrito']);
        if (!$carrito) fallo('Tu carrito está vacío.');
        $totales = totales($db);
        if (isset($datos['expectedNet']) && (int)$datos['expectedNet'] !== $totales['net']) {
            fallo('Las ofertas cambiaron. Abre el carrito y revisa el nuevo total.',409);
        }
        $subtotal = $totales['net'];
        $catalogo = prendas($db);
        foreach ($carrito as $articulo) {
            $prenda = $catalogo[$articulo['id']];
            $articulo['nombre'] = $prenda['nombre'];
            $articulo['precioUnitario'] = $prenda['precio'];
            $direccion['partidas'][] = $articulo;
        }
        $direccion['descuento'] = $totales['discount'];
        $direccion['cupon'] = $totales['coupon']['codigo'] ?? null;
        $envio = $totales['envio'][$direccion['shipping']];
        $id = 'FZ-' . strtoupper(bin2hex(random_bytes(6)));
        $db->beginTransaction();
        consulta($db,'INSERT INTO pedidos(id,propietario,usuario,intento,contenido,destino,modo,total,estado) VALUES (?,?,?,?,?,?,?,?,?)',
            [$id,$_SESSION['propietario'],$_SESSION['usuario'] ?? null,$intento,json_encode($carrito),
             json_encode($direccion),$modo,$subtotal+$envio,$modo === 'demo' ? 'Demostración' : 'Pendiente de pago']);
        $pedido = consulta($db,'SELECT * FROM pedidos WHERE id=?',[$id])->fetch();
        avisar($db,'Pedido ' . $id . ' registrado. Estado: ' . $pedido['estado'] . '.', $pedido['propietario'], $pedido['usuario']);
        $db->commit();
    }
    $resultado = ['orderId'=>$pedido['id'],'total'=>(int)$pedido['total']];
    if ($pedido['modo'] === 'demo' || $pedido['estado'] === 'Pagado') {
        if ($pedido['contenido'] === json_encode(array_values($_SESSION['carrito']))) { $_SESSION['carrito'] = []; unset($_SESSION['cupon']); }
        return $resultado;
    }
    $resultado['redirect'] = abrirPagoEnStripe($db, $pedido);
    return $resultado;
}



