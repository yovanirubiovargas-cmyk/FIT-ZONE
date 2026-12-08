<?php

function iniciarSesionTienda(): void {
    ini_set('session.use_strict_mode','1');
    session_name('FITZONE');
    session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','samesite'=>'Lax','path'=>'/']);
    $sesiones = (getenv('FITZONE_DATA') ?: dirname(__DIR__, 2) . '/datos') . '/sesiones';
    if (!is_dir($sesiones) && !mkdir($sesiones,0700,true) && !is_dir($sesiones)) throw new RuntimeException('Directorio de sesión no disponible.');
    session_save_path($sesiones);
    if (!session_start()) throw new RuntimeException('No se pudo iniciar la sesión.');
    $_SESSION['propietario'] ??= bin2hex(random_bytes(24));
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    $_SESSION['carrito'] ??= [];
}

function accederCuenta(PDO $db, array $datos, bool $esRegistro): void {
    $email = correo($datos);
    $clave = $datos['password'] ?? '';
    if (!is_string($clave) || !$clave || strlen($clave)>72) fallo('La contraseña debe tener entre 8 y 72 caracteres.');
    if ($esRegistro) {
        $nombre = campo($datos,'name',2,120);
        if (strlen($clave)<8) fallo('Usa una contraseña de al menos 8 caracteres.');
        $alta = consulta($db,'INSERT IGNORE INTO usuarios(nombre,email,clave) VALUES(?,?,?)',[$nombre,$email,password_hash($clave,PASSWORD_DEFAULT)]);
        if (!$alta->rowCount()) fallo('Este correo ya está registrado.',409);
    }
    $usuario = consulta($db,'SELECT * FROM usuarios WHERE email=?',[$email])->fetch();
    if (!$usuario || !password_verify($clave,$usuario['clave'])) fallo('Revisa tu correo y contraseña.',401);
    session_regenerate_id(true);
    $_SESSION['usuario'] = (int)$usuario['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    consulta($db,'UPDATE pedidos SET usuario=? WHERE propietario=? AND usuario IS NULL',
        [$_SESSION['usuario'],$_SESSION['propietario']]);
    consulta($db,'UPDATE avisos SET usuario=? WHERE propietario=? AND usuario IS NULL',[$_SESSION['usuario'],$_SESSION['propietario']]);
    $_SESSION['propietario'] = bin2hex(random_bytes(24));
}

function editarCuenta(PDO $db, array $datos): void {
    if (!isset($_SESSION['usuario'])) fallo('Inicia sesión para editar tus datos.',401);
    $usuario = consulta($db,'SELECT clave FROM usuarios WHERE id=?',[$_SESSION['usuario']])->fetch();
    if (!is_string($datos['password'] ?? null) || !password_verify($datos['password'],$usuario['clave'])) fallo('Revisa tu contraseña.',401);
    $nombre = campo($datos,'name',2,120);
    $email = correo($datos);
    try {
        $cambio = consulta($db,'UPDATE usuarios SET nombre=?,email=? WHERE id=?',[$nombre,$email,$_SESSION['usuario']]);
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') fallo('Este correo ya está registrado.',409);
        throw $error;
    }
}
