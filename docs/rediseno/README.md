# Rediseño — paletas propuestas

Esta carpeta guarda, como **documentación y base para un futuro rediseño**, las paletas de color diseñadas en la fase de maquetas (5 direcciones). **No cambia nada de la app**: no se ha tocado ninguna vista, ni el CSS existente, ni el JS.

- [`paletas.md`](paletas.md): las 5 paletas con cada rol de color, el token actual al que corresponde y sus contrastes WCAG.
- [`../../resources/css/themes/paletas-propuestas.css`](../../resources/css/themes/paletas-propuestas.css): los mismos colores como variables CSS, con los nombres de `resources/css/base/tokens.css` (`--c-fondo`, `--c-rojo`, `--t-principal`…) para poder fusionarse después sin renombrar nada. **No está importado en `resources/css/app.css`**: queda como referencia inactiva.

## Estado

**La dirección elegida está pendiente.** La combinación recomendada es **Burdeos imperial** (oscuro, por defecto) + **Pergamino y tinta** (claro, opcional).

## Contexto de diseño

- Estructura actual: barra lateral con logo gótico (UnifrakturCook) y d20, títulos en Cinzel, fondos de castillo y taberna en `public/videos`.
- Preferencia: diseño **espacioso**, con menos información por pantalla y pestañas para el contenido secundario.
- Las cifras y modificadores pasan de Cinzel a Inter, porque el «1» de Cinzel se confunde con «I».
- Fondos del hero: `castillo-fondo.webp` / `Tavern.webp` con `filter` (hue-rotate/sepia) según el tema.

## Nota de accesibilidad

En el tema **Grimorio arcano**, el botón primario tiene un contraste de 4,35:1 (texto blanco sobre `#7c5cff`), por debajo del 4,5:1 que pide AA para texto normal. Si se elige ese tema, oscurecer el violeta a ~`#6a48f0`.

## Siguientes pasos

1. Elegir la dirección (o la pareja oscuro + claro).
2. Importar `resources/css/themes/paletas-propuestas.css` desde `resources/css/app.css`.
3. Activar el tema con `data-theme="arcano|taberna|pergamino|esmeralda"` en `<html>` (`burdeos` es el valor por defecto de `:root`).
4. Adaptar las pantallas una a una, comprobando contrastes y la tipografía de las cifras.
