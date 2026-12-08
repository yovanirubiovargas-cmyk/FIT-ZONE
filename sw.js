// service worker: recibe las notificaciones push aunque la pagina este cerrada

self.addEventListener('push', function (event) {
    let datos = {texto: 'Tienes un aviso nuevo en Fit Zone'};
    if (event.data) {
        datos = event.data.json();
    }

    event.waitUntil(
        self.registration.showNotification('Fit Zone', {
            body: datos.texto,
            icon: 'imagenes/icono-192.png',
            badge: 'imagenes/insignia-96.png',
            vibrate: [100, 50, 100]
        })
    );
});

// al tocar la notificacion se abre la pagina de avisos
self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    event.waitUntil(clients.openWindow('index.php?abrir=avisos'));
});
