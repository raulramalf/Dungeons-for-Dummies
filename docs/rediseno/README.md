# Rediseño — paletas propuestas

Esta carpeta guarda, como **documentación y base para un futuro rediseño**, las paletas de color diseñadas en la fase de maquetas (5 direcciones). **No cambia nada de la app**: no se ha tocado ninguna vista, ni el CSS existente, ni el JS.

- [`paletas.md`](paletas.md): las 5 paletas con cada rol de color, el token actual al que corresponde y sus contrastes WCAG.
- [`../../resources/css/themes/paletas-propuestas.css`](../../resources/css/themes/paletas-propuestas.css): los mismos colores como variables CSS, con los nombres de `resources/css/base/tokens.css` (`--c-fondo`, `--c-rojo`, `--t-principal`…) para poder fusionarse después sin renombrar nada. **No está importado en `resources/css/app.css`**: queda como referencia inactiva.

## Estado

**Las cinco paletas ya se pueden elegir desde Perfil → Aspecto**, y **Burdeos imperial** es la de por defecto. La elección se guarda en una cookie del navegador (un año) y se aplica con `data-theme` en `<html>`. El CSS de `resources/css/themes/paletas-propuestas.css` está importado desde `app.css`. Solo se han aplicado los colores: las tipografías de cuerpo y los radios de cada paleta siguen sin usarse.

La combinación recomendada sigue siendo **Burdeos imperial** (oscuro) + **Pergamino y tinta** (claro).

El tema claro usa «islas oscuras» en las zonas con fondo oscuro fijo (Inicio con vídeo, hoja del personaje): se vuelve a declarar la paleta oscura localmente al final del CSS de temas.

## Contexto de diseño

- Estructura actual: barra lateral con logo gótico (UnifrakturCook) y d20, títulos en Cinzel, fondos de castillo y taberna en `public/videos`.
- Preferencia: diseño **espacioso**, con menos información por pantalla y pestañas para el contenido secundario.
- Las cifras y modificadores pasan de Cinzel a Inter, porque el «1» de Cinzel se confunde con «I».
- Fondos del hero: `castillo-fondo.webp` / `Tavern.webp` con `filter` (hue-rotate/sepia) según el tema.

## Nota de accesibilidad

En el tema **Grimorio arcano**, el botón primario tiene un contraste de 4,35:1 (texto blanco sobre `#7c5cff`), por debajo del 4,5:1 que pide AA para texto normal. Si se elige ese tema, oscurecer el violeta a ~`#6a48f0`.

## Siguientes pasos

1. Revisar pantalla a pantalla el tema claro (Pergamino) y los demás, y retocar lo que se vea mal.
2. Sustituir los colores fijos que queden en las hojas de `resources/css/pages/` por tokens.
3. Valorar guardar la elección en la cuenta del usuario (columna en `usuarios`) para que viaje entre dispositivos.
4. Aplicar las tipografías de cuerpo y las cifras en Inter si se quiere el rediseño completo.
