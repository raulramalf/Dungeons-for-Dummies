# API v1 para la app «Gestor de batalla»

La consume la app de gestión de combates (repositorio aparte). Autenticación por **token Bearer** (Laravel Sanctum);
la sesión por cookie de la web **no** vale para la API. Todas las respuestas son JSON.

## Puesta en marcha
1. `php artisan migrate` (crea `personal_access_tokens`).
2. Define en el entorno **`CORS_ALLOWED_ORIGINS`** con el/los dominios de la app, separados por comas
   (p. ej. `https://batalla.ejemplo.com,http://localhost:5173`). Vacío = ningún origen (por defecto).
3. Las imágenes de enemigos y avatares se sirven por `/archivos/…` (con CORS) o desde el bucket (`AWS_URL`):
   en este último caso el bucket debe permitir el origen de la app para que pueda copiar las imágenes.

## Endpoints (`/api/v1`)
| Método | Ruta | Descripción |
|---|---|---|
| POST | `/login` | `{email, password, device_name?}` → `{token, expira, usuario}`. 5 intentos/min por correo+IP. El token caduca a los 30 días. |
| POST | `/logout` | Revoca solo el token usado. |
| GET | `/me` | `{id, nombre}`. |
| GET | `/bestiario` | Enemigos propios (`pg` numérico, `ca`, `iniciativa`, `cr`, `imagen_url`…) y carpetas. |
| GET | `/campanas` | Campañas que diriges, con contadores. |
| GET | `/campanas/{id}` | Personajes (PG, CA, iniciativa, avatar), enemigos asignados y sesiones. Solo el DM; si no, 404. |
| POST | `/campanas/{id}/sesiones` | Crea una sesión *completada* con la crónica: `{resumen, titulo?, duracion_minutos?, fecha_sesion?}`. |
| POST | `/campanas/{id}/sesiones/{sesion}/cronica` | Añade `{texto, modo?: anexar\|reemplazar, duracion_minutos?}` al resumen de una sesión. Por defecto **anexa** (no pisa lo que escribió el DM). |
| PUT | `/campanas/{id}/personajes/pg` | PG finales tras el combate: `{personajes: [{id, pg_actuales, pg_temporales?}]}` (máx. 30). Solo toca `pg_actuales` y `pg_temporales` de personajes **de esa campaña**; los actuales se limitan al máximo de la ficha y, sin `pg_temporales`, se conservan los de la ficha. Es **todo o nada**: si un personaje no pertenece a la campaña (o se repite) responde 422 y no guarda nada. Devuelve `{cambios: [{id, antes, despues}], sin_ficha: [ids], personajes}`. |

## Seguridad
- Solo se exponen los datos del DM autenticado; no hay correos ajenos, contraseñas ni historias de personajes.
- Las campañas ajenas responden 404 (no se revela que existen) tanto al leer como al escribir.
- El resumen de una sesión tiene un tope de 60 000 caracteres.
- Tests: `tests/Feature/ApiBatallaTest.php`.
- Límites de peticiones (respuesta `429 Too Many Requests` con cabecera `Retry-After`): login 5/min por correo + IP;
  emparejamiento y respuestas de sala 20/min; unirse a una sala 12/min; consultar el estado de una solicitud 90/min;
  el resto de rutas autenticadas 120/min. Los contadores se guardan en la base de datos (`cache.limiter`), porque en
  Vercel la caché general es `array` y se vacía en cada petición: hasta este cambio los límites no se aplicaban en producción.
