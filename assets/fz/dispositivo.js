// La compra funciona con PHP. JavaScript se usa aquí para acceder al dispositivo.
if (document.getElementById('vibrar')) navigator.vibrate?.([100, 60, 140]);

const video = document.getElementById('vista-camara');
const capturar = document.getElementById('capturar');

document.getElementById('usar-camara')?.addEventListener('click', async () => {
    try {
        if (!video.srcObject) video.srcObject = await navigator.mediaDevices.getUserMedia({video: {facingMode: 'user', width: {ideal: 1280}, height: {ideal: 960}}, audio: false});
        video.hidden = capturar.hidden = false;
        document.getElementById('estado-camara').textContent = 'Encuadra tu foto y toca “Tomar foto”.';
    } catch {
        document.getElementById('estado-camara').textContent = 'Revisa el permiso de cámara o elige una imagen desde tus archivos.';
    }
});

document.querySelector('[name=foto]')?.addEventListener('change', e => {
    const archivo = e.target.files?.[0];
    if (archivo) document.getElementById('estado-camara').textContent = `Imagen seleccionada: ${archivo.name}`;
});

capturar?.addEventListener('click', () => {
    if (!video.videoWidth) return;
    const lienzo = document.createElement('canvas');
    lienzo.width = lienzo.height = 480;
    const lado = Math.min(video.videoWidth, video.videoHeight);
    lienzo.getContext('2d').drawImage(video, (video.videoWidth-lado)/2, (video.videoHeight-lado)/2, lado, lado, 0, 0, 480, 480);
    lienzo.toBlob(foto => {
        if (!foto) return;
        const archivos = new DataTransfer();
        archivos.items.add(new File([foto], 'perfil.jpg', {type: 'image/jpeg'}));
        document.querySelector('[name=foto]').files = archivos.files;
        video.srcObject.getTracks().forEach(pista => pista.stop());
        video.srcObject = null;
        video.hidden = capturar.hidden = true;
        document.getElementById('estado-camara').textContent = 'Foto lista. Pulsa Guardar foto.';
    }, 'image/jpeg', 0.85);
});


// ---- botones + y - del carrito ----
const botonesMas = document.querySelectorAll('.btn-mas');
const botonesMenos = document.querySelectorAll('.btn-menos');

for (let i = 0; i < botonesMas.length; i++) {
    botonesMas[i].addEventListener('click', function () {
        const form = this.closest('form');
        const input = form.querySelector('input[name=qty]');
        if (Number(input.value) < Number(input.max)) {
            input.value = Number(input.value) + 1;
            form.submit();
        }
    });
}

for (let i = 0; i < botonesMenos.length; i++) {
    botonesMenos[i].addEventListener('click', function () {
        const form = this.closest('form');
        const input = form.querySelector('input[name=qty]');
        if (Number(input.value) > 1) {
            input.value = Number(input.value) - 1;
            form.submit();
        } else {
            // si queda en 0 mejor lo quitamos
            form.querySelector('.btn-quitar').click();
        }
    });
}


// ---- boton de agregar que esta abajo en el celular ----
const botonAbajo = document.getElementById('agregar-abajo');
if (botonAbajo) {
    botonAbajo.addEventListener('click', function () {
        const form = document.getElementById('form-producto');
        if (!form.querySelector('input[name=size]:checked')) {
            alert('Primero elige una talla');
            form.scrollIntoView();
            return;
        }
        form.submit();
    });
}



const csrf = document.body.dataset.csrf;

// convierte la clave publica del servidor al formato que pide el navegador
function claveABytes(texto) {
    let base64 = texto.replace(/-/g, '+').replace(/_/g, '/');
    while (base64.length % 4 != 0) {
        base64 += '=';
    }
    const raw = atob(base64);
    const bytes = new Uint8Array(raw.length);
    for (let i = 0; i < raw.length; i++) {
        bytes[i] = raw.charCodeAt(i);
    }
    return bytes;
}

async function enviarAlServidor(accion, datos) {
    const res = await fetch('api.php?action=' + accion, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-Token': csrf},
        body: JSON.stringify(datos || {})
    });
    return res.json();
}

async function activarPush() {
    const registro = await navigator.serviceWorker.register('sw.js');
    await navigator.serviceWorker.ready;

    let suscripcion = await registro.pushManager.getSubscription();
    if (!suscripcion) {
        const res = await fetch('api.php?action=vapid');
        const datos = await res.json();
        suscripcion = await registro.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: claveABytes(datos.publica)
        });
    }
    // se guarda en la base de datos para poder mandarle avisos despues
    await enviarAlServidor('suscribir', suscripcion.toJSON());
}

const textoAvisos = document.getElementById('permiso-avisos');
const botonActivar = document.getElementById('activar-avisos');
const botonProbar = document.getElementById('probar-avisos');

function revisarAvisos() {
    if (!textoAvisos) return;

    const esIphone = /iPhone|iPad/.test(navigator.userAgent);
    const instalada = window.navigator.standalone == true || window.matchMedia('(display-mode: standalone)').matches;

    if (!window.isSecureContext) {
        textoAvisos.textContent = 'Solo funcionan con https://';
        return;
    }
    if (esIphone && !instalada) {
        textoAvisos.textContent = 'En iPhone: Compartir > "Agregar a pantalla de inicio" y abre desde el icono.';
        return;
    }
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        textoAvisos.textContent = 'Tu navegador no las soporta.';
        return;
    }
    if (Notification.permission == 'denied') {
        textoAvisos.textContent = 'Bloqueadas en la configuración del navegador.';
        return;
    }
    if (Notification.permission == 'granted') {
        textoAvisos.textContent = 'Activadas en este dispositivo.';
        botonProbar.hidden = false;
        return;
    }
    textoAvisos.textContent = 'Recibe ofertas y el estado de tus pedidos.';
    botonActivar.hidden = false;
}

if (botonActivar) {
    botonActivar.addEventListener('click', async function () {
        const permiso = await Notification.requestPermission();
        if (permiso != 'granted') {
            textoAvisos.textContent = 'No se dio permiso.';
            return;
        }
        try {
            await activarPush();
            botonActivar.hidden = true;
            revisarAvisos();
        } catch (error) {
            textoAvisos.textContent = 'Error al activar: ' + error.message;
        }
    });
}

if (botonProbar) {
    botonProbar.addEventListener('click', async function () {
        try {
            await activarPush();
            await enviarAlServidor('probar-aviso');
            textoAvisos.textContent = 'Enviada.';
        } catch (error) {
            textoAvisos.textContent = 'No se pudo mandar la prueba: ' + error.message;
        }
    });
}

revisarAvisos();

// si ya tenia permiso, se vuelve a guardar la suscripcion (por si inicio sesion)
if (window.isSecureContext && 'serviceWorker' in navigator && 'PushManager' in window && Notification.permission == 'granted') {
    activarPush().catch(function () {});
}
