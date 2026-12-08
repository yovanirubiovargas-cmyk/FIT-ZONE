<?php $prenda = $prendaActual; ?>
<?php if (!$prenda): ?>
    <h1>Modelo no encontrado</h1>
    <a href="index.php">Volver a la tienda</a>
<?php else: ?>
    <a class="volver" href="index.php">&lt; Volver</a>

    <article class="producto-detalle">
        <div class="producto-foto">
            <img src="<?= h($prenda['imagen']) ?>" alt="<?= h($prenda['nombre']) ?>">
            <?php if ($prenda['descuento']): ?><span class="etiqueta-descuento">-<?= $prenda['descuento'] ?>%</span><?php endif ?>
        </div>
        <div>
            <p class="categoria"><?= h($prenda['categoria']) ?> · <?= h($prenda['uso']) ?></p>
            <h1><?= h($prenda['nombre']) ?></h1>
            <p class="precio">
                $<?= number_format($prenda['precio']) ?> MXN
                <?php if ($prenda['descuento']): ?><del>$<?= number_format($prenda['anterior']) ?></del><?php endif ?>
            </p>
            <p><?= h($prenda['detalle']) ?></p>
            <p>Color: <strong><?= h($prenda['color']) ?></strong></p>

            <form method="post" action="api.php?action=agregar" id="form-producto">
                <?php camposFormulario('producto'); ?>
                <input type="hidden" name="id" value="<?= h($prenda['id']) ?>">
                <p class="subtitulo">Elige tu talla</p>
                <div class="tallas">
                    <?php foreach (TALLAS as $talla): ?>
                        <label>
                            <input type="radio" name="size" value="<?= h($talla) ?>" required>
                            <span><?= h($talla) ?></span>
                        </label>
                    <?php endforeach ?>
                </div>
                <button class="boton-grande"><?= h(TEXTO_BOTON) ?></button>
            </form>

            <p class="info-envio">Envío gratis desde $<?= number_format(ENVIO_GRATIS_DESDE) ?> MXN</p>
        </div>
    </article>

    <?php if ($relacionados): ?>
        <h2>También te puede gustar</h2>
        <div class="relacionados">
            <?php foreach ($relacionados as $otra): ?>
                <a class="product" href="index.php?prenda=<?= h($otra['id']) ?>">
                    <div class="photo"><img src="<?= h($otra['imagen']) ?>" alt="<?= h($otra['nombre']) ?>"></div>
                    <div class="product-info"><h3><?= h($otra['nombre']) ?></h3><p class="money">$<?= number_format($otra['precio']) ?></p></div>
                </a>
            <?php endforeach ?>
        </div>
    <?php endif ?>

    <!-- barra de abajo solo para celular -->
    <div class="barra-celular">
        <strong>$<?= number_format($prenda['precio']) ?></strong>
        <button type="button" id="agregar-abajo"><?= h(TEXTO_BOTON) ?></button>
    </div>
<?php endif ?>
