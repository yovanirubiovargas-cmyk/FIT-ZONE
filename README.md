# FIT ZONE

Proyecto escolar: tienda en línea de ropa deportiva.

## Funcionalidades

- Catálogo, carrito, tallas, cupones y promociones.
- Registro, inicio de sesión y perfil de usuario.
- Pedidos con modo de demostración o pagos de prueba con Stripe.
- Panel de administración y notificaciones push.

## Tecnologías

PHP 8+, MySQL, HTML, CSS y JavaScript. No requiere Composer.

## Instalación local con XAMPP

1. Coloca el proyecto en `C:\xampp\htdocs\fitzoneyovanni`.
2. Inicia Apache y MySQL desde el panel de XAMPP.
3. Importa [`database/fitzone_mysql.sql`](database/fitzone_mysql.sql) con phpMyAdmin.
   **Aviso:** el script elimina y vuelve a crear las tablas de Fit Zone; no lo
   ejecutes sobre una base de datos que necesites conservar.
4. Abre <http://localhost/fitzoneyovanni>.

La conexión local usa estos valores predeterminados: `127.0.0.1:3306`,
base de datos `fitzone_tienda`, usuario `root` y contraseña vacía. Si tu
instalación usa otros datos, configura `FITZONE_DB_HOST`, `FITZONE_DB_PORT`,
`FITZONE_DB_NAME`, `FITZONE_DB_USER` y `FITZONE_DB_PASS` en el entorno de PHP.

Se requieren las extensiones PHP PDO MySQL, cURL y OpenSSL para la conexión a
la base de datos, Stripe y las notificaciones push.

## Pagos y notificaciones

Sin una clave de Stripe configurada, el sitio funciona en modo de demostración.
Para probar pagos, configura `STRIPE_SECRET_KEY` y `STRIPE_WEBHOOK_SECRET` como
variables de entorno de Apache/PHP; usa claves de prueba y no las guardes en el
repositorio. Si instalas el proyecto en otra ruta, actualiza también
`FITZONE_URL` en la configuración local de Apache.

Las claves VAPID se generan al habilitar notificaciones y se guardan en
`datos/vapid.json`. Ese archivo y los datos de sesión están excluidos por
`.gitignore`; no los publiques.

## Habilitar una cuenta de administración

Después de registrar la cuenta, ejecuta desde la carpeta del proyecto:

```powershell
php database\administrador.php correo@ejemplo.com
```

El comando solo funciona desde la terminal y habilita una cuenta existente.
