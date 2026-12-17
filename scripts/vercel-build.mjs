/*
 * Genera la salida de Vercel (Build Output API v3) para la app Laravel.
 *
 * Por qué existe: el runtime `vercel-php` declara su función con el formato
 * antiguo `archivo.función`, que el puente de Node de Vercel ya no acepta
 * (Error [ERR_MODULE_NOT_FOUND]: Cannot find module '/var/task/launcher.launcher').
 * Este script hace lo mismo que vercel-php, pero declara la función con el
 * formato actual (launcherType "Nodejs", handler = archivo JS).
 *
 * Pasos (se ejecutan tras `vite build`, ver "buildCommand" en vercel.json):
 *   1. Composer install --no-dev con el PHP del paquete @libphp (el mismo que usaba vercel-php).
 *   2. Copiar PHP, sus librerías y la app a .vercel/output/functions/index.func.
 *   3. Copiar public/ a .vercel/output/static (CSS, JS, imágenes, vídeos).
 *   4. Escribir .vercel/output/config.json con las rutas.
 *
 * Variable para pruebas locales:
 *   LOCAL_ASSEMBLY=1   no ejecuta Composer ni copia el PHP empaquetado; solo ensambla.
 */

import { spawnSync } from 'node:child_process';
import { cpSync, chmodSync, existsSync, mkdirSync, mkdtempSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { tmpdir } from 'node:os';
import path from 'node:path';

const RAIZ = process.cwd();
const SALIDA = path.join(RAIZ, '.vercel', 'output');
const FUNCION = path.join(SALIDA, 'functions', 'index.func');
const ESTATICO = path.join(SALIDA, 'static');
const LOCAL = process.env.LOCAL_ASSEMBLY === '1';
const PAQUETE_PHP = '@libphp/almalinux-9-v85';

const log = (mensaje) => console.log(`🐘 ${mensaje}`);

function carpetaNativa() {
  const require = createRequire(import.meta.url);
  const paquete = path.dirname(require.resolve(`${PAQUETE_PHP}/package.json`));
  return path.join(paquete, 'native');
}

function composerInstall(nativa) {
  const php = path.join(nativa, 'php', 'php');
  const composer = path.join(nativa, 'php', 'composer');
  chmodSync(php, 0o755);

  // Durante el build, php.ini apunta a /var/task/php/modules (no existe todavía):
  // se sobrescribe extension_dir con la carpeta real de módulos.
  const confDir = mkdtempSync(path.join(tmpdir(), 'php-build-'));
  writeFileSync(path.join(confDir, 'build.ini'), `extension_dir = "${path.join(nativa, 'php', 'modules')}"\n`);

  const entorno = {
    ...process.env,
    COMPOSER_HOME: '/tmp',
    PATH: `${path.join(nativa, 'php')}:${process.env.PATH}`,
    PHP_INI_SCAN_DIR: `:${confDir}`,
    LD_LIBRARY_PATH: `${path.join(nativa, 'lib')}:/usr/lib64:/lib64:${process.env.LD_LIBRARY_PATH ?? ''}`,
  };

  log('Composer install [INICIO]');
  const resultado = spawnSync(
    php,
    [composer, 'install', '--no-dev', '--no-interaction', '--no-scripts', '--ignore-platform-reqs', '--no-progress'],
    { cwd: RAIZ, stdio: 'inherit', env: entorno },
  );
  if (resultado.status !== 0) {
    throw new Error(`Composer install falló (código ${resultado.status ?? resultado.signal})`);
  }
  log('Composer install [FIN]');
  return { php, env: entorno, confDir };
}

// aws-sdk-php trae las definiciones de ~470 servicios (≈300 MB) y la función de
// Vercel admite 250 MB sin comprimir. Solo se usa S3 (disco de archivos), así que
// se borran los demás, igual que hace el propio SDK con `extra["aws/aws-sdk-php"]`.
// Se conservan los servicios que el SDK considera "no seguros de borrar".
const AWS_CONSERVAR = ['S3', 'Kms', 'SSO', 'SSOOIDC', 'Sts', 'Signin'];

function podarAws(php, env) {
  const sdk = path.join(RAIZ, 'vendor', 'aws', 'aws-sdk-php');
  if (!existsSync(sdk)) return;

  const codigo = `
    require 'vendor/autoload.php';
    echo json_encode(Aws\\Script\\Composer\\Composer::buildServiceMapping());
  `;
  const r = spawnSync(php, ['-r', codigo], { cwd: RAIZ, env, encoding: 'utf8' });
  if (r.status !== 0) {
    throw new Error(`No se pudo leer el mapa de servicios de AWS: ${r.stderr || r.error}`);
  }
  const mapa = JSON.parse(r.stdout); // { NombreDelCliente: 'carpeta-del-modelo' }

  let borrados = 0;
  for (const [cliente, modelo] of Object.entries(mapa)) {
    if (AWS_CONSERVAR.includes(cliente)) continue;
    rmSync(path.join(sdk, 'src', cliente), { recursive: true, force: true });
    rmSync(path.join(sdk, 'src', 'data', modelo), { recursive: true, force: true });
    borrados++;
  }
  log(`aws-sdk-php: ${borrados} servicios sin usar eliminados`);
}

// Qué NO se copia dentro de la función (ruta relativa a la raíz del proyecto).
const EXCLUIDOS_APP = [
  'node_modules',
  '.git',
  '.github',
  '.vercel',
  '.vercelignore',
  'vercel.json',
  'tests',
  'docs',
  'storage/logs',
  'storage/framework',
  'public/hot',
  'public/storage',
];

function excluidoDeApp(relativa) {
  const normal = relativa.split(path.sep).join('/');
  // Cualquier carpeta .git (p. ej. paquetes de vendor instalados desde código fuente).
  if (normal === '.git' || normal.endsWith('/.git') || normal.includes('/.git/')) return true;
  if (normal.endsWith('.sqlite') || normal.endsWith('.sqlite-journal')) return true;
  if (/^\.env(\..*)?$/.test(normal) && normal !== '.env.example') return true;
  return EXCLUIDOS_APP.some((x) => normal === x || normal.startsWith(`${x}/`));
}

function copiarApp() {
  const destino = path.join(FUNCION, 'user');
  mkdirSync(destino, { recursive: true });
  for (const entrada of readdirSync(RAIZ)) {
    if (excluidoDeApp(entrada)) continue;
    cpSync(path.join(RAIZ, entrada), path.join(destino, entrada), {
      recursive: true,
      filter: (origen) => !excluidoDeApp(path.relative(RAIZ, origen)),
    });
  }
  // Laravel necesita que existan estas carpetas aunque luego escriba en /tmp.
  for (const dir of ['storage/framework/views', 'storage/framework/cache', 'storage/framework/sessions', 'storage/logs', 'bootstrap/cache']) {
    mkdirSync(path.join(destino, dir), { recursive: true });
  }
}

function copiarPhp(nativa) {
  const php = path.join(FUNCION, 'php');
  cpSync(path.join(nativa, 'php'), php, { recursive: true });
  // No hacen falta ni CGI ni FPM ni Composer en tiempo de ejecución.
  for (const sobrante of ['php-cgi', 'php-fpm', 'php-fpm.ini', 'composer']) {
    rmSync(path.join(php, sobrante), { force: true });
  }
  chmodSync(path.join(php, 'php'), 0o755);
  cpSync(path.join(nativa, 'lib'), path.join(FUNCION, 'lib'), { recursive: true });
}

function copiarEstaticos() {
  const publico = path.join(RAIZ, 'public');
  mkdirSync(ESTATICO, { recursive: true });
  const noEstatico = new Set(['index.php', '.htaccess', 'hot', 'storage']);
  for (const entrada of readdirSync(publico)) {
    if (noEstatico.has(entrada)) continue;
    cpSync(path.join(publico, entrada), path.join(ESTATICO, entrada), { recursive: true });
  }
}

function escribirFuncion() {
  cpSync(path.join(RAIZ, 'scripts', 'vercel-launcher.cjs'), path.join(FUNCION, 'index.js'));
  // La raíz del proyecto declara "type": "module"; esta carpeta es CommonJS.
  writeFileSync(path.join(FUNCION, 'package.json'), JSON.stringify({ type: 'commonjs' }) + '\n');
  writeFileSync(
    path.join(FUNCION, '.vc-config.json'),
    JSON.stringify(
      {
        runtime: 'nodejs22.x',
        handler: 'index.js',
        launcherType: 'Nodejs',
        shouldAddHelpers: false,
        shouldAddSourcemapSupport: false,
      },
      null,
      2,
    ) + '\n',
  );
}

function escribirConfig() {
  writeFileSync(
    path.join(SALIDA, 'config.json'),
    JSON.stringify(
      {
        version: 3,
        routes: [
          // Cabeceras de los archivos estáticos (las dinámicas las pone el middleware CabecerasSeguridad).
          // HSTS ya lo añade Vercel. Los recursos de Vite van sin hash (con ?v=), de ahí la caché de un día.
          {
            src: '/(.*)',
            headers: {
              'X-Content-Type-Options': 'nosniff',
              'Referrer-Policy': 'strict-origin-when-cross-origin',
              'X-Frame-Options': 'DENY',
            },
            continue: true,
          },
          { src: '/build/(.*)', headers: { 'Cache-Control': 'public, max-age=86400' }, continue: true },
          { src: '/videos/(.*)', headers: { 'Cache-Control': 'public, max-age=2592000' }, continue: true },
          { handle: 'filesystem' },
          { src: '/(.*)', dest: '/index' },
        ],
      },
      null,
      2,
    ) + '\n',
  );
}

log(`Generando la salida de Vercel en ${SALIDA}${LOCAL ? ' (ensamblado local)' : ''}`);
rmSync(SALIDA, { recursive: true, force: true });
mkdirSync(FUNCION, { recursive: true });

if (!existsSync(path.join(RAIZ, 'public', 'build', 'manifest.json'))) {
  throw new Error('Falta public/build/manifest.json: ejecuta `vite build` antes de este script.');
}

if (LOCAL) {
  podarAws('php', process.env);
} else {
  const nativa = carpetaNativa();
  const { php, env, confDir } = composerInstall(nativa);
  podarAws(php, env);
  rmSync(confDir, { recursive: true, force: true });
  copiarPhp(nativa);
}
copiarApp();
copiarEstaticos();
escribirFuncion();
escribirConfig();
log('Salida generada: functions/index.func + static + config.json');
