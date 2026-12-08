<div class="caja pago-final">
<?php if (($_GET['payment'] ?? '') === 'cancel'): ?>
    <h1>Pago cancelado</h1>
    <p>No se hizo ningún cobro, tus prendas siguen en el carrito.</p>
    <a class="boton-link" href="?abrir=bolsa">Volver al carrito</a>
<?php elseif (isset($errorPago)): ?>
    <h1>No se pudo confirmar el pago</h1>
    <p><?= h($errorPago) ?></p>
    <a class="boton-link" href="?abrir=resumen">Intentar otra vez</a>
<?php elseif (!empty($_SESSION['recibo'])): ?>
    <h1><?= $_SESSION['recibo']['demo'] ? 'Pedido de prueba confirmado' : 'Pago confirmado' ?></h1>
    <p>Pedido: <strong><?= h($_SESSION['recibo']['orderId']) ?></strong></p>
    <p>Total: <strong>$<?= number_format($_SESSION['recibo']['total']) ?> MXN</strong></p>
    <a class="boton-link" href="index.php">Seguir comprando</a>
    <p><a href="?abrir=avisos">Activa las notificaciones</a> para saber cuando cambie el estado de tu pedido.</p>
    <?php if (!empty($_SESSION['vibrar'])): ?><span id="vibrar" hidden></span><?php unset($_SESSION['vibrar']); endif ?>
<?php else: ?>
    <p>Aún no hay una compra confirmada.</p>
<?php endif ?>
</div>
