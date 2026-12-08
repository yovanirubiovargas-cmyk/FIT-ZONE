<?php
// pagos con stripe (modo de prueba)
function stripe(string $ruta, ?array $datos = null, ?string $intento = null): array {
    $clave = getenv('STRIPE_SECRET_KEY');
    if (!$clave || !str_starts_with($clave, 'sk_test_')) {
        fallo('Configura STRIPE_SECRET_KEY con una clave de prueba de Stripe (sk_test_).',503);
    }
    if (!function_exists('curl_init')) fallo('Activa la extensión cURL de PHP para conectar con Stripe.',503);
    $conexion = curl_init('https://api.stripe.com/v1/' . $ruta);
    if ($conexion === false) fallo('No se pudo iniciar la conexión con Stripe.',503);
    $cabeceras = ['Authorization: Bearer ' . $clave];
    if ($intento) $cabeceras[] = 'Idempotency-Key: fitzone-tienda-' . $intento;
    curl_setopt_array($conexion, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>$cabeceras]);
    if ($datos !== null) curl_setopt($conexion, CURLOPT_POSTFIELDS, http_build_query($datos));
    $respuesta = curl_exec($conexion);
    $codigo = curl_getinfo($conexion, CURLINFO_RESPONSE_CODE);
    if (!$respuesta || $codigo !== 200) {
        $detalle = $respuesta ? (json_decode($respuesta,true)['error']['message'] ?? '') : curl_error($conexion);
        error_log('Fit Zone Stripe: HTTP ' . $codigo . ' ' . $detalle);
        fallo('La pasarela no respondió. Puedes volver a intentar el pago.',503);
    }
    return json_decode($respuesta,true,512,JSON_THROW_ON_ERROR);
}

function abrirPagoEnStripe(PDO $db, array $pedido): string {
    // para que stripe regrese a nuestra pagina
    $url = rtrim(getenv('FITZONE_URL') ?: '', '/');
    if (!empty($_SERVER['HTTP_HOST'])) {
        $esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $url = $esquema . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'])),'/');
    }
    if (!filter_var($url,FILTER_VALIDATE_URL) || !preg_match('~^https?://~',$url)) {
        fallo('Configura FITZONE_URL con la dirección base de Fit Zone, por ejemplo http://localhost/fitzone2mari.',503);
    }
    $guardada = json_decode($pedido['destino'],true);
    $parametros = [
        'mode'=>'payment','allowed_payment_method_types'=>['card'],'customer_email'=>$guardada['email'],
        'client_reference_id'=>$pedido['id'],'metadata'=>['pedido'=>$pedido['id']],
        'line_items'=>[['price_data'=>['currency'=>'mxn','unit_amount'=>100*(int)$pedido['total'],
            'product_data'=>['name'=>'Pedido Fit Zone ' . $pedido['id']]],'quantity'=>1]],
        'success_url'=>$url . '/?payment=return&session_id={CHECKOUT_SESSION_ID}',
        'cancel_url'=>$url . '/?payment=cancel'
    ];
    // para que stripe no cobre dos veces el mismo pedido
    $sesion = stripe('checkout/sessions', $parametros, $pedido['id'] . '-' . substr(md5(serialize($parametros)),0,12));
    consulta($db,'UPDATE pedidos SET sesion_pago=? WHERE id=?',[$sesion['id'],$pedido['id']]);
    return $sesion['url'];
}

function confirmar(PDO $db, array $sesion): void {
    if (($sesion['payment_status'] ?? '') !== 'paid' || ($sesion['currency'] ?? '') !== 'mxn') return;
    $actualizado = consulta($db,"UPDATE pedidos SET estado='Pagado', sesion_pago=? WHERE id=? AND modo='stripe'
        AND estado='Pendiente de pago' AND total*100=? AND (sesion_pago IS NULL OR sesion_pago=?)",
        [$sesion['id'],$sesion['client_reference_id'] ?? '',$sesion['amount_total'],$sesion['id']]);
    if ($actualizado->rowCount()) {
        $p = consulta($db,'SELECT id,propietario,usuario FROM pedidos WHERE id=?',[$sesion['client_reference_id']])->fetch();
        avisar($db,'Pago confirmado para el pedido ' . $p['id'] . '.', $p['propietario'], $p['usuario']);
    }
}

function recibirAvisoStripe(PDO $db, string $cuerpo): void {
    $secreto = getenv('STRIPE_WEBHOOK_SECRET');
    $firma = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
    preg_match('/(?:^|,)t=(\d+)/',$firma,$fecha);
    preg_match_all('/(?:^|,)v1=([a-f0-9]{64})/',$firma,$firmas);
    if (!$secreto || !$fecha || abs(time()-(int)$fecha[1]) > 300) fallo('Firma inválida.',400);
    $esperada = hash_hmac('sha256',$fecha[1] . '.' . $cuerpo,$secreto);
    $valida = false;
    foreach ($firmas[1] as $valor) if (hash_equals($esperada,$valor)) $valida = true;
    if (!$valida) fallo('Firma inválida.',400);
    $evento = json_decode($cuerpo,true,512,JSON_THROW_ON_ERROR);
    if (($evento['type'] ?? '') === 'checkout.session.completed') confirmar($db,$evento['data']['object']);
}

function confirmarRetorno(PDO $db, array $datos): array {
    $sesion = campo($datos,'session_id',8,255);
    $pedido = consulta($db,'SELECT * FROM pedidos WHERE sesion_pago=? AND (propietario=? OR usuario=?)',
        [$sesion,$_SESSION['propietario'],$_SESSION['usuario'] ?? null])->fetch();
    if (!$pedido) fallo('Pedido no encontrado.',404);
    confirmar($db,stripe('checkout/sessions/' . rawurlencode($sesion)));
    $pedido = consulta($db,'SELECT * FROM pedidos WHERE id=?',[$pedido['id']])->fetch();
    if (!in_array($pedido['estado'],['Pagado','En preparación','Enviado','Entregado'],true)) fallo('El pago sigue pendiente.',409);
    if ($pedido['contenido'] === json_encode(array_values($_SESSION['carrito']))) { $_SESSION['carrito'] = []; unset($_SESSION['cupon']); }
    return ['orderId'=>$pedido['id'],'total'=>(int)$pedido['total']];
}

