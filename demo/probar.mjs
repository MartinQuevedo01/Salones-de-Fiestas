// Abre la demo ya armada en Chrome y recorre lo principal, antes de publicarla.
import assert from 'node:assert/strict';
import { createReadStream, existsSync } from 'node:fs';
import { createServer } from 'node:http';
import { dirname, extname, join, normalize } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright-core';

const sitio = join(dirname(fileURLToPath(import.meta.url)), 'sitio');
const tipos = { '.html': 'text/html', '.js': 'text/javascript', '.css': 'text/css', '.svg': 'image/svg+xml', '.woff2': 'font/woff2' };

// Se sirve en una subcarpeta, como en GitHub Pages
const servidor = createServer((pedido, respuesta) => {
  const ruta = normalize(new URL(pedido.url, 'http://x').pathname.replace(/^\/demo\//, '')).replace(/^\.$/, 'index.html');
  const archivo = join(sitio, ruta);
  if (ruta.startsWith('..') || !existsSync(archivo)) return respuesta.writeHead(404).end();
  respuesta.writeHead(200, { 'content-type': tipos[extname(archivo)] ?? 'application/octet-stream' });
  return createReadStream(archivo).pipe(respuesta);
}).listen(0, '127.0.0.1');
await new Promise((listo) => servidor.once('listening', listo));

const navegador = await chromium.launch({ channel: 'chrome', args: ['--no-sandbox'] });
try {
  const pagina = await navegador.newPage();
  const errores = [];
  pagina.on('pageerror', (error) => errores.push(error.message));
  pagina.on('console', (mensaje) => mensaje.type() === 'error' && errores.push(mensaje.text()));

  await pagina.goto(`http://127.0.0.1:${servidor.address().port}/demo/`);
  const app = pagina.frameLocator('#pantalla');
  await app.getByRole('button', { name: 'Entrar como dueño' }).click({ timeout: 120_000 });
  await app.getByRole('heading', { name: 'Próximos sábados' }).waitFor();

  await app.getByRole('link', { name: /Quince de Martina/ }).first().click();
  const descarga = pagina.waitForEvent('download');
  await app.getByRole('link', { name: 'Descargar presupuesto' }).click();
  assert.equal((await descarga).suggestedFilename(), 'presupuesto-quince-de-martina.pdf');

  for (const seccion of ['Eventos', 'Clientes', 'Servicios', 'Ingresos', 'Configuración']) {
    await app.getByRole('navigation').getByRole('link', { name: seccion }).click();
    await app.getByRole('heading', { level: 1, name: new RegExp(seccion) }).waitFor();
  }

  assert.deepEqual(errores, []);
  console.log('La demo funciona.');
} finally {
  await navegador.close();
  servidor.close();
}
