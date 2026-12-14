# Paleta de colores — propuesta de mejora

Estado: **solo propuesta**. No se ha cambiado `resources/css/base/tokens.css`.

## Diagnóstico de la paleta actual (contrastes medidos, WCAG)

| Par | Contraste | Veredicto |
|---|---|---|
| Texto principal / fondo | 16,4:1 | Muy bien |
| Texto secundario / superficie | 7,8:1 | Bien |
| Texto tenue / superficie | 4,7:1 | Justo (AA = 4,5) |
| **Rojo claro (enlaces, acentos) / superficie** | **4,1:1** | **No llega a AA** (el comentario del token dice que sí) |
| Blanco / botón rojo | 7,2:1 | Bien |

Lo que falla no es la legibilidad, sino la **jerarquía**: todo es granate. El rojo es a la vez marca,
botón principal, enlace, estado activo y peligro (borrar), así que «Crear» y «Eliminar» pesan igual.
El oro (`--c-oro`) casi no se usa y es el color que da el aire de grimorio. Los semánticos
(éxito `#5a6b3f`, arcano `#2a3a5c`) son demasiado oscuros para usarse como texto o icono.

## Propuesta: «Carmesí y oro»

Misma identidad, con reparto de papeles:

- **Carmesí** → marca, navegación activa, cabeceras.
- **Oro** → acción principal (CTA), foco y detalles. Texto oscuro sobre oro (9,7:1).
- **Rojo de peligro** distinto del de marca (más claro y rosado) solo para borrar/errores.
- Superficies un poco menos saturadas para que el carmesí y el oro destaquen.

| Token | Actual | Propuesto | Uso | Contraste |
|---|---|---|---|---|
| `--c-fondo` | `#1a0509` | `#150609` | Fondo | — |
| `--c-fondo-alt` | `#120309` | `#0e0407` | Barra lateral, modales | — |
| `--c-superficie` | `#25090f` | `#211016` | Tarjetas | — |
| `--c-superficie-2` | `#2e0c13` | `#2b1520` | Hover / elevadas | — |
| `--c-superficie-3` | `#38111a` | `#371c28` | Controles | — |
| `--c-rojo` | `#b30303` | `#b8232a` | Marca, botón secundario | blanco 6,3:1 |
| `--c-rojo-claro` | `#d44141` | `#f0686b` | Enlaces y acentos de texto | **6,0:1** (antes 4,1) |
| `--c-oro` | `#c9a227` | `#d9b13b` | **Botón primario**, foco, detalles | oscuro sobre oro 9,7:1 |
| `--c-oro-claro` | `#e3c25a` | `#f0c24b` | Avisos, números destacados | 10,9:1 |
| `--c-verde-claro` | `#9ab090` | `#7fcf8a` | Éxito / finalizada | 9,7:1 |
| `--c-arcano-claro` | `#6b85b8` | `#8fb0f0` | Información / conjuros | 8,4:1 |
| *(nuevo)* `--c-peligro` | — | `#ff7a7a` | Borrar y errores | 7,2:1 |
| `--t-principal` | `#f2e9e4` | `#f4ece6` | Texto | 16,9:1 |
| `--t-secundario` | `#b3a59d` | `#c2b4ab` | Texto secundario | 9,0:1 |
| `--t-tenue` | `#8a7e77` | `#a39489` | Ayudas, metadatos | 6,2:1 (antes 4,7) |

### Bloque listo para pegar en `tokens.css`

```css
:root {
    --c-fondo: #150609;
    --c-fondo-alt: #0e0407;
    --c-superficie: #211016;
    --c-superficie-2: #2b1520;
    --c-superficie-3: #371c28;

    --c-rojo: #b8232a;
    --c-rojo-osc: #9d1f23;
    --c-rojo-claro: #f0686b;

    --c-oro: #d9b13b;
    --c-oro-claro: #f0c24b;

    --c-verde-claro: #7fcf8a;
    --c-arcano-claro: #8fb0f0;
    --c-peligro: #ff7a7a;

    --t-principal: #f4ece6;
    --t-secundario: #c2b4ab;
    --t-tenue: #a39489;
}
```

### Cambios de uso (más allá de los valores)

1. `.btn-primario` → fondo `--c-oro`, texto `--c-fondo`. `.btn-secundario` conserva el contorno.
2. `.btn-peligro` / `.btn-icono-peligro` → `--c-peligro` (ya no se confunde con «Crear»).
3. Estados: *planificada* en verde, *finalizada* en gris, *cancelada* en peligro.
4. Foco: anillo dorado en lugar de rojo (visible sobre fondos granate).

## Mínimo imprescindible

Si no quieres cambiar el aspecto: basta con **`--c-rojo-claro: #f0686b`** (arregla el único fallo de
accesibilidad real) y **`--t-tenue: #a39489`**. El resto es mejora de jerarquía, opcional.

> Fuente de los ratios: fórmula de luminancia relativa WCAG 2.x, calculada sobre los hex indicados.
