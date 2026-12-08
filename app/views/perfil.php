<?php if (!$usuario || $pagina === 'editar'): ?>
    <?php
    $registro = !$usuario && $pagina === 'registro';
    $accion = $usuario ? 'profile' : ($registro ? 'register' : 'login');
    $titulo = $usuario ? 'Editar perfil' : ($registro ? 'Crea tu cuenta' : 'Qué gusto verte');
    ?>
    <section class="auth-layout">
      <div class="auth-art" aria-hidden="true">
        <span class="auth-kicker">FIT ZONE · MUÉVETE A TU MANERA</span><div class="auth-shape shape-one"></div><div class="auth-shape shape-two"></div><div class="auth-art-copy"><b>Tu próximo<br>movimiento<br><em>empieza aquí.</em></b><small>Encuentra tu ritmo. Nosotros ponemos el outfit.</small></div></div>
      <div class="auth-card">
        <a class="auth-back" href="index.php">← Volver a la tienda</a>
        <p class="auth-eyebrow"><?= $registro ? 'Únete a Fit Zone' : ($usuario ? 'Tus datos' : 'Tu espacio Fit Zone') ?></p>
        <h1><?= $titulo ?></h1>
        <p class="auth-intro"><?= $registro ? 'Guarda tus favoritos, sigue tus pedidos y encuentra prendas para tu siguiente reto.' : ($usuario ? 'Actualiza la información de tu cuenta.' : 'Inicia sesión y vuelve a lo que te mueve.') ?></p>
        <form class="auth-form" method="post" action="api.php?action=<?= $accion ?>">
            <?php camposFormulario($pagina); ?>
            <?php if ($registro || $usuario): ?>
                <label>Nombre completo<input name="name" autocomplete="name" placeholder="Ej. Ana García" value="<?= h($usuario['nombre'] ?? '') ?>" required></label>
            <?php endif ?>
            <label>Correo electrónico<input type="email" name="email" autocomplete="email" placeholder="tu@correo.com" value="<?= h($usuario['email'] ?? '') ?>" required></label>
            <label>Contraseña<input type="password" name="password" autocomplete="<?= $registro ? 'new-password' : 'current-password' ?>" placeholder="<?= $registro ? 'Mínimo 8 caracteres' : 'Escribe tu contraseña' ?>" <?= $registro ? 'minlength="8"' : '' ?> required></label>
            <?php if ($registro): ?><p class="form-hint">Al crear tu cuenta podrás consultar tus pedidos desde tu perfil.</p><?php endif ?>
            <button class="auth-submit"><?= $usuario ? 'Guardar cambios' : ($registro ? 'Crear mi cuenta' : 'Iniciar sesión') ?><span aria-hidden="true">→</span></button>
        </form>
        <?php if (!$usuario): ?><p class="auth-switch"><?= $registro ? '¿Ya tienes cuenta?' : '¿Primera vez en Fit Zone?' ?> <a href="?abrir=<?= $registro ? 'perfil' : 'registro' ?>"><?= $registro ? 'Inicia sesión' : 'Crea tu cuenta' ?></a></p><?php endif ?>
        <p class="auth-secure">Tus datos se guardan de forma segura.</p>
      </div>
    </section>
<?php else: ?>
    <div class="profile-heading"><div><p class="auth-eyebrow">TU ESPACIO FIT ZONE</p><h1>Mi cuenta</h1><p class="auth-intro">Administra tu perfil y mantén tus pedidos a la mano.</p></div><a class="profile-edit" href="?abrir=editar">Editar datos <span>→</span></a></div>
    <div class="profile-grid">
      <section class="profile-card identity-card">
        <div class="identity-top"><div class="avatar-frame"><?php if ($tieneFoto): ?><img class="avatar" src="api.php?action=avatar" alt="Foto de perfil"><?php else: ?><span class="avatar-placeholder" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($usuario['nombre'],0,1))) ?></span><?php endif ?></div><div><span class="profile-label">PERFIL</span><h2><?= h($usuario['nombre']) ?></h2><p><?= h($usuario['email']) ?></p></div></div>
        <div class="profile-divider"></div><h3>Foto de perfil</h3><p class="profile-help">Sube una foto o toma una nueva. La vista se adapta al tamaño de tu pantalla.</p>
        <form class="photo-form" method="post" enctype="multipart/form-data" action="api.php?action=photo">
          <?php camposFormulario('perfil'); ?>
          <label class="upload-control"><span class="upload-icon">↑</span><span><b>Elegir una imagen</b><small>JPG, PNG o WEBP</small></span><input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required></label>
          <div class="camera-actions"><button class="camera-button" type="button" id="usar-camara"><span>◉</span> Abrir cámara</button><button class="capture-button" type="button" id="capturar" hidden>Tomar foto</button><button class="save-photo" type="submit">Guardar foto</button></div>
          <video class="camera-preview" id="vista-camara" autoplay playsinline muted hidden></video><p class="camera-note" id="estado-camara" role="status"></p>
        </form>
      </section>
      <aside class="profile-card profile-note"><span class="note-icon">✦</span><p class="profile-label">A TU RITMO</p><h2>Todo listo para tu siguiente meta.</h2><p>Consulta tus compras y mantén tus datos actualizados desde aquí.</p><div class="note-orbit"></div></aside>
    </div>
    <h2>Mis pedidos</h2>
        <?php if (!$pedidos): ?><p>Aquí aparecerán tus pedidos.</p><?php endif ?>
    <?php foreach ($pedidos as $pedido): ?><p><?= h($pedido['id']) ?> · <?= h($pedido['estado']) ?> · $<?= number_format($pedido['total']) ?> MXN</p><?php endforeach ?>
    <?php if ($esAdministrador): ?><a href="?abrir=admin">Administrar tienda</a><?php endif ?>
    <form method="post" action="api.php?action=logout"><?php camposFormulario('perfil'); ?><button>Cerrar sesión</button></form>
<?php endif ?>

