<?php

// datos del usuario que inicio sesion
function usuarioActual(PDO $db, int $id): ?array {
    return consulta($db, 'SELECT nombre,email FROM usuarios WHERE id=?', [$id])->fetch() ?: null;
}

// cupones para la seccion de ofertas
function cuponesActivos(PDO $db): array {
    return $db->query('SELECT * FROM cupones WHERE activo=1')->fetchAll();
}

// revisa si el cupon existe y esta activo
function cuponEstaActivo(PDO $db, string $codigo): bool {
    return (bool) consulta($db, 'SELECT 1 FROM cupones WHERE codigo=? AND activo=1', [$codigo])->fetchColumn();
}

// todo lo que sale en la pagina de admin
function datosAdministracion(PDO $db, bool $descendente = false): array {
    $orden = $descendente ? 'DESC' : 'ASC';
    return [
        'promociones' => $db->query("SELECT * FROM promociones ORDER BY id $orden")->fetchAll(),
        'cupones' => $db->query('SELECT * FROM cupones ORDER BY codigo')->fetchAll(),
        'pedidos' => $db->query('SELECT id,total,estado FROM pedidos ORDER BY creado DESC, id DESC LIMIT 100')->fetchAll(),
    ];
}

// datos para la pagina de perfil
function datosPerfil(PDO $db, int $usuario): array {
    return [
        'tieneFoto' => (bool) consulta($db, 'SELECT 1 FROM perfiles WHERE usuario=?', [$usuario])->fetchColumn(),
        'pedidos' => consulta($db, 'SELECT id,total,estado FROM pedidos WHERE usuario=? ORDER BY creado DESC, id DESC', [$usuario])->fetchAll(),
        'esAdministrador' => esAdmin($db),
    ];
}

// foto de perfil
function obtenerFotoPerfil(PDO $db, ?int $usuario): ?array {
    if (!$usuario) return null;
    return consulta($db, 'SELECT foto,tipo FROM perfiles WHERE usuario=?', [$usuario])->fetch() ?: null;
}

// guarda la foto (si ya tenia una la cambia)
function guardarFotoPerfil(PDO $db, int $usuario, string $foto, string $tipo): void {
    consulta($db, 'INSERT INTO perfiles(usuario,foto,tipo) VALUES(?,?,?)
        ON DUPLICATE KEY UPDATE foto=VALUES(foto), tipo=VALUES(tipo)', [$usuario, $foto, $tipo]);
}
