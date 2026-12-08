<!doctype html>
<html lang="es-MX">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <meta name="theme-color" content="#1d2b22"><meta name="description" content="Ropa deportiva para mujer y hombre en Fit Zone.">
        <link rel="manifest" href="manifest.webmanifest">
        <link rel="apple-touch-icon" href="imagenes/apple-touch-icon.png">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <title>Fit Zone</title>
        <link rel="icon" href="imagenes/logo.svg">
        <link rel="stylesheet" href="assets/fz/fitzone.css">
        <link rel="stylesheet" href="assets/fz/compra.css">
        <script defer src="assets/fz/dispositivo.js"></script>
    </head>
    
    <body data-csrf="<?= h($_SESSION['csrf']) ?>">
        <div class="shipping-strip">Envío gratis desde <strong>$<?= number_format(ENVIO_GRATIS_DESDE) ?> MXN</strong></div>
        <header class="mast">
            <div class="wrap mast-inner">
                <a class="brand" href="index.php"> Fit  <img src="imagenes/logo.svg"> Zone</a>
                    <nav class="main-nav">
                        <a href="index.php">Inicio</a>
                        <a href="index.php?seccion=tendencia">Tendencia</a>
                            <select class="select" id="categoria">
                                <option value="">Categorías</option>
                                <option value="index.php?seccion=mujer">Mujer</option>
                                <option value="index.php?seccion=hombre">Hombre</option>
                            </select>
                            <script>
                            document.getElementById('categoria').addEventListener('change', function() {
                                if (this.value !== '') {
                                window.location.href = this.value;
                                                        }
                                });
                            </script>
                        <a class="sale-link" href="index.php?seccion=ofertas">Ofertas</a>
                    </nav>
                <nav class="actions" aria-label="Mi cuenta y compras">
                    <a class="campana" href="?abrir=avisos" aria-label="Notificaciones">♡ <span>Notificaciones</span></a>
                    <a href="?abrir=perfil">Entrar</a>
                    <a href="?abrir=bolsa" aria-label="Ver bolsa de compras">Carrito <span id="cantidad"><?= $cantidadEnBolsa ?></span></a>
                </nav>
            </div>
        </header>


        <main id="principal">
            <?php if ($pagina === 'catalogo'): ?>
                <?php include __DIR__ . '/catalogo.php'; ?>
            <?php else: ?>
            <section class="wrap pantalla">
                    <?php if (isset($_SESSION['mensaje'])): ?>
                <p class="mensaje" role="status"><?= h($_SESSION['mensaje']) ?></p>
                    <?php unset($_SESSION['mensaje']); ?>
                    <?php endif ?>
                <?php
            // las paginas permitidas estan en TiendaController
                $vista = $pagina;
                if (in_array($pagina, ['registro','editar','pedidos'], true)) $vista = 'perfil';
                include __DIR__ . '/' . $vista . '.php';
                ?>
            </section>
            <?php endif ?>
        </main>


        <nav class="mobile-tabs" aria-label="Navegación móvil">
            <a href="index.php">⌂<span>Inicio</span></a>
            <a href="index.php?seccion=tendencia">✦<span>Tendencia</span></a>
            <a href="index.php?seccion=ofertas">％<span>Ofertas</span></a>
            <a href="index.php?abrir=bolsa">▢<span>Carrito (<?= $cantidadEnBolsa ?>)</span></a>
        </nav>
        <footer>
            <div class="wrap">
                <a class="brand" href="index.php"><img src="imagenes/logo.svg" alt=""> Fit Zone</a>
                <span>México · Precios en MXN</span>
            </div>
        </footer>
</body>
</html>
