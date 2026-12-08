<?php
$raiz = dirname(__DIR__, 2);
require_once $raiz . '/app/models/Tienda.php';
require_once $raiz . '/app/models/ConsultasTienda.php';
require_once __DIR__ . '/CuentaController.php';

iniciarSesionTienda();
$db = base();
$catalogo = prendas($db);
$cantidadEnBolsa = array_sum(array_column($_SESSION['carrito'], 'qty'));
$usuario = null;
if (isset($_SESSION['usuario'])) {
    $usuario = usuarioActual($db, (int) $_SESSION['usuario']);
}
$pagina = $_GET['abrir'] ?? 'catalogo';
$seccion = $_GET['seccion'] ?? ((($_GET['vista'] ?? '') === 'ofertas') ? 'ofertas' : 'inicio');
$secciones = ['inicio','tendencia','mujer','hombre','ofertas'];
if (!in_array($seccion, $secciones, true)) $seccion = 'inicio';
$ofertas = $seccion === 'ofertas';
if (isset($_GET['prenda'])) $pagina = 'producto';
if (isset($_GET['payment'])) $pagina = 'pago';
$paginas = ['catalogo','producto','bolsa','envio','resumen','pago','perfil','registro','editar','pedidos','avisos','admin'];
if (!in_array($pagina, $paginas, true)) $pagina = 'catalogo';
if ($pagina === 'admin' && !esAdmin($db)) $pagina = 'perfil';

function h($valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// campos ocultos que van en todos los formularios
function camposFormulario(string $pagina): void {
    echo '<input type="hidden" name="pantalla" value="' . h($pagina) . '">';
    echo '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

if ($pagina === 'catalogo') {
    $buscar = trim($_GET['buscar'] ?? '');
    $categoriaPorSeccion = ['mujer'=>'Mujer','hombre'=>'Hombre'];
    $categoria = $_GET['categoria'] ?? ($categoriaPorSeccion[$seccion] ?? 'Todo');
    $orden = $_GET['orden'] ?? 'original';
    $ordenes = ['original'=>'Destacados', 'asc'=>'Menor precio', 'desc'=>'Mayor precio', 'az'=>'Nombre A–Z'];
    $resultados = [];
    foreach ($catalogo as $prenda) {
        if ($ofertas && !$prenda['descuento']) continue;
        if ($categoria !== 'Todo' && $prenda['categoria'] !== $categoria && !in_array($seccion, ['mujer','hombre'], true) && $prenda['categoria'] !== 'Unisex') continue;
        if (in_array($seccion, ['mujer','hombre'], true) && $prenda['categoria'] !== $categoria) continue;
        $texto = $prenda['nombre'] . ' ' . $prenda['color'] . ' ' . $prenda['uso'];
        if ($buscar !== '' && stripos($texto, $buscar) === false) continue;
        $resultados[] = $prenda;
    }
    if ($orden === 'az') array_multisort(array_column($resultados,'nombre'), SORT_ASC, $resultados);
    if ($orden === 'asc') array_multisort(array_column($resultados,'precio'), SORT_ASC, $resultados);
    if ($orden === 'desc') array_multisort(array_column($resultados,'precio'), SORT_DESC, $resultados);
    $cupones = $ofertas ? cuponesActivos($db) : [];
}
if ($pagina === 'admin') {
    require_once __DIR__ . '/PromocionesController.php';
    $datosAdmin = datosAdministracion($db);
    $promociones = $datosAdmin['promociones'];
    $cuponesAdmin = $datosAdmin['cupones'];
    $pedidosAdmin = $datosAdmin['pedidos'];
}

if ($pagina === 'producto') {
    $prendaActual = $catalogo[$_GET['prenda'] ?? ''] ?? null;
    // prendas de la misma categoria para mostrar abajo
    $relacionados = [];
    if ($prendaActual) {
        foreach ($catalogo as $otra) {
            if ($otra['id'] != $prendaActual['id'] && $otra['categoria'] == $prendaActual['categoria'] && count($relacionados) < 4) {
                $relacionados[] = $otra;
            }
        }
    }
}

if (in_array($pagina, ['bolsa', 'envio', 'resumen'], true)) {
    $totales = totales($db);
}
if ($pagina === 'envio') {
    $direccion = $_SESSION['envio'] ?? [];
}
if ($pagina === 'resumen') {
    $envio = $_SESSION['envio'] ?? null;
}

if ($pagina === 'avisos') {
    $avisosVista = avisos($db);
}

if ($usuario && in_array($pagina, ['perfil', 'pedidos', 'registro'], true)) {
    $datosPerfil = datosPerfil($db, (int) $_SESSION['usuario']);
    $tieneFoto = $datosPerfil['tieneFoto'];
    $pedidos = $datosPerfil['pedidos'];
    $esAdministrador = $datosPerfil['esAdministrador'];
}
if (($_GET['payment'] ?? '') === 'return') {
    require_once $raiz . '/app/services/StripeService.php';
    try {
        $recibo = confirmarRetorno($db, $_GET);
        $_SESSION['recibo'] = $recibo + ['demo'=>false];
        $_SESSION['vibrar'] = true;
        header('Location: index.php?abrir=pago');
        exit;
    } catch (DomainException $error) {
        $errorPago = $error->getMessage();
    }
}
require $raiz . '/app/views/tienda.php';
