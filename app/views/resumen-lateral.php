<!-- caja con las prendas y el total, se usa en envio y en resumen -->
<?php if (!isset($porte)) $porte = null; ?>
<aside class="caja resumen-caja">
    <h2>Tu pedido</h2>
    <?php foreach ($_SESSION['carrito'] as $articulo): ?>
        <?php $prenda = $catalogo[$articulo['id']]; ?>
        <div class="mini-prenda">
            <img src="<?= h($prenda['imagen']) ?>" alt="">
            <div>
                <p><?= h($prenda['nombre']) ?></p>
                <small>Talla <?= h($articulo['size']) ?> · Cantidad <?= (int)$articulo['qty'] ?></small>
            </div>
            <strong>$<?= number_format($prenda['precio'] * $articulo['qty']) ?></strong>
        </div>
    <?php endforeach ?>

    <div class="renglon"><span>Subtotal</span><span>$<?= number_format($totales['subtotal']) ?></span></div>
    <?php if ($totales['discount'] > 0): ?>
        <div class="renglon descuento"><span>Descuento</span><span>-$<?= number_format($totales['discount']) ?></span></div>
    <?php endif ?>
    <div class="renglon"><span>Envío</span>
        <span><?php if ($porte === null) echo 'Por calcular'; elseif ($porte == 0) echo 'Gratis'; else echo '$' . number_format($porte); ?></span>
    </div>
    <div class="renglon total"><span>Total</span><span>$<?= number_format($totales['net'] + ($porte ?? 0)) ?> MXN</span></div>
</aside>
