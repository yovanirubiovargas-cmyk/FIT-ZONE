<?php

const SIGUIENTE_ESTADO = ['Demostración'=>'En preparación','Pagado'=>'En preparación','En preparación'=>'Enviado','Enviado'=>'Entregado'];

function administrar(PDO $db, array $datos): void {
    $tipo = $datos['tipo'] ?? '';
    if ($tipo === 'precio') {
        $precio = filter_var($datos['precio'] ?? '', FILTER_VALIDATE_INT);
        if (!$precio || $precio < 1 || $precio > 999999) fallo('Escribe un precio entre 1 y 999999 pesos.');
        if (!isset(prendas($db)[$datos['prenda']])) fallo('Elige una prenda del catálogo.');
        consulta($db, 'UPDATE prendas SET precio = ? WHERE id = ?', [$precio, $datos['prenda']]);
        return;
    }
    if ($tipo === 'pedido') {
        $pedido = consulta($db,'SELECT * FROM pedidos WHERE id=?',[$datos['id'] ?? ''])->fetch();
        if (!$pedido || (SIGUIENTE_ESTADO[$pedido['estado']] ?? null) !== ($datos['estado'] ?? '')) fallo('Revisa el siguiente estado del pedido.');
        $db->beginTransaction();
        $cambio = consulta($db,'UPDATE pedidos SET estado=? WHERE id=? AND estado=?',[$datos['estado'],$pedido['id'],$pedido['estado']]);
        if ($cambio->rowCount()) avisar($db,'Tu pedido ' . $pedido['id'] . ' cambió a ' . $datos['estado'] . '.', $pedido['propietario'], $pedido['usuario']);
        $db->commit();
        return;
    }
    $activo = !empty($datos['activo']) ? 1 : 0;
    $porcentaje = filter_var($datos['porcentaje'] ?? null, FILTER_VALIDATE_INT);
    if ($porcentaje === false || $porcentaje < 1 || $porcentaje > 90) fallo('Usa un descuento entre 1 y 90%.');
    if ($tipo === 'cupon') {
        $codigo = strtoupper(trim((string)($datos['codigo'] ?? '')));
        if (!preg_match('/^[A-Z0-9_-]{3,24}$/D',$codigo)) fallo('El código debe tener de 3 a 24 letras, números o guiones.');
        consulta($db,'INSERT INTO cupones(codigo,porcentaje,activo) VALUES(?,?,?)
            ON DUPLICATE KEY UPDATE porcentaje=VALUES(porcentaje), activo=VALUES(activo)',[$codigo,$porcentaje,$activo]);
        if ($activo) avisar($db,"Cupón $codigo activo con $porcentaje% de descuento.");
    } elseif ($tipo === 'promo') {
        $nombre = campo($datos,'titulo',2,90);
        $prenda = (string)($datos['prenda'] ?? '');
        if (!isset(prendas($db)[$prenda])) fallo('Selecciona una prenda del catálogo.');
        if (!empty($datos['id'])) {
            consulta($db,'UPDATE promociones SET titulo=?,prenda=?,porcentaje=?,activa=? WHERE id=?',[$nombre,$prenda,$porcentaje,$activo,(int)$datos['id']]);
        } else {
            consulta($db,'INSERT INTO promociones(titulo,prenda,porcentaje,activa) VALUES(?,?,?,?)',[$nombre,$prenda,$porcentaje,$activo]);
        }
        if ($activo) avisar($db,"$nombre. $porcentaje% de descuento en " . prendas($db)[$prenda]['nombre'] . '.');
    } else {
        fallo('Selecciona un tipo de actualización válido.');
    }
}
