// Arma la demo en demo/sitio: la aplicación sin dependencias de desarrollo, PHP
// compilado a WebAssembly y la página que los une. Se publica como sitio estático.
import { execFileSync } from 'node:child_process';
import { cpSync, existsSync, mkdirSync, mkdtempSync, readdirSync, readFileSync, rmSync, statSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { basename, dirname, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';
import { gzipSync } from 'node:zlib';
import { build } from 'esbuild';

const demo = dirname(fileURLToPath(import.meta.url));
const raiz = dirname(demo);
const sitio = join(demo, 'sitio');
const trabajo = mkdtempSync(join(tmpdir(), 'salon-'));

const ejecutar = (comando, ...argumentos) => execFileSync(comando, argumentos, { cwd: trabajo, stdio: 'inherit' });

// ---------- Aplicación ----------
for (const ruta of ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'artisan', 'composer.json', 'composer.lock']) {
  cpSync(join(raiz, ruta), join(trabajo, ruta), { recursive: true, filter: (origen) => !/\.sqlite|bootstrap\/cache\/.+\.php$/.test(origen) });
}
for (const carpeta of ['framework/views', 'framework/cache/data', 'framework/sessions', 'logs']) mkdirSync(join(trabajo, 'storage', carpeta), { recursive: true });

ejecutar('composer', 'install', '--no-dev', '--classmap-authoritative', '--no-interaction', '--no-progress', ...(process.env.COMPOSER_OPCIONES?.split(' ') ?? []));
ejecutar('php', 'artisan', 'view:cache');

// Sin comentarios, PHP tiene bastante menos para leer en cada página
ejecutar('php', '-r', `
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator('vendor', FilesystemIterator::SKIP_DOTS)) as $archivo) {
      if ($archivo->getExtension() === 'php' && ! str_contains($archivo->getPathname(), '.blade.')) {
          file_put_contents($archivo->getPathname(), php_strip_whitespace($archivo->getPathname()));
      }
  }
`);

// Lo que la demo no usa y solo haría más pesada la descarga
const sobra = [
  /(^|\/)(\.git|\.github|tests?|Tests|docs?|examples?|node_modules)\//,
  /^(?!vendor\/dompdf\/dompdf\/lib\/res\/).+\.(md|yml|yaml|dist|neon|lock|stub|xlf|png|jpg|js|css|map|scss|ts|vue)$/i,
  /^vendor\/(psy|laravel\/tinker|nikic|bin)\//, /^vendor\/[^/]+\/[^/]+\/bin\//,
  /^vendor\/nesbot\/carbon\/src\/Carbon\/Lang\/(?!(es|en)(_AR|_US)?\.php)/,
  /^vendor\/dompdf\/dompdf\/lib\/fonts\/(?!DejaVuSans(-Bold)?\.|installed-fonts)/,
  /^vendor\/laravel\/framework\/src\/Illuminate\/(Foundation\/resources|Mail\/resources|Notifications\/resources)\//,
  /^public\//, /^artisan$/,
];

const archivos = [];
(function recorrer(carpeta) {
  for (const nombre of readdirSync(carpeta).sort()) {
    const ruta = join(carpeta, nombre);
    const corta = relative(trabajo, ruta);
    if (statSync(ruta).isDirectory()) recorrer(ruta);
    else if (corta === 'public/index.php' || !sobra.some((patron) => patron.test(corta))) archivos.push([corta, readFileSync(ruta)]);
  }
})(trabajo);

const indice = Buffer.from(JSON.stringify(archivos.map(([ruta, contenido]) => [ruta, contenido.length])));
const largo = Buffer.alloc(4);
largo.writeUInt32BE(indice.length);

rmSync(sitio, { recursive: true, force: true });
mkdirSync(sitio, { recursive: true });
const app = gzipSync(Buffer.concat([largo, indice, ...archivos.map(([, contenido]) => contenido)]), { level: 9 });
writeFileSync(join(sitio, 'app.bin.gz'), app);

// ---------- PHP ----------
const motor = join(demo, 'node_modules/@php-wasm/web-8-4/asyncify');
const version = readdirSync(motor).find((nombre) => /^\d/.test(nombre));
const php = gzipSync(readFileSync(join(motor, version, 'php_8_4.wasm')), { level: 9 });
writeFileSync(join(sitio, 'php.wasm.gz'), php);

// ---------- Página ----------
await build({
  entryPoints: [join(demo, 'servidor.js'), join(demo, 'navegador.js')],
  outdir: sitio,
  bundle: true,
  minify: true,
  format: 'esm',
  target: 'es2022',
  external: ['module', 'fs', 'path', 'url', 'crypto', 'util', 'os', 'child_process', 'stream', 'net', 'ws', 'events', 'worker_threads'], // Solo se usan en Node
  loader: { '.wasm': 'empty', '.so': 'empty' },
  define: { TOTAL: String(app.length + php.length) },
  logLevel: 'warning',
});
for (const carpeta of ['css', 'js', 'fuentes', 'favicon.svg']) cpSync(join(raiz, 'public', carpeta), join(sitio, carpeta), { recursive: true });
cpSync(join(demo, 'index.html'), join(sitio, 'index.html'));
writeFileSync(join(sitio, '.nojekyll'), '');
if (existsSync(join(demo, 'node_modules/@php-wasm/web-8-4/LICENSE'))) cpSync(join(demo, 'node_modules/@php-wasm/web-8-4/LICENSE'), join(sitio, 'LICENCIA-php-wasm.txt'));

rmSync(trabajo, { recursive: true, force: true });
const mb = (bytes) => `${(bytes / 1048576).toFixed(1)} MB`;
console.log(`${basename(sitio)}: ${archivos.length} archivos, aplicación ${mb(app.length)}, PHP ${mb(php.length)}`);
