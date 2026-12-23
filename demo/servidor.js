// Corre Laravel dentro del navegador, en un hilo aparte. Recibe pedidos HTTP de la
// página principal y devuelve las respuestas, igual que haría un servidor.
import { PHP, PHPRequestHandler, loadPHPRuntime } from '@php-wasm/universal';
import * as cargador from './node_modules/@php-wasm/web-8-4/asyncify/php_8_4.js';

const APP = '/app';
const BASE = `${APP}/database/database.sqlite`;
const sitio = new URL('.', self.location.href);

const avisar = (tipo, datos = {}, transferir = []) => self.postMessage({ tipo, ...datos }, transferir);

/** Las cookies de la aplicación. Se guardan junto con los datos para no perder la sesión al recargar. */
class Cookies {
  constructor(guardadas) {
    this.valores = new Map(guardadas);
  }

  rememberCookiesFromResponseHeaders(cabeceras) {
    for (const cookie of cabeceras['set-cookie'] ?? []) {
      const [par, ...opciones] = cookie.split(';');
      const corte = par.indexOf('=');
      const nombre = par.slice(0, corte).trim();
      if (opciones.some((opcion) => /^\s*max-age=0\s*$/i.test(opcion))) this.valores.delete(nombre);
      else this.valores.set(nombre, par.slice(corte + 1));
    }
  }

  getCookieRequestHeader() {
    return [...this.valores].map(([nombre, valor]) => `${nombre}=${valor}`).join('; ');
  }
}

let recibido = 0;

/** Descarga un archivo comprimido con gzip, avisando cuánto va. */
async function bajar(nombre) {
  const respuesta = await fetch(new URL(nombre, sitio));
  if (!respuesta.ok) throw new Error(`No se pudo descargar ${nombre} (${respuesta.status}).`);
  const contador = new TransformStream({
    transform(parte, control) {
      recibido += parte.byteLength;
      avisar('avance', { recibido });
      control.enqueue(parte);
    },
  });
  return new Response(respuesta.body.pipeThrough(contador).pipeThrough(new DecompressionStream('gzip'))).arrayBuffer();
}

/** El paquete es un índice en JSON seguido por el contenido de todos los archivos. */
function desempaquetar(php, datos) {
  const largo = new DataView(datos).getUint32(0);
  const indice = JSON.parse(new TextDecoder().decode(new Uint8Array(datos, 4, largo)));
  let posicion = 4 + largo;
  const carpetas = new Set();
  for (const [ruta, tamanio] of indice) {
    const destino = `${APP}/${ruta}`;
    const carpeta = destino.slice(0, destino.lastIndexOf('/'));
    if (!carpetas.has(carpeta)) {
      php.mkdir(carpeta);
      carpetas.add(carpeta);
    }
    php.writeFile(destino, new Uint8Array(datos, posicion, tamanio));
    posicion += tamanio;
  }
  for (const carpeta of ['framework/sessions', 'framework/cache/data', 'framework/views', 'logs', 'fonts']) {
    php.mkdir(`${APP}/storage/${carpeta}`);
  }
}

async function iniciar({ base, cookies: guardadas, direccion }) {
  const [binario, paquete] = await Promise.all([bajar('php.wasm.gz'), bajar('app.bin.gz')]);
  avisar('preparando');

  const php = new PHP(await loadPHPRuntime(cargador, {
    instantiateWasm(importaciones, listo) {
      WebAssembly.instantiate(binario, importaciones).then(({ instance, module }) => listo(instance, module));
      return {};
    },
  }));
  desempaquetar(php, paquete);

  php.writeFile(`${APP}/.env`, [
    'APP_NAME="Salones de Fiestas"', 'APP_ENV=production', 'APP_DEBUG=false',
    'APP_KEY=base64:c2Fsb25lcy1kZS1maWVzdGFzLWRlbW8tcHVibGljYSE=',
    `APP_URL=${direccion}`, `ASSET_URL=${sitio.href.replace(/\/$/, '')}`,
    'APP_LOCALE=es', 'SALON_DEMO=true', 'LOG_CHANNEL=stderr',
    'DB_CONNECTION=sqlite', 'SESSION_DRIVER=database', 'CACHE_STORE=database', 'QUEUE_CONNECTION=sync', 'BCRYPT_ROUNDS=4', 'SESSION_LIFETIME=20160',
  ].join('\n'));

  php.writeFile(BASE, new Uint8Array(base ?? []));
  const salida = await php.run({
    code: `<?php
      // Las pantallas ya vienen compiladas: con esta fecha, Laravel no las vuelve a compilar
      foreach (glob('${APP}/storage/framework/views/*.php') as $vista) touch($vista, time() + 60);
      require '${APP}/vendor/autoload.php';
      $app = require '${APP}/bootstrap/app.php';
      $consola = $app->make(Illuminate\\Contracts\\Console\\Kernel::class);
      foreach ([${base ? '' : "['migrate', ['--seed' => true, '--force' => true]],"} ['config:cache', []]] as [$orden, $opciones]) {
          if ($consola->call($orden, $opciones) !== 0) exit($consola->output());
      }
      echo 'listo';`,
  });
  if (!salida.text.endsWith('listo')) throw new Error(`No se pudieron cargar los datos: ${salida.text} ${salida.errors}`);

  const cookies = new Cookies(guardadas);
  const servidor = new PHPRequestHandler({
    php,
    cookieStore: cookies,
    documentRoot: `${APP}/public`,
    absoluteUrl: direccion,
    getFileNotFoundAction: () => ({ type: 'internal-redirect', uri: '/index.php' }),
  });

  return { php, servidor, cookies };
}

let listo;
let cola = Promise.resolve();

self.onmessage = ({ data }) => {
  if (data.tipo === 'iniciar') {
    listo = iniciar(data);
    listo.then(() => avisar('listo'), (error) => avisar('error', { mensaje: error.message }));
    return;
  }

  // De a un pedido por vez, en orden
  cola = cola.then(async () => {
    try {
      const { php, servidor, cookies } = await listo;
      const respuesta = await servidor.request(data.pedido);
      if (respuesta.httpStatusCode >= 500 || respuesta.errors) console.error(respuesta.httpStatusCode, respuesta.errors);
      const cuerpo = respuesta.bytes.slice().buffer;
      const base = data.pedido.method === 'GET' ? null : php.readFileAsBuffer(BASE).slice().buffer;
      avisar('respuesta', { id: data.id, estado: respuesta.httpStatusCode, cabeceras: respuesta.headers, cuerpo, base, cookies: [...cookies.valores] }, [cuerpo, ...(base ? [base] : [])]);
    } catch (error) {
      avisar('respuesta', { id: data.id, fallo: error.message });
    }
  });
};
