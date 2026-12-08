<!-- en que paso va la compra ($pasoActual se pone antes del include) -->
<p class="pasos">
    <?php if ($pasoActual == 1): ?><b>Carrito</b><?php else: ?>Carrito<?php endif ?> &gt;
    <?php if ($pasoActual == 2): ?><b>Envío</b><?php else: ?>Envío<?php endif ?> &gt;
    <?php if ($pasoActual == 3): ?><b>Confirmar</b><?php else: ?>Confirmar<?php endif ?>
</p>
