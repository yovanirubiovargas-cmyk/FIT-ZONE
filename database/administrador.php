<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/models/Tienda.php';
$db = base();
$correo = strtolower(trim($argv[1] ?? ''));
$usuario = consulta($db,'SELECT id FROM usuarios WHERE email=?',[$correo])->fetchColumn();
if (!$usuario) { fwrite(STDERR,"Indica el correo de una cuenta ya registrada.\n"); exit(1); }
consulta($db,'INSERT IGNORE INTO administradores(usuario) VALUES(?)',[$usuario]);
echo "Acceso de administración habilitado.\n";
