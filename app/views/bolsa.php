<div class="carrito">
    <?php $pasoActual = 1; include __DIR__ . '/pasos.php'; ?>
    <h1>Tu carrito</h1>

    <?php if (!$_SESSION['carrito']): ?>
        <p>Tu carrito está vacío.</p>
        <a class="boton-link" href="index.php#productos">Ver productos</a>
    <?php else: ?>

    <div class="compra-columnas">
        <div class="caja">
            <?php foreach ($_SESSION['carrito'] as $articulo): ?>
                <?php $prenda = $catalogo[$articulo['id']]; ?>
                <div class="carrito-prenda">
                    <img src="<?= h($prenda['imagen']) ?>" alt="<?= h($prenda['nombre']) ?>">
                    <div class="carrito-info">
                        <p class="carrito-nombre"><?= h($prenda['nombre']) ?></p>
                        <p class="carrito-detalle">Talla <?= h($articulo['size']) ?> · $<?= number_format($prenda['precio']) ?> c/u</p>

                        <form method="post" action="api.php?action=cart" class="carrito-form">
                            <?php camposFormulario('bolsa'); ?>
                            <input type="hidden" name="id" value="<?= h($prenda['id']) ?>">
                            <input type="hidden" name="size" value="<?= h($articulo['size']) ?>">
                            <div class="cantidad">
                                <button type="button" class="btn-menos">-</button>
                                <input type="number" name="qty" min="1" max="<?= LIMITE_POR_TALLA ?>" value="<?= (int)$articulo['qty'] ?>" required>
                                <button type="button" class="btn-mas">+</button>
                            </div>
                            <button type="submit" class="btn-actualizar">Actualizar</button>
                            <button type="submit" class="btn-quitar" name="quitar" value="1" formnovalidate>Quitar</button>
                        </form>
                    </div>
                    <strong>$<?= number_format($prenda['precio'] * $articulo['qty']) ?></strong>
                </div>
            <?php endforeach ?>
            <a class="volver" href="index.php#productos">+ Agregar más productos</a>
        </div>

        <div class="caja">
            <h2>Resumen</h2>

            <form method="post" action="api.php?action=coupon" class="cupon-form">
                <?php camposFormulario('bolsa'); ?>
                <input name="code" value="<?= h($totales['coupon']['codigo'] ?? '') ?>" placeholder="Código de descuento" autocomplete="off">
                <button type="submit">Aplicar</button>
                <?php if ($totales['coupon']): ?>
                    <p class="cupon-aplicado">Cupón <?= h($totales['coupon']['codigo']) ?> aplicado
                        <button type="submit" name="quitar" value="1" formnovalidate>quitar</button>
                    </p>
                <?php endif ?>
            </form>

            <div class="renglon"><span>Subtotal</span><span>$<?= number_format($totales['subtotal']) ?></span></div>
            <?php if ($totales['discount'] > 0): ?>
                <div class="renglon descuento"><span>Descuento</span><span>-$<?= number_format($totales['discount']) ?></span></div>
            <?php endif ?>
            <div class="renglon total"><span>Total</span><span>$<?= number_format($totales['net']) ?> MXN</span></div>

            <?php $falta = ENVIO_GRATIS_DESDE - $totales['net']; ?>
            <?php if ($falta > 0): ?>
                <p class="nota">Te faltan $<?= number_format($falta) ?> para el envío gratis. El envío se elige en el siguiente paso.</p>
            <?php else: ?>
                <p class="nota">Tu pedido tiene envío gratis.</p>
            <?php endif ?>

            <a class="boton-link continuar" href="?abrir=envio">Continuar al envío</a>
        </div>
    </div>

    <!-- barra de abajo solo para celular -->
    <div class="barra-celular">
        <strong>$<?= number_format($totales['net']) ?></strong>
        <a href="?abrir=envio">Continuar</a>
    </div>

    <?php endif ?>
</div>
