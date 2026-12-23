// Hace de navegador para la aplicación: pide las páginas al Laravel que corre en
// servidor.js, las muestra en el marco y convierte clics y formularios en pedidos.
/* global TOTAL */

const DIRECCION = 'http://salon.demo'; // Dirección interna: ningún pedido sale a internet
const LUCES = 10;
const $ = (id) => document.getElementById(id);
const pantalla = $('pantalla');

const servidor = new Worker(new URL('servidor.js', import.meta.url), { type: 'module' });
const pendientes = new Map();
let numero = 0;
let actual = null;

// ---------- Datos guardados entre visitas ----------
const almacen = {
  abrir: () => new Promise((listo, fallo) => {
    const pedido = indexedDB.open('salones-de-fiestas', 1);
    pedido.onupgradeneeded = () => pedido.result.createObjectStore('datos');
    pedido.onsuccess = () => listo(pedido.result);
    pedido.onerror = () => fallo(pedido.error);
  }),
  async usar(modo, operacion) {
    try {
      const base = await this.abrir();
      return await new Promise((listo, fallo) => {
        const pedido = operacion(base.transaction('datos', modo).objectStore('datos'));
        pedido.onsuccess = () => listo(pedido.result);
        pedido.onerror = () => fallo(pedido.error);
      });
    } catch {
      return undefined; // Sin almacenamiento, la demo empieza de cero en cada visita
    }
  },
  leer() { return this.usar('readonly', (datos) => datos.get('base')); },
  guardar(base, cookies) { return this.usar('readwrite', (datos) => datos.put({ base, cookies, version: VERSION }, 'base')); },
  borrar() { return this.usar('readwrite', (datos) => datos.delete('base')); },
};
const VERSION = 1; // Subir este número descarta los datos guardados con una estructura vieja

// ---------- Pedidos ----------
function pedir(pedido) {
  return new Promise((listo, fallo) => {
    const id = ++numero;
    pendientes.set(id, { listo, fallo });
    servidor.postMessage({ tipo: 'pedido', id, pedido });
  });
}

async function navegar(ruta, { metodo = 'GET', cuerpo, historial = true } = {}) {
  $('cargando').hidden = false;
  try {
    for (let saltos = 0; saltos < 6; saltos++) {
      const respuesta = await pedir({
        url: ruta,
        method: metodo,
        headers: {
          host: new URL(DIRECCION).host,
          accept: 'text/html',
          ...(actual ? { referer: DIRECCION + actual } : {}),
          ...(cuerpo ? { 'content-type': 'application/x-www-form-urlencoded' } : {}),
        },
        ...(cuerpo ? { body: new TextEncoder().encode(cuerpo) } : {}),
      });
      if (respuesta.base) almacen.guardar(respuesta.base, respuesta.cookies);

      const destino = respuesta.cabeceras.location?.[0];
      if (destino && respuesta.estado >= 300 && respuesta.estado < 400) {
        const url = new URL(destino, DIRECCION);
        ruta = url.pathname + url.search;
        metodo = 'GET';
        cuerpo = undefined;
        continue;
      }

      const adjunto = respuesta.cabeceras['content-disposition']?.[0];
      if (adjunto?.startsWith('attachment')) return descargar(respuesta, adjunto);
      return mostrar(ruta, new TextDecoder().decode(respuesta.cuerpo), historial);
    }
    throw new Error('Demasiadas redirecciones.');
  } catch (error) {
    fallar(error.message);
  } finally {
    $('cargando').hidden = true;
  }
}

function descargar(respuesta, adjunto) {
  const enlace = document.createElement('a');
  enlace.href = URL.createObjectURL(new Blob([respuesta.cuerpo], { type: respuesta.cabeceras['content-type']?.[0] }));
  enlace.download = adjunto.match(/filename="?([^";]+)/)?.[1] ?? 'archivo';
  enlace.click();
  setTimeout(() => URL.revokeObjectURL(enlace.href), 10_000);
}

function mostrar(ruta, html, historial) {
  actual = ruta;
  const marca = `#${ruta}`;
  if (location.hash !== marca) history[historial ? 'pushState' : 'replaceState'](null, '', marca);
  pantalla.srcdoc = html;
}

// ---------- Marco ----------
pantalla.addEventListener('load', () => {
  const documento = pantalla.contentDocument;
  if (!documento?.body || documento.URL === 'about:blank') return;
  $('espera').hidden = true;
  pantalla.hidden = false;
  document.title = documento.title;

  documento.addEventListener('click', (evento) => {
    const enlace = evento.target.closest('a[href]');
    if (!enlace || evento.defaultPrevented) return;
    const url = new URL(enlace.href);
    evento.preventDefault();
    if (url.origin !== DIRECCION) return void window.open(url, '_blank', 'noopener');
    const ruta = url.pathname + url.search;
    if (evento.ctrlKey || evento.metaKey || evento.shiftKey) return void window.open(`${location.pathname}#${ruta}`, '_blank');
    navegar(ruta);
  });

  // La aplicación escucha en la fase de captura: acá llegan solo los envíos ya confirmados
  documento.addEventListener('submit', (evento) => {
    if (evento.defaultPrevented) return;
    evento.preventDefault();
    const formulario = evento.target;
    const datos = new URLSearchParams(new pantalla.contentWindow.FormData(formulario, evento.submitter));
    const url = new URL(formulario.getAttribute('action') || actual, DIRECCION);
    if (formulario.method === 'get') return void navegar(`${url.pathname}?${datos}`);
    navegar(url.pathname + url.search, { metodo: 'POST', cuerpo: datos.toString() });
  });
});

window.addEventListener('popstate', () => {
  const ruta = location.hash.slice(1);
  if (ruta && ruta !== actual) navegar(ruta, { historial: false });
});

// ---------- Inicio ----------
$('luces').innerHTML = '<svg viewBox="0 0 34 46"><path fill="#6f9297" d="M12 0h10v10H12z"/><path class="vidrio" d="M17 11c7.500 0 12.500 5.500 12.500 12.600C29.500 32 24 40.500 17 44 10 40.500 4.500 32 4.500 23.600 4.500 16.500 9.500 11 17 11z"/></svg>'.repeat(LUCES);

function fallar(mensaje) {
  pantalla.hidden = true;
  $('espera').hidden = false;
  $('luces').hidden = true;
  $('mensaje').textContent = `La demo no pudo continuar. ${mensaje} Recargá la página para intentar de nuevo.`;
  $('reiniciar').hidden = false;
}

servidor.onerror = (evento) => fallar(evento.message || 'Este navegador no puede ejecutarla.');
servidor.onmessage = ({ data }) => {
  if (data.tipo === 'avance') {
    const encendidas = Math.floor((data.recibido / TOTAL) * (LUCES - 1));
    [...$('luces').children].forEach((luz, i) => luz.classList.toggle('on', i < encendidas));
  } else if (data.tipo === 'preparando') {
    $('mensaje').textContent = 'Encendiendo las luces del salón. La primera vez tarda unos segundos.';
  } else if (data.tipo === 'listo') {
    [...$('luces').children].forEach((luz) => luz.classList.add('on'));
    $('reiniciar').hidden = false;
    navegar(location.hash.startsWith('#/') ? location.hash.slice(1) : '/agenda', { historial: false });
  } else if (data.tipo === 'error') {
    fallar(data.mensaje);
  } else if (data.tipo === 'respuesta') {
    const { listo, fallo } = pendientes.get(data.id);
    pendientes.delete(data.id);
    if (data.fallo) fallo(new Error(data.fallo));
    else listo(data);
  }
};

$('reiniciar').addEventListener('click', async () => {
  await almacen.borrar();
  location.replace(location.pathname);
});

const guardado = await almacen.leer();
const sirve = guardado?.version === VERSION;
servidor.postMessage({ tipo: 'iniciar', direccion: DIRECCION, base: sirve ? guardado.base : null, cookies: sirve ? guardado.cookies : [] });
