# Dungeons for Dummies

Compañero web para jugar a **D&D 5.5e en español**: fichas de personaje (con exportación a PDF),
campañas con calendario de sesiones, bestiario del DM y una taberna social.

Laravel 13 · PHP 8.5 · MySQL/MariaDB o PostgreSQL (Neon) · Vite · CSS propio con tokens (de Tailwind solo se usa su capa base/reset) · JS sin framework.

## Puesta en marcha

Requisitos: PHP 8.5, Composer, Node 22+ y **MySQL o MariaDB** (las migraciones usan
`ALTER TABLE … MODIFY`, por lo que SQLite no sirve).

```bash
composer install
cp .env.example .env          # ajusta DB_DATABASE / DB_USERNAME / DB_PASSWORD
php artisan key:generate
php artisan migrate
php artisan db:seed           # clases, razas y conjuros se importan de DND_API_URL (necesita red)
npm install
npm run build                 # producción · o `npm run dev` para desarrollo con HMR
php artisan serve
```

Los seeders de contenido 5.5e (subclases, trasfondos, dotes, conjuros) leen JSON locales de
`database/seeders/data/` y no necesitan red.

## Despliegue en Vercel

Vercel no es un hosting PHP: sin configuración trata el repo como un sitio estático (por eso fallaba
con `No Output Directory named "dist"`). Aquí la app corre como función serverless que genera
`scripts/vercel-build.mjs` con la **Build Output API** de Vercel, usando el PHP 8.5 del paquete
[`@libphp/almalinux-9-v85`](https://github.com/contributte/libphp).

> **Por qué no se usa el runtime `vercel-php`:** declara su función con el formato antiguo
> `archivo.función` (`launcher.launcher`) y el puente de Node de Vercel dejó de aceptarlo:
> `Error [ERR_MODULE_NOT_FOUND]: Cannot find module '/var/task/launcher.launcher'` y 500 en todas las
> páginas. `scripts/vercel-build.mjs` hace lo mismo que vercel-php, pero declara la función con
> `launcherType: "Nodejs"` y un handler normal (`scripts/vercel-launcher.cjs`).

**Qué hay en el repo**

| Fichero | Para qué |
|---|---|
| `vercel.json` | Comando de build (`vite build` + `scripts/vercel-build.mjs`) y variables no secretas (rutas en `/tmp`, logs a stderr, sesión en cookie…) |
| `scripts/vercel-build.mjs` | Instala Composer (`--no-dev`), poda `aws-sdk-php` a S3 y genera `.vercel/output`: función `index.func` (PHP + app), `static/` (`public/`) y `config.json` |
| `scripts/vercel-launcher.cjs` | Handler de la función: arranca `php -S` y le reenvía cada petición. Los fallos de PHP salen en los *Runtime Logs* como líneas `🐘STDERR` |
| `api/index.php` | Entrada de PHP: crea los directorios de `/tmp` y delega en `public/index.php` |
| `.vercelignore` | Evita subir `node_modules`, `vendor`, tests… |

**Variables que debes definir en Vercel → Settings → Environment Variables** (son secretas, no van en el repo):

| Variable | Valor |
|---|---|
| `APP_KEY` | `php artisan key:generate --show` en local |
| `APP_URL` | `https://tu-proyecto.vercel.app` |
| `DB_CONNECTION`, `DB_URL` | **Neon (PostgreSQL, gratis)**: `DB_CONNECTION=pgsql` y `DB_URL` con la cadena de conexión de Neon (incluye `sslmode=require`). También vale una base **MySQL/MariaDB accesible desde internet** con `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (si exige TLS: `MYSQL_ATTR_SSL_CA=/etc/pki/tls/certs/ca-bundle.crt`) |

Vercel **no ejecuta migraciones**: lánzalas tú contra esa base desde local
(`DB_HOST=… DB_DATABASE=… php artisan migrate --force` y los seeders que necesites).

### Pasar los datos de MySQL (Railway) a PostgreSQL (Neon)

`php artisan datos:copiar` copia todas las tablas de la base antigua a la actual. Solo **lee** del origen.

1. Copia de seguridad del origen: `mysqldump ... --result-file=copia.sql`.
2. Apunta el `.env` a Neon (`DB_CONNECTION=pgsql`, `DB_URL=...`) y añade `ORIGEN_DB_URL="mysql://usuario:clave@host:puerto/base"`.
3. `php artisan migrate --force` (crea las tablas en Neon).
4. `php artisan datos:copiar --simular`: revisa todas las filas sin escribir nada (JSON roto, fechas `0000-00-00`, columnas obligatorias vacías...).
5. `php artisan datos:copiar` (añade `--vaciar` si el destino ya tenía filas). Va en una sola transacción: o se copia todo o nada. Al final reajusta los contadores de ID y compara las filas tabla a tabla.


**Limitaciones de un entorno serverless** (importantes para esta app):

- **Las subidas de archivos no persisten.** El disco es de solo lectura salvo `/tmp`, que es efímero y no se
  comparte entre instancias. Avatares de usuario, imágenes de enemigos/campañas y de personajes
  (`Storage::disk('public')`) necesitan un disco externo (S3, Cloudflare R2, Vercel Blob…).
- Sesión en cookie cifrada y caché en memoria (no hay Redis/ficheros compartidos); la cola es síncrona.
- El tiempo máximo por petición lo fija tu plan de Vercel.

**Si ves un 500:** casi siempre falta `APP_KEY` (o la base de datos no es alcanzable). Para ver el error real sin
mirar logs, define `DIAGNOSTICO=1` en Vercel, redespliega y abre la web: `api/index.php` comprueba lo imprescindible
(`vendor/`, `public/build/manifest.json`, `APP_KEY`, `/tmp` escribible) y, si está todo, arranca Laravel con
`APP_DEBUG=true`. En *Production* hace falta además `DIAGNOSTICO_CLAVE` (16 caracteres o más, aleatoria) y abrir la
web con la cabecera `X-Diagnostico: <clave>` o con `?diagnostico=<clave>`; sin la clave se sigue viendo el error genérico.
En los *preview* basta con `DIAGNOSTICO=1`. **Quita las variables al terminar** (muestra detalles internos). El log de *Build* y el de
*Functions* de Vercel también indican qué falta.

## Estructura del frontend

```
resources/
├── css/
│   ├── app.css               punto de entrada: solo @import (Vite lo une y le pone hash)
│   ├── base/                 tokens (colores, tipografía, medidas), reset, fuentes autoalojadas
│   ├── layout/shell.css      barra lateral, barra superior y pestañas móviles, hoja "Más", toasts
│   ├── components/           botones, tarjetas, formularios, alertas, diálogos, fondo multimedia…
│   └── pages/                estilos de UNA página (se cargan solo en ella)
├── js/
│   ├── app.js                solo lo global: UI (hoja/toasts), confirmaciones, lightbox, fondo
│   ├── pages/                lógica de UNA página (Alpine, calendario, feed, editor…)
│   └── d20.js                dado 3D (three.js), carga diferida desde pages/inicio.js
└── views/
    ├── layouts/              app (con navegación) y guest (login/registro)
    ├── partials/             head común, iconos SVG, piezas del feed, dado
    └── components/           x-logo-mark, x-bg-media, x-toasts, x-input-error…
```

`vite.config.js` registra automáticamente como entrada todo `css/pages/*.css` y `js/pages/*.js`.
**Añadir una página nueva:**

1. Crea `resources/css/pages/mi-pagina.css` y/o `resources/js/pages/mi-pagina.js`.
2. En la vista: `@push('head') @vite(['resources/css/pages/mi-pagina.css', 'resources/js/pages/mi-pagina.js']) @endpush`.
3. Usa los tokens de `base/tokens.css` (`var(--c-rojo)`, `var(--r-md)`, `var(--dur)`…) en vez de colores sueltos.

### Convenciones

| Necesidad | Cómo |
|---|---|
| Mensaje tras una acción | `->with('success', '…')` desde el controlador. Se muestra solo como *toast* (no copies un bloque de alerta en la vista). Desde JS: `toast('Texto', 'exito' \| 'error')`. |
| Confirmar un borrado | `<form data-confirm="¿Eliminar X?">` o `<button data-confirm="…">`. Desde JS: `if (!(await confirmar('¿Seguro?'))) return;`. **No uses `window.confirm()`.** |
| Ampliar una imagen | `<img data-lightbox>` |
| Fondo de vídeo | `<x-bg-media nombre="castillo-fondo" />` (`public/videos/{nombre}.mp4` + `.webp`). El MP4 solo se descarga en escritorio, sin «reducir movimiento» ni ahorro de datos. |
| Avatar | `$usuario->avatar_url` / `$personaje->avatar_url` (o `App\Support\Avatar::url()`). Sin avatar genera un marcador SVG local: no hay peticiones a servicios externos. |
| Cabecera propia en una página | `@section('cabecera-oculta', '1')` mantiene el `<h1>` solo para lectores de pantalla. |
| Texto de usuario en JS | Siempre `textContent`, o escapar antes de usar `innerHTML`. |

### Móvil

Hasta 1024 px la navegación pasa a una barra superior compacta + **barra de pestañas inferior** (Inicio,
Personajes, Campañas, Taberna, Más). Respeta las zonas seguras (`env(safe-area-inset-*)`), usa objetivos
táctiles de 44 px y la app es instalable (manifiesto PWA + iconos en `public/icons/`).

## Funciones recientes

- **Campañas (DM)**: interruptor **Ver / Editar**. En *Ver* todo es de solo lectura (las sesiones se abren en un
  modal con el resumen completo); en *Editar* aparecen los controles. El modo se recuerda por campaña.
- **Calendario**: selector de fecha propio (`js/datepicker.js`, para `<input type="date" data-datepicker>`);
  las sesiones pasadas se marcan como *finalizadas* (estado derivado de la fecha, ver `Sesion::finalizada`);
  al pulsar un día el DM puede **asignarlo a una campaña** suya (`POST /calendario/asignar-dia`).
- **Bestiario**: carpetas (`carpetas_enemigos`, opcionalmente ligadas a un boss). Borrar una carpeta no borra enemigos.
- **Clases personalizadas**: `/admin/clases`, solo rol `admin` (middleware `admin`). Las clases oficiales son de solo lectura.
- **Crear personaje**: asistente por pasos con la información de cada especie/clase/trasfondo, reparto de
  características (estándar, compra de puntos o 4d6), mejora del trasfondo y ficha en vivo. PG, CA y velocidad
  iniciales se calculan en el servidor.
- El **Reto Diario** se ha retirado (código y rutas). Sus tablas `minijuego_*` siguen en la base de datos; si no
  las quieres, bórralas con una migración propia.
- Propuesta de colores: `docs/paleta-sugerida.md` (solo sugerencia, no aplicada).

## Rendimiento

- Vídeos de fondo recomprimidos (H.264 720p, sin audio): de 35 MB a ~3 MB. Para regenerarlos:
  `ffmpeg -i origen.mp4 -an -vf "scale=1280:-2,fps=24" -c:v libx264 -preset slow -crf 35 -profile:v main -movflags +faststart destino.mp4`
- Fuentes autoalojadas solo en `latin` y `latin-ext` (sin Google Fonts, sin bloqueo de renderizado).
- `three.js` (dado 3D) se descarga de forma diferida y solo en Inicio.
- La Taberna pagina de 10 en 10 con carga automática y resuelve «me gusta» y contadores en la propia
  consulta (de decenas de consultas por carga a 9, constantes).
- `public/.htaccess` activa compresión y caché larga para `/build` (los ficheros llevan hash).
- Si cambias contenido de referencia (razas, clases…) con un seeder y algo parece desfasado: `php artisan cache:clear`.

## Notas

- **Tests** (`composer test`): `phpunit.xml` apunta a MySQL (`dungeons_test`; créala antes con
  `CREATE DATABASE dungeons_test`). Cubren autenticación y restablecer contraseña (con `Usuario`), perfil,
  avatares y la Taberna (paginación, guarda anti N+1, saneado de etiquetas y escapado). Los 3 tests de
  verificación de correo se omiten a propósito: `Usuario` no implementa `MustVerifyEmail`.
  Faltan tests de autorización de campañas/fichas (ver «Seguridad pendiente» abajo).
- **Seguridad pendiente**: `CampanaController::show` y `PersonajeController::json` no comprueban que el usuario
  sea DM/miembro/dueño, y `EquipoController::store` no comprueba que el personaje sea suyo.
- Las plantillas de ficha PDF (`views/personajes/ficha_pdf_*.blade.php`) mantienen su CSS en línea a
  propósito: las renderiza DomPDF en servidor, que no ejecuta Vite.

## Fotos subidas (avatares, enemigos, personajes)

Vercel tiene el disco efímero: los archivos subidos se pierden. Para que persistan, usa un bucket
compatible con S3 (Neon Object Storage, Cloudflare R2, AWS S3...) y define estas variables en Vercel:

| Variable | Valor |
|---|---|
| `AWS_BUCKET` | nombre del bucket (con él definido, se activa el bucket) |
| `AWS_ACCESS_KEY_ID` / `AWS_SECRET_ACCESS_KEY` | credenciales del bucket |
| `AWS_DEFAULT_REGION` | la región (en Neon, la de `AWS_REGION`, p. ej. `eu-central-1`); `auto` en R2 |
| `AWS_ENDPOINT` | endpoint S3 del proveedor (en Neon, el valor de `AWS_ENDPOINT_URL_S3`; no hace falta en AWS S3) |
| `AWS_URL` | solo si el bucket es público: su URL, sin barra final. Si no se define, la app sirve los archivos en `/archivos/...` (necesario con un bucket privado, como el de Neon por defecto) |
| `AWS_USE_PATH_STYLE_ENDPOINT` | `true` si el proveedor lo pide (Neon, MinIO) |

Sin `AWS_BUCKET` se usa el disco local (`storage/app/public`, con `php artisan storage:link`).
Los archivos que ya se perdieron no se recuperan: hay que volver a subirlos.

### Pasar las fotos de un bucket a otro (p. ej. de Railway a Neon)

Pon en el `.env` las variables `AWS_*` del bucket nuevo y las del antiguo con el prefijo `ORIGEN_`
(`ORIGEN_AWS_ACCESS_KEY_ID`, `ORIGEN_AWS_SECRET_ACCESS_KEY`, `ORIGEN_AWS_BUCKET`, `ORIGEN_AWS_ENDPOINT`,
`ORIGEN_AWS_DEFAULT_REGION`). Después:

```bash
php artisan archivos:copiar-bucket --simular   # lista lo que copiaría
php artisan archivos:copiar-bucket             # copia; se salta lo que ya existe (--forzar para sobrescribir)
```

Solo lee del bucket antiguo y conserva las rutas, así que la base de datos no cambia.

### Recuperar fotos de un servidor anterior

Si conservas la carpeta `storage/app/public` del servidor antiguo (con `avatares/`, `enemigos/`, `personajes/`...),
súbela al bucket manteniendo las rutas, que son las que guarda la base de datos:

```bash
php artisan archivos:subir RUTA/A/LA/CARPETA --simular   # solo lista lo que subiría
php artisan archivos:subir RUTA/A/LA/CARPETA             # sube lo que falte
```

Necesita las variables `AWS_*` del bucket en tu `.env` local. `--forzar` sobrescribe lo que ya exista.
