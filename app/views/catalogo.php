<?php if ($seccion === 'inicio'): ?>
<section class="campaign"><img src="imagenes/portada.png" alt="Ropa deportiva Fit Zone" fetchpriority="high"><div class="wrap campaign-copy"><p class="overline"><i></i> Nueva colección deportiva</p><h1>ENTRENA A TU<br><em>RITMO.</em></h1><p class="campaign-desc">Prendas para moverte con comodidad, energía y estilo dentro y fuera del entrenamiento.</p><a class="hero-cta" href="#ropa">Explorar prendas</a></div></section>
<?php elseif ($seccion === 'ofertas'): ?>
<section class="offer-hero"><div class="wrap"><a class="section-back" href="index.php">← Volver al inicio</a><p class="overline"><i></i> Fit Zone</p><h1>OFERTAS<span>.</span></h1><p>Prendas deportivas con precio especial.</p></div></section>
<?php endif ?>

<?php if (in_array($seccion, ['inicio','tendencia'], true)): ?>
<section class="wrap collection trends" id="tendencias">
  <?php if ($seccion === 'tendencia'): ?><a class="section-back" href="index.php">← Volver al inicio</a><?php endif ?>
  <div class="section-heading"><div><p class="eyebrow">Lo que todos quieren</p><h2>En <span>tendencia</span></h2></div><?php if ($seccion === 'inicio'): ?><?php endif ?></div>
  <div class="trend-products"><?php $destacados = array_slice($catalogo,0,4,true); foreach ($destacados as $prenda): ?>
    <a class="product" href="index.php?prenda=<?= h($prenda['id']) ?>"><div class="photo"><img src="<?= h($prenda['imagen']) ?>" loading="lazy" alt="<?= h($prenda['nombre'] . ' color ' . $prenda['color']) ?>"><b class="trend-badge">Favorito</b></div><div class="product-info"><span class="meta"><?= h($prenda['categoria'] . ' / ' . $prenda['uso']) ?></span><h3><?= h($prenda['nombre']) ?></h3><p class="money">$<?= number_format($prenda['precio']) ?></p></div></a>
  <?php endforeach ?></div>
</section>
<?php endif ?>



<?php if (in_array($seccion, ['inicio','mujer','hombre','ofertas'], true)): ?>
<section class="wrap collection" id="ropa">
  <?php if (in_array($seccion,['mujer','hombre'],true)): ?><a class="section-back" href="index.php">← Volver al inicio</a><?php endif ?>
  <h2><?= $ofertas ? 'Ofertas deportivas' : ($seccion === 'mujer' ? 'Ropa deportiva para mujer' : ($seccion === 'hombre' ? 'Ropa deportiva para hombre' : 'Ropa deportiva')) ?></h2>
  <details class="filter-panel" <?= ($buscar !== '' || $categoria !== 'Todo' || $orden !== 'original') ? 'open' : '' ?>><summary><span class="filter-summary-icon">☷</span><span><b>Encuentra tu outfit</b><small>Filtra por prenda, colección o precio</small></span><span class="filter-toggle">Filtros y orden <i>＋</i></span></summary>
    <form method="get" action="index.php#ropa" class="tools filtros-catalogo"><input type="hidden" name="seccion" value="<?= h($seccion) ?>">
      <label class="search-filter"><span>Buscar prendas</span><input type="search" name="buscar" value="<?= h($buscar) ?>" placeholder="Ej. leggings, running, negro"></label>
      <?php if (in_array($seccion,['mujer','hombre'],true)): ?><input type="hidden" name="categoria" value="<?= h($categoria) ?>"><?php else: ?><label><span>Colección</span><select name="categoria"><?php foreach (['Todo','Mujer','Hombre','Unisex'] as $opcion): ?><option <?= $categoria === $opcion ? 'selected' : '' ?>><?= $opcion ?></option><?php endforeach ?></select></label><?php endif ?>
      <label><span>Ordenar por</span><select name="orden"><?php foreach ($ordenes as $valor => $nombre): ?><option value="<?= $valor ?>" <?= $orden === $valor ? 'selected' : '' ?>><?= $nombre ?></option><?php endforeach ?></select></label>
      <button><span>Mostrar prendas</span><b>→</b></button>
    </form>
  </details>
  <div id="productos"><?php foreach ($resultados as $prenda): ?><a class="product" href="index.php?prenda=<?= h($prenda['id']) ?>"><div class="photo"><img src="<?= h($prenda['imagen']) ?>" loading="lazy" alt="<?= h($prenda['nombre'] . ' en color ' . $prenda['color']) ?>"><?php if ($prenda['descuento']): ?><b class="discount">−<?= h($prenda['descuento']) ?>%</b><?php endif ?></div><div class="product-info"><span class="meta"><?= h($prenda['categoria'] . ' / ' . $prenda['uso']) ?></span><h3><?= h($prenda['nombre']) ?></h3><p class="money">$<?= number_format($prenda['precio']) ?><?php if ($prenda['descuento']): ?> <del>$<?= number_format($prenda['anterior']) ?></del><?php endif ?></p></div></a><?php endforeach ?></div>
  <p id="resultados"><?= $resultados ? count($resultados) . ' prendas' : 'No hay prendas con esos filtros.' ?></p>
  <?php if ($cupones): ?><section class="coupons"><h2>Cupones activos</h2><?php foreach ($cupones as $c): ?><p><strong><?= h($c['codigo']) ?></strong> Aplica este código en tu bolsa para descontar <?= h($c['porcentaje']) ?>% de tu compra.</p><?php endforeach ?></section><?php endif ?>
</section>
<?php endif ?>
