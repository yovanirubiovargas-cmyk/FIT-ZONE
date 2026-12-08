<?php if (!$envio || !$_SESSION['carrito']): ?>
    <p>Revisa tu carrito antes de confirmar.</p><a href="?abrir=bolsa">Ver carrito</a>
<?php else: ?>
<?php $porte = $totales['envio'][$envio['shipping']]; ?>

<?php $pasoActual = 3; include __DIR__ . '/pasos.php'; ?>

<h1>Revisa tu pedido</h1>

<div class="compra-columnas">
    <div>
        <div class="caja">
            <h2>Se envía a</h2>
            <p>
                <strong><?= h($envio['name']) ?></strong><br>
                <?= h($envio['street']) ?><br>
                <?= h($envio['city']) ?>, <?= h($envio['state']) ?>, C.P. <?= h($envio['zip']) ?><br>
                <?= h($envio['email']) ?>
            </p>
            <p>Envío <?= $envio['shipping'] === 'express' ? 'exprés (' . DIAS_ENVIO_EXPRES . ')' : 'estándar (' . DIAS_ENVIO_ESTANDAR . ')' ?></p>
            <a href="?abrir=envio">Editar envío</a>
        </div>
    </div>

    <div>
        <?php include __DIR__ . '/resumen-lateral.php'; ?>

        <form method="post" action="api.php?action=checkout" class="caja">
            <?php camposFormulario('resumen'); ?>
            <input type="hidden" name="key" value="<?= h($envio['key']) ?>">
            <input type="hidden" name="expectedNet" value="<?= $totales['net'] ?>">
            <?php if (modo() === 'demo'): ?>
                <p class="nota">Compra de demostración, sin cobro ni envío. Para abrir Stripe Checkout, configura STRIPE_SECRET_KEY con una clave de prueba (sk_test_) y FITZONE_URL.</p>
                <button class="boton-grande">Confirmar pedido de prueba</button>
            <?php elseif (modo() === 'stripe'): ?>
                <p class="nota">Stripe está en modo de pruebas. Usa la tarjeta 4242 4242 4242 4242, una fecha futura y cualquier CVC.</p>
                <button class="boton-grande">Pagar con Stripe</button>
            <?php else: ?>
                <p role="alert">La clave configurada no es de pruebas. Usa una clave que comience por sk_test_; las claves live están deshabilitadas.</p>
            <?php endif ?>
        </form>
    </div>
</div>

<?php endif ?>
