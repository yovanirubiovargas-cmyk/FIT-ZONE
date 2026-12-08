<h1>Administrar tienda</h1>
<p>Para cambiar nombres, precios o fotos, edita <code>app/config/productos.php</code>. Los cambios se reflejan al abrir la tienda.</p>
<h2>Promociones</h2>
<?php $promociones[] = ['id'=>'', 'titulo'=>'', 'prenda'=>'', 'porcentaje'=>10, 'activa'=>1]; ?>
<?php foreach ($promociones as $promo): ?>
    <form method="post" action="api.php?action=manage">
        <?php camposFormulario('admin'); ?>
        <input type="hidden" name="tipo" value="promo">
        <input type="hidden" name="id" value="<?= h($promo['id']) ?>">
        <label>Nombre de la promoción<input name="titulo" value="<?= h($promo['titulo']) ?>" required></label>
        <label>Modelo<select name="prenda">
            <?php foreach ($catalogo as $prenda): ?>
                <option value="<?= h($prenda['id']) ?>" <?= $promo['prenda'] === $prenda['id'] ? 'selected' : '' ?>><?= h($prenda['nombre']) ?></option>
            <?php endforeach ?>
        </select></label>
        <label>Descuento (%)<input type="number" name="porcentaje" min="1" max="90" value="<?= (int)$promo['porcentaje'] ?>" required></label>
        <label><input type="checkbox" name="activo" <?= $promo['activa'] ? 'checked' : '' ?>> Activa</label>
        <button><?= $promo['id'] ? 'Actualizar promoción' : 'Crear promoción' ?></button>
    </form>
<?php endforeach ?>
<h2>Cupones</h2>
<?php $cuponesAdmin[] = ['codigo'=>'', 'porcentaje'=>10, 'activo'=>1]; ?>
<?php foreach ($cuponesAdmin as $cupon): ?>
    <form method="post" action="api.php?action=manage">
        <?php camposFormulario('admin'); ?>
        <input type="hidden" name="tipo" value="cupon">
        <label>Código<input name="codigo" value="<?= h($cupon['codigo']) ?>" <?= $cupon['codigo'] ? 'readonly' : '' ?> required></label>
        <label>Descuento (%)<input type="number" name="porcentaje" min="1" max="90" value="<?= (int)$cupon['porcentaje'] ?>" required></label>
        <label><input type="checkbox" name="activo" <?= $cupon['activo'] ? 'checked' : '' ?>> Activo</label>
        <button><?= $cupon['codigo'] ? 'Actualizar cupón' : 'Crear cupón' ?></button>
    </form>
<?php endforeach ?>
<h2>Pedidos</h2>
<?php foreach ($pedidosAdmin as $pedido): ?>
    <p><?= h($pedido['id']) ?> · $<?= number_format($pedido['total']) ?> · <?= h($pedido['estado']) ?></p>
    <?php if (isset(SIGUIENTE_ESTADO[$pedido['estado']])): ?>
        <form method="post" action="api.php?action=manage">
            <?php camposFormulario('admin'); ?>
            <input type="hidden" name="tipo" value="pedido">
            <input type="hidden" name="id" value="<?= h($pedido['id']) ?>">
            <button name="estado" value="<?= h(SIGUIENTE_ESTADO[$pedido['estado']]) ?>">Pasar a <?= h(SIGUIENTE_ESTADO[$pedido['estado']]) ?></button>
        </form>
    <?php endif ?>
<?php endforeach ?>
