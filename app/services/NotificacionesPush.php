<?php

// notificaciones para el celular
// hay que tener activado openssl y curl en php.ini

// en windows openssl necesita saber donde esta su archivo de configuracion
function configOpenssl(): array {
    if (file_exists('C:/xampp/apache/conf/openssl.cnf')) {
        return ['config' => 'C:/xampp/apache/conf/openssl.cnf'];
    }
    return [];
}

function crearLlave() {
    return openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC] + configOpenssl());
}

function base64url(string $texto): string {
    return rtrim(strtr(base64_encode($texto), '+/', '-_'), '=');
}

function base64urlDecode(string $texto): string {
    return base64_decode(strtr($texto, '-_', '+/'));
}

// la llave publica en bytes: 0x04 + x + y
function llavePublica($llave): string {
    $info = openssl_pkey_get_details($llave);
    return "\x04" . str_pad($info['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($info['ec']['y'], 32, "\0", STR_PAD_LEFT);
}

// openssl solo acepta llaves en formato PEM, asi que se le pone el encabezado
function llaveAPem(string $bytes): string {
    $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $bytes;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

// las claves del servidor se crean una vez y se guardan en datos/vapid.json
function clavesVapid(): ?array {
    $archivo = dirname(__DIR__, 2) . '/datos/vapid.json';
    if (file_exists($archivo)) {
        return json_decode(file_get_contents($archivo), true);
    }
    $llave = crearLlave();
    if (!$llave) return null;
    openssl_pkey_export($llave, $privada, null, configOpenssl());
    $claves = ['publica' => base64url(llavePublica($llave)), 'privada' => $privada];
    file_put_contents($archivo, json_encode($claves));
    return $claves;
}

function crearTablaSuscripciones(PDO $db): void {
    $db->exec('CREATE TABLE IF NOT EXISTS suscripciones (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        huella CHAR(64) NOT NULL,
        endpoint TEXT NOT NULL,
        p256dh VARCHAR(200) NOT NULL,
        auth VARCHAR(100) NOT NULL,
        propietario VARCHAR(100) NULL,
        usuario INT UNSIGNED NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uq_suscripciones_huella (huella)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
}

function guardarSuscripcion(PDO $db, array $datos): void {
    $endpoint = $datos['endpoint'] ?? '';
    $p256dh = $datos['keys']['p256dh'] ?? '';
    $auth = $datos['keys']['auth'] ?? '';
    if (!str_starts_with($endpoint, 'https://') || $p256dh == '' || $auth == '') {
        fallo('Suscripción inválida.');
    }
    crearTablaSuscripciones($db);
    // la huella es para no guardar el mismo celular dos veces
    consulta($db, 'INSERT INTO suscripciones(huella,endpoint,p256dh,auth,propietario,usuario) VALUES(?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE propietario=VALUES(propietario), usuario=VALUES(usuario)',
        [hash('sha256', $endpoint), $endpoint, $p256dh, $auth, $_SESSION['propietario'], $_SESSION['usuario'] ?? null]);
}

// cifra el mensaje con las llaves del celular (asi lo pide el estandar de web push)
function cifrarMensaje(string $mensaje, string $p256dh, string $auth): string {
    $llaveCelular = base64urlDecode($p256dh);
    $secreto = base64urlDecode($auth);

    $miLlave = crearLlave();
    $miPublica = llavePublica($miLlave);
    $compartido = openssl_pkey_derive(openssl_pkey_get_public(llaveAPem($llaveCelular)), $miLlave, 32);
    $sal = random_bytes(16);

    $prk1 = hash_hmac('sha256', $compartido, $secreto, true);
    $ikm = hash_hmac('sha256', "WebPush: info\0" . $llaveCelular . $miPublica . "\x01", $prk1, true);
    $prk = hash_hmac('sha256', $ikm, $sal, true);
    $clave = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\0\x01", $prk, true), 0, 16);
    $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\0\x01", $prk, true), 0, 12);

    $cifrado = openssl_encrypt($mensaje . "\x02", 'aes-128-gcm', $clave, OPENSSL_RAW_DATA, $nonce, $tag);
    return $sal . pack('N', 4096) . chr(65) . $miPublica . $cifrado . $tag;
}

// openssl da la firma en formato DER y el JWT la necesita como r + s (64 bytes)
function arreglarFirma(string $der): string {
    $largoR = ord($der[3]);
    $r = substr($der, 4, $largoR);
    $largoS = ord($der[5 + $largoR]);
    $s = substr($der, 6 + $largoR, $largoS);
    $r = str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT);
    $s = str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
    return $r . $s;
}

function cabeceraVapid(string $endpoint, array $claves): string {
    $url = parse_url($endpoint);
    $header = base64url(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $datos = base64url(json_encode([
        'aud' => $url['scheme'] . '://' . $url['host'],
        'exp' => time() + 43200,
        // apple (iphone) rechaza correos inventados como @fitzone.example,
        // tiene que ser un correo o pagina real. se puede cambiar por tu correo: mailto:tucorreo@gmail.com
        'sub' => 'https://github.com'
    ]));
    openssl_sign($header . '.' . $datos, $firma, $claves['privada'], OPENSSL_ALGO_SHA256);
    $jwt = $header . '.' . $datos . '.' . base64url(arreglarFirma($firma));
    return 'vapid t=' . $jwt . ', k=' . $claves['publica'];
}

// manda el aviso a los celulares. si no tiene dueño le llega a todos,
// si es de un pedido solo le llega a esa persona
function enviarPush(PDO $db, string $texto, ?string $propietario = null, ?int $usuario = null): void {
    try {
        $claves = clavesVapid();
        if (!$claves) return;
        // aqui NO se crea la tabla: esto corre dentro de la transaccion del pedido
        // y un CREATE TABLE en mysql hace commit solo y truena el pedido

        if ($propietario == null && $usuario == null) {
            $celulares = $db->query('SELECT * FROM suscripciones')->fetchAll();
        } else {
            $celulares = consulta($db, 'SELECT * FROM suscripciones WHERE propietario=? OR usuario=?', [$propietario, $usuario])->fetchAll();
        }

        $mensaje = json_encode(['texto' => $texto]);
        foreach ($celulares as $cel) {
            $curl = curl_init($cel['endpoint']);
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, cifrarMensaje($mensaje, $cel['p256dh'], $cel['auth']));
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_TIMEOUT, 5);
            curl_setopt($curl, CURLOPT_HTTPHEADER, [
                'Authorization: ' . cabeceraVapid($cel['endpoint'], $claves),
                'Content-Encoding: aes128gcm',
                'Content-Type: application/octet-stream',
                'TTL: 86400'
            ]);
            curl_exec($curl);
            $codigo = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            curl_close($curl);

            // 404 o 410 = ese celular ya quito el permiso, se borra
            if ($codigo == 404 || $codigo == 410) {
                consulta($db, 'DELETE FROM suscripciones WHERE id=?', [$cel['id']]);
            }
        }
    } catch (Throwable $e) {
        // si falla el push no queremos que truene la compra
        error_log('Error push: ' . $e->getMessage());
    }
}
