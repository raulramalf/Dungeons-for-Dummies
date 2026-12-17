'use strict';

/*
 * Launcher de la función PHP en Vercel (Build Output API, launcherType "Nodejs").
 *
 * Sustituye al launcher de `vercel-php`, que declaraba la función con el formato
 * antiguo `archivo.función` (handler "launcher.launcher"). El puente de Node de
 * Vercel ya no acepta ese formato y fallaba con ERR_MODULE_NOT_FOUND antes de
 * arrancar PHP. Aquí el handler es un módulo normal que exporta (req, res).
 *
 * Funcionamiento: la primera petición arranca el servidor integrado de PHP
 * (`php -S`) en un puerto libre de 127.0.0.1 y cada petición se le reenvía por
 * HTTP. Es la misma estrategia que usaba vercel-php.
 *
 * Disposición dentro de la función (/var/task):
 *   php/    binario de PHP, php.ini y módulos
 *   lib/    librerías compartidas de PHP
 *   user/   la aplicación Laravel (vendor y public/build incluidos)
 *
 * Variables opcionales (solo para pruebas locales):
 *   LAMBDA_TASK_ROOT  raíz de la función (por defecto, la carpeta de este archivo)
 *   PHP_BIN           ejecutable de PHP a usar en lugar de php/php
 */

const http = require('node:http');
const net = require('node:net');
const path = require('node:path');
const { spawn } = require('node:child_process');

const ROOT = process.env.LAMBDA_TASK_ROOT || __dirname;
const PHP_DIR = path.join(ROOT, 'php');
const USER_DIR = path.join(ROOT, 'user');
const ENTRYPOINT = path.join(USER_DIR, process.env.NOW_ENTRYPOINT || 'api/index.php');
const ARRANQUE_MAX_MS = 15000;

// Cabeceras de la conexión que no deben copiarse entre saltos.
const SALTO_A_SALTO = new Set(['connection', 'keep-alive', 'transfer-encoding', 'upgrade', 'proxy-connection']);

let arranque = null; // Promise<number> con el puerto del servidor de PHP

function puertoLibre() {
  return new Promise((resolve, reject) => {
    const srv = net.createServer();
    srv.on('error', reject);
    srv.listen(0, '127.0.0.1', () => {
      const { port } = srv.address();
      srv.close(() => resolve(port));
    });
  });
}

function esperarPuerto(port, hasta) {
  return new Promise((resolve, reject) => {
    const intentar = () => {
      const cliente = net.connect(port, '127.0.0.1');
      cliente.on('connect', () => {
        cliente.destroy();
        resolve();
      });
      cliente.on('error', () => {
        cliente.destroy();
        if (Date.now() > hasta) return reject(new Error(`PHP no abrió el puerto ${port} a tiempo`));
        setTimeout(intentar, 25);
      });
    };
    intentar();
  });
}

async function arrancarPhp() {
  const port = await puertoLibre();
  const php = process.env.PHP_BIN || path.join(PHP_DIR, 'php');
  const usaPhpEmpaquetado = !process.env.PHP_BIN;

  const args = [];
  if (usaPhpEmpaquetado) args.push('-c', path.join(PHP_DIR, 'php.ini'));
  // Sin «X-Powered-By: PHP/x.y.z» ni errores en pantalla (el modo DIAGNOSTICO los activa a mano)
  args.push('-d', 'expose_php=0', '-d', 'display_errors=0', '-d', 'log_errors=1');
  args.push('-S', `127.0.0.1:${port}`, '-t', USER_DIR, ENTRYPOINT);

  const env = { ...process.env };
  if (usaPhpEmpaquetado) {
    env.LD_LIBRARY_PATH = `${path.join(ROOT, 'lib')}:${process.env.LD_LIBRARY_PATH || ''}`;
    env.PATH = `${PHP_DIR}:${process.env.PATH || ''}`;
  }

  console.log(`🐘 Arrancando PHP (${php}) en 127.0.0.1:${port}, raíz ${USER_DIR}, router ${ENTRYPOINT}`);
  const proceso = spawn(php, args, {
    cwd: usaPhpEmpaquetado ? PHP_DIR : USER_DIR,
    env,
    stdio: ['ignore', 'pipe', 'pipe'],
  });

  proceso.stdout.on('data', (d) => console.log(`🐘STDOUT: ${d}`));
  proceso.stderr.on('data', (d) => console.error(`🐘STDERR: ${d}`));
  proceso.on('error', (e) => {
    console.error(`🐘 No se pudo lanzar PHP: ${e.message}`);
    arranque = null;
  });
  proceso.on('close', (code, signal) => {
    console.error(`🐘 PHP terminó (código ${code}, señal ${signal}); se reiniciará en la próxima petición`);
    arranque = null;
  });
  process.on('exit', () => proceso.kill());

  await esperarPuerto(port, Date.now() + ARRANQUE_MAX_MS);
  return port;
}

function servidorPhp() {
  if (!arranque) {
    arranque = arrancarPhp().catch((e) => {
      arranque = null;
      throw e;
    });
  }
  return arranque;
}

function responderError(res, estado, mensaje) {
  if (res.headersSent) {
    res.destroy();
    return;
  }
  res.statusCode = estado;
  res.setHeader('content-type', 'text/plain; charset=utf-8');
  res.end(mensaje);
}

module.exports = async function handler(req, res) {
  let port;
  try {
    port = await servidorPhp();
  } catch (e) {
    console.error(`🐘 PHP no está disponible: ${e.stack || e}`);
    return responderError(res, 502, 'PHP no está disponible. Revisa los Runtime Logs (líneas que empiezan por 🐘).');
  }

  const cabeceras = {};
  for (const [nombre, valor] of Object.entries(req.headers)) {
    // httpoxy: en `php -S` la cabecera Proxy llega como HTTP_PROXY y Guzzle podría usarla de proxy saliente
    // (peticiones firmadas al bucket, avatares remotos). Nadie la necesita: se descarta.
    if (!SALTO_A_SALTO.has(nombre) && nombre !== 'proxy') cabeceras[nombre] = valor;
  }

  const proxy = http.request(
    { host: '127.0.0.1', port, method: req.method, path: req.url, headers: cabeceras },
    (respuesta) => {
      const salida = {};
      for (const [nombre, valor] of Object.entries(respuesta.headers)) {
        if (!SALTO_A_SALTO.has(nombre)) salida[nombre] = valor;
      }
      res.writeHead(respuesta.statusCode || 200, salida);
      respuesta.pipe(res);
    },
  );

  proxy.on('error', (e) => {
    console.error(`🐘 Error al hablar con PHP: ${e.message}`);
    responderError(res, 502, `Error al hablar con PHP: ${e.message}`);
  });
  req.on('aborted', () => proxy.destroy());

  req.pipe(proxy);
};
