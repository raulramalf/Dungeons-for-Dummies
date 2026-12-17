# Informe de auditoría — Dungeons for Dummies

Fecha: 2026-12-17 · Rama: `claude/gallant-lovelace-d91k9f` · Alcance: seguridad, accesibilidad
(WCAG 2.2 AA), QA y protección de datos (RGPD / LOPDGDD / LSSI). Guion: `docs/PROMPT_AUDITORIA.md`.

Cada hallazgo es un commit propio, con su test. **Verificado** = reproducido antes y comprobado
después en local; **a verificar** = depende de producción o de datos que no se pueden probar aquí.
Producción solo se consultó con GET/HEAD. No se ha desplegado nada.

## Resumen

| Bloque | Hallazgos | Estado |
|---|---|---|
| Autorización (A) | 7 | Corregidos y verificados |
| Seguridad (S) | 14 | Corregidos; S-08 y la IP tras Vercel, a verificar en preview |
| Legal / RGPD (L) | 4 | Implementados; datos del titular por completar |
| Accesibilidad (W) | 6 | Corregidos; 1 pendiente de decisión (tema cobre) |
| QA | Vitest, Playwright+axe, k6, CI | Añadidos |

Tests: 214 PHPUnit (211 OK, 3 omitidos) en MySQL y PostgreSQL; 209 en PHP 8.5 con el vendor
actualizado; 3 Vitest; 5 e2e (cobre como fallo conocido). `composer audit --locked`: 0 avisos
(antes 105 en 14 paquetes). `npm audit`: 0 (antes 9, solo de compilación).

## Autorización

| ID | Sev. | Problema | Arreglo | Estado |
|---|---|---|---|---|
| A-01 | Crítica | Cualquiera con sesión veía cualquier campaña por id | Policy: solo máster, jugadores y dueños de personajes de la campaña; resto 404 | Verificado |
| A-02 | Alta | `/personajes/{id}/json` devolvía fichas ajenas | Solo dueño o miembros de su campaña | Verificado |
| A-03 | Alta | Añadir equipo a personajes ajenos | Comprueba que el personaje es tuyo | Verificado |
| A-04 | Media | Cifras de equipo sin validar | Rangos en cantidad/peso/precio | Verificado |
| A-05 | Alta | Borrar el conjuro de otro personaje por id | Se comprueba la propiedad | Verificado |
| A-06 | Alta | Meter personajes ajenos en una campaña | Solo los tuyos | Verificado |
| A-07 | Media | Expulsar a un jugador dejaba sus personajes dentro | Se sacan sus personajes | Verificado |

La matriz de acceso (máster / jugador / dueño / ajeno / invitado) está en
`tests/Feature/AutorizacionTest.php`.

## Seguridad

| ID | Sev. | Problema | Arreglo | Estado |
|---|---|---|---|---|
| S-01 | Crítica | `rol` asignable en masa (hacerse admin) | Fuera de `$fillable`; `forceFill` donde toca | Verificado |
| S-02 | Alta | HTML de usuario en los PDF (DomPDF) | Se limpia antes de renderizar | Verificado |
| S-03 | Media | Nombre de dote sin escapar en el selector | Escapado / `textContent` | Verificado |
| S-04 | Baja | Falta `nosniff` en la silueta de `/archivos` | Cabecera añadida; tests de subidas | Verificado |
| S-05 | Alta | SSRF con IPv4 privada dentro de IPv6 | Filtro que mira la IPv4 incrustada; igual en PHP 8.3 y 8.5 | Verificado |
| S-06 | Media | Sin cabeceras de seguridad | CSP, nosniff, Referrer-Policy, X-Frame-Options | Verificado |
| S-07 | Alta | `DIAGNOSTICO=1` mostraba trazas a cualquiera | En producción exige `DIAGNOSTICO_CLAVE` (cabecera `X-Diagnostico`) | Verificado |
| S-08 | Alta | Límites de intentos inútiles en Vercel (caché `array`) | `CACHE_LIMITER=database`; límites en login, registro, recuperar, unirse, tablón y PDF | Verificado en local · a verificar en preview |
| S-09 | Media | Contraseñas de 8 y el cambio no cerraba otras sesiones | Mínimo 10, `uncompromised()` en producción, rota tokens y sesiones | Verificado |
| S-10 | Baja | Recuperar contraseña revelaba si el correo existe | Respuesta única | Verificado |
| S-11 | Media | Códigos de invitación cortos y predecibles | 8 caracteres con `random_int` | Verificado |
| S-12 | Baja | Textos sin tope y números sin rango | Límites por campo | Verificado |
| S-13 | Alta | 105 avisos en dependencias PHP | composer.lock al día; defensa httpoxy en el lanzador | Verificado |
| S-14 | Baja | 9 avisos npm (solo compilación) | `npm audit fix` | Verificado |

## Protección de datos

| ID | Qué se añade | Estado |
|---|---|---|
| L-01 | `/aviso-legal`, `/privacidad`, `/cookies`, enlazadas en el menú y en las pantallas de acceso | Hecho · faltan los datos del titular |
| L-02 | El registro pide aceptar la privacidad y tener 14 años o más; se guarda versión y fecha | Hecho · falta migrar en Neon |
| L-03 | Borrar la cuenta la suprime de verdad (filas, tokens, sesiones y fotos); comando `cuentas:purgar-borradas` | Hecho |
| L-04 | «Descargar mis datos» (JSON) y borrar cuenta desde el perfil | Hecho |

Cookies: solo técnicas (sesión, XSRF, «recordarme», tema), así que no hace falta banner.

## Accesibilidad

| ID | Criterio | Arreglo |
|---|---|---|
| W-01 | 1.3.1, 4.1.2 | Etiquetas asociadas en editar personaje |
| W-02 | 2.5.3 | El nombre de los días del calendario contiene su texto visible |
| W-03 | 1.4.3, 1.4.1 | Contraste del botón de equipo; enlaces subrayados |
| W-04 | 2.2.2 | Botón para pausar el carrusel |
| W-05 | 2.5.7 | Flechas para encuadrar la imagen del enemigo sin arrastrar |
| W-06 | 2.5.8 | Puntos del carrusel con zona de 24×24 px |

axe (WCAG 2.2 AA) en Inicio, Personajes, Campañas, Bestiario, Calendario, Tablón y Perfil:
0 infracciones en burdeos, taberna, chimenea y tesoro.

## QA

- `npm run test:js` — Vitest + jsdom (toasts seguros, diálogo de confirmar).
- `npm run test:e2e` — Playwright + axe en los 5 temas. Usa `E2E_BASE_URL`, `E2E_EMAIL`, `E2E_PASSWORD`. Solo local o preview.
- `tests/carga/navegacion.js` — k6; se niega a ejecutarse contra producción.
- `.github/workflows/ci.yml` — PHPUnit en PostgreSQL, Vitest, build, auditorías y Pint solo en el diff.

## Pendiente (decisiones y pasos tuyos)

1. **Tema cobre**: el acento `#b4623f` con texto blanco da 4,41:1 (necesita 4,5). Propuesta: `#a95a39` (≈4,9:1). No lo he cambiado porque las reglas prohíben tocar paletas.
2. **Datos legales**: rellenar `LEGAL_TITULAR`, `LEGAL_NIF`, `LEGAL_DOMICILIO`, `LEGAL_EMAIL` en Vercel; si no, las páginas muestran `[COMPLETAR]`.
3. **Neon**: ejecutar `php artisan migrate --force` (columnas de consentimiento). Opcional: `php artisan cuentas:purgar-borradas --simular` y después sin `--simular`.
4. **Vercel**: `APP_DEBUG=false`; si usas diagnóstico, define `DIAGNOSTICO_CLAVE` (16+ caracteres); región `fra1`.
5. **A verificar en preview**: que los límites de intentos (S-08) respondan 429 y que la IP que ve Laravel sea la del visitante (`TRUSTED_PROXIES=*` toma la primera de `X-Forwarded-For`, que Vercel sobrescribe).
6. **Riesgos aceptados**: el registro revela si un correo ya existe (mitigado por el límite de intentos); la CSP mantiene `'unsafe-inline'` por 23 manejadores en línea; ~150 archivos con formato antiguo de Pint (la CI solo mira el diff).
7. **Textos legales sobre Vercel** (marco DPF / cláusulas tipo): a verificar con el contrato de Vercel.
