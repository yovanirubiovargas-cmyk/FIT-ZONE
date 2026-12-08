<?php

function productosConfigurados(): array {
    return require dirname(__DIR__) . '/config/productos.php';
}

// pasa los productos de productos.php a la base de datos
function sincronizarCatalogo(PDO $db): void {
    $productos = productosConfigurados();
    $guardar = $db->prepare('INSERT INTO prendas (id,nombre,precio,categoria,color,uso,detalle,orden)
        VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE nombre=VALUES(nombre), precio=VALUES(precio),
        categoria=VALUES(categoria), color=VALUES(color), uso=VALUES(uso), detalle=VALUES(detalle), orden=VALUES(orden)');
    $ids = [];
    foreach ($productos as $producto) {
        $id = (string)$producto['id'];
        $ids[] = $id;
        $guardar->execute([$id,$producto['nombre'],$producto['precio'],$producto['categoria'],$producto['color'],$producto['uso'],$producto['detalle'],$producto['orden']]);
    }
    if (!$ids) return;
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $borrarPromos = $db->prepare("DELETE FROM promociones WHERE prenda NOT IN ($marcas)");
    $borrarPromos->execute($ids);
    $borrarProductos = $db->prepare("DELETE FROM prendas WHERE id NOT IN ($marcas)");
    $borrarProductos->execute($ids);
    if (!(int)$db->query('SELECT COUNT(*) FROM promociones')->fetchColumn()) {
        $db->prepare('INSERT INTO promociones (titulo,prenda,porcentaje,activa) VALUES (?,?,?,1)')
            ->execute(['Oferta de temporada','7',20]);
    }
}

function prendas(PDO $db): array {
    $filas = $db->query('SELECT p.*, COALESCE((SELECT MAX(porcentaje) FROM promociones
        WHERE activa=1 AND prenda=p.id),0) AS descuento FROM prendas p ORDER BY p.orden, p.nombre')->fetchAll();
    $catalogo = [];
    $configurados = [];
    foreach (productosConfigurados() as $producto) $configurados[(string)$producto['id']] = $producto;
    foreach ($filas as $prenda) {
        $precioOriginal = (int)$prenda['precio'];
        $rebaja = $precioOriginal * $prenda['descuento'] / 100;
        $prenda['anterior'] = $precioOriginal;
        $prenda['precio'] = (int)round($precioOriginal - $rebaja);
        $prenda['imagen'] = $configurados[(string)$prenda['id']]['imagen'] ?? 'imagenes/portada.png';
        $catalogo[$prenda['id']] = $prenda;
    }
    return $catalogo;
}

function totales(PDO $db): array {
    $catalogo = prendas($db);
    $subtotal = 0;
    foreach ($_SESSION['carrito'] as $fila) {
        $subtotal += $catalogo[$fila['id']]['precio'] * $fila['qty'];
    }
    $codigo = $_SESSION['cupon'] ?? '';
    $cupon = consulta($db,'SELECT codigo,porcentaje FROM cupones WHERE activo=1 AND codigo=?',[$codigo])->fetch();
    $ahorro = $cupon ? (int)round($subtotal * $cupon['porcentaje'] / 100) : 0;
    $importe = $subtotal - $ahorro;
    return [
        'subtotal' => $subtotal,
        'coupon' => $cupon ?: null,
        'discount' => $ahorro,
        'net' => $importe,
        'envio' => ['standard' => $importe >= ENVIO_GRATIS_DESDE ? 0 : ENVIO_ESTANDAR, 'express' => ENVIO_EXPRES]
    ];
}

function esAdmin(PDO $db): bool {
    return isset($_SESSION['usuario']) && (bool)consulta($db,'SELECT 1 FROM administradores WHERE usuario=?',[$_SESSION['usuario']])->fetchColumn();
}

function avisar(PDO $db, string $texto, ?string $propietario=null, ?int $usuario=null): void {
    consulta($db,'INSERT INTO avisos(texto,propietario,usuario) VALUES(?,?,?)',[$texto,$propietario,$usuario]);
    // tambien se manda como notificacion al celular
    require_once dirname(__DIR__) . '/services/NotificacionesPush.php';
    enviarPush($db, $texto, $propietario, $usuario);
}

function avisos(PDO $db): array {
    return consulta($db,'SELECT id,texto,creado FROM avisos WHERE (propietario IS NULL AND usuario IS NULL)
        OR propietario=? OR usuario=? ORDER BY id DESC LIMIT 30',[$_SESSION['propietario'],$_SESSION['usuario'] ?? null])->fetchAll();
}

// cada talla va en una linea diferente del carrito
function guardarCantidad(PDO $db, $id, $talla, $cantidad): void {
    if (!is_string($id) || !isset(prendas($db)[$id]) || !in_array($talla, TALLAS, true)) {
        fallo('Elige una prenda y una talla válidas.');
    }
    if (!is_int($cantidad) || $cantidad < 0 || $cantidad > LIMITE_POR_TALLA) {
        fallo('Puedes pedir hasta ' . LIMITE_POR_TALLA . ' unidades por talla.');
    }

    $linea = $id . '/' . $talla;
    if ($cantidad === 0) {
        unset($_SESSION['carrito'][$linea]);
    } else {
        $_SESSION['carrito'][$linea] = ['id' => $id, 'size' => $talla, 'qty' => $cantidad];
    }
}
