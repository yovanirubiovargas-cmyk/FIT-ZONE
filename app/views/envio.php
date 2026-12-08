<?php if (!$_SESSION['carrito']): ?>
    <p>Agrega una prenda antes de elegir el envío.</p>
    <a href="index.php">Ir a la tienda</a>
<?php else: ?>

<?php $pasoActual = 2; include __DIR__ . '/pasos.php'; ?>

<h1>Datos de envío</h1>
<p>Entrega a domicilio en México.</p>

<div class="compra-columnas">
    <form method="post" action="api.php?action=envio" class="caja form-envio">
        <?php camposFormulario('envio'); ?>
        <label>Nombre de quien recibe
            <input name="name" value="<?= h($direccion['name'] ?? $usuario['nombre'] ?? '') ?>" autocomplete="shipping name" maxlength="100" required>
        </label>
        <label>Correo de contacto
            <input name="email" value="<?= h($direccion['email'] ?? $usuario['email'] ?? '') ?>" type="email" autocomplete="email" maxlength="180" required>
        </label>
        <label>Calle, número y colonia
            <input name="street" value="<?= h($direccion['street'] ?? '') ?>" autocomplete="shipping street-address" maxlength="180" required>
        </label>
        <div class="dos-columnas">
            <label>Ciudad o municipio
                <input name="city" value="<?= h($direccion['city'] ?? '') ?>" autocomplete="shipping address-level2" maxlength="100" required>
            </label>
            <label>Estado
                <input name="state" value="<?= h($direccion['state'] ?? '') ?>" autocomplete="shipping address-level1" maxlength="100" required>
            </label>
        </div>
        <label>Código postal
            <input name="zip" value="<?= h($direccion['zip'] ?? '') ?>" autocomplete="shipping postal-code" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" required>
        </label>

        <p class="subtitulo">Método de envío</p>
        <label class="opcion-envio">
            <input type="radio" name="shipping" value="standard" <?= ($direccion['shipping'] ?? 'standard') === 'standard' ? 'checked' : '' ?>>
            <span>Estándar (<?= DIAS_ENVIO_ESTANDAR ?>)</span>
            <strong><?= $totales['envio']['standard'] == 0 ? 'Gratis' : '$' . $totales['envio']['standard'] ?></strong>
        </label>
        <label class="opcion-envio">
            <input type="radio" name="shipping" value="express" <?= ($direccion['shipping'] ?? '') === 'express' ? 'checked' : '' ?>>
            <span>Exprés (<?= DIAS_ENVIO_EXPRES ?>)</span>
            <strong>$<?= $totales['envio']['express'] ?></strong>
        </label>

        <button>Revisar pedido</button>
        <a href="?abrir=bolsa">Regresar al carrito</a>
    </form>

    <?php include __DIR__ . '/resumen-lateral.php'; ?>
</div>

<?php endif ?>
