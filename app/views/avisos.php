<div class="avisos">
    <h1>Notificaciones</h1>

    <div class="avisos-estado">
        <p id="permiso-avisos"></p>
        <button type="button" id="activar-avisos" hidden>Activar</button>
        <button type="button" id="probar-avisos" hidden>Probar</button>
    </div>

    <?php if (!$avisosVista): ?>
        <p>No hay avisos.</p>
    <?php endif ?>

    <ul class="avisos-lista">
        <?php foreach ($avisosVista as $aviso): ?>
            <li>
                <span><?= h($aviso['texto']) ?></span>
                <small><?= date('d/m/Y', strtotime($aviso['creado'])) ?></small>
            </li>
        <?php endforeach ?>
    </ul>
</div>
