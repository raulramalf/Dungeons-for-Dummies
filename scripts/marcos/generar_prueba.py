"""Marcos redondos de perfil de prueba, uno por rareza (public/images/marcos/prueba).

Uso: python3 scripts/marcos/generar_prueba.py public/images/marcos/prueba

Todos dejan un hueco transparente para la foto: un círculo de radio 80 centrado en un
lienzo de 300 (la foto ocupa el 53,3 % del ancho del marco). El relieve del
metal sale de un filtro de iluminación (feSpecularLighting), las gemas se tallan por
facetas y los ultrararo van animados enteros (fuego, runas que giran, brasas, rubí).
"""
import math
import os
import sys

SALIDA = sys.argv[1]
C = 120
os.makedirs(SALIDA, exist_ok=True)


def f(x):
    return f"{x:.2f}".rstrip("0").rstrip(".")


def polar(r, ang):
    a = math.radians(ang - 90)
    return C + r * math.cos(a), C + r * math.sin(a)


def en(r, ang, rot=None):
    """transform que coloca algo en el anillo de radio r, girado con el anillo."""
    x, y = polar(r, ang)
    return f'transform="translate({f(x)} {f(y)}) rotate({f(ang if rot is None else rot)})"'


def anillo(r, ancho, trazo, extra=""):
    return f'<circle cx="{C}" cy="{C}" r="{f(r)}" fill="none" stroke="{trazo}" stroke-width="{f(ancho)}" {extra}/>'


def corona(r_in, r_out, relleno, extra=""):
    """Anillo relleno (para poder aplicarle relieve)."""
    return (f'<path fill-rule="evenodd" fill="{relleno}" {extra} d="M{C - r_out} {C}a{r_out} {r_out} 0 1 0 {2 * r_out} 0a{r_out} {r_out} 0 1 0 {-2 * r_out} 0Z'
            f'M{C - r_in} {C}a{r_in} {r_in} 0 1 0 {2 * r_in} 0a{r_in} {r_in} 0 1 0 {-2 * r_in} 0Z"/>')


def filtros(luz="#fff", acimut=225):
    """Relieve con brillo especular + sombra; y un resplandor suave."""
    return f'''
<filter id="relieve" x="-15%" y="-15%" width="130%" height="130%" color-interpolation-filters="sRGB">
  <feGaussianBlur in="SourceAlpha" stdDeviation="1.4" result="b"/>
  <feSpecularLighting in="b" surfaceScale="3.2" specularConstant="1.05" specularExponent="24" lighting-color="{luz}" result="s"><feDistantLight azimuth="{acimut}" elevation="48"/></feSpecularLighting>
  <feComposite in="s" in2="SourceAlpha" operator="in" result="s2"/>
  <feComposite in="SourceGraphic" in2="s2" operator="arithmetic" k2="1" k3=".75" result="lit"/>
  <feGaussianBlur in="SourceAlpha" stdDeviation="2.2" result="sb"/>
  <feOffset in="sb" dy="2.2" result="so"/>
  <feFlood flood-color="#000" flood-opacity=".65"/>
  <feComposite in2="so" operator="in" result="sombra"/>
  <feMerge><feMergeNode in="sombra"/><feMergeNode in="lit"/></feMerge>
</filter>
<filter id="halo" x="-40%" y="-40%" width="180%" height="180%"><feGaussianBlur stdDeviation="4"/></filter>
<filter id="halo2" x="-40%" y="-40%" width="180%" height="180%"><feGaussianBlur stdDeviation="1.6"/></filter>'''


def gema(x, y, r, claro, medio, oscuro, rot=0, id_="g", brillo=True):
    """Gema talla brillante vista desde arriba: corona, mesa y facetas."""
    n = 8
    ext = [(r * math.cos(math.radians(i * 45 + 22.5)), r * math.sin(math.radians(i * 45 + 22.5))) for i in range(n)]
    mesa = [(r * 0.5 * math.cos(math.radians(i * 45 + 22.5)), r * 0.5 * math.sin(math.radians(i * 45 + 22.5))) for i in range(n)]
    pts = lambda ps: " ".join(f"{f(a)},{f(b)}" for a, b in ps)
    facetas = []
    for i in range(n):
        j = (i + 1) % n
        tono = [claro, medio, oscuro, medio][i % 4]
        facetas.append(f'<polygon points="{pts([ext[i], ext[j], mesa[j], mesa[i]])}" fill="{tono}" opacity=".9"/>')
    g = [f'<g transform="translate({f(x)} {f(y)}) rotate({rot})">',
         f'<circle r="{f(r * 1.35)}" fill="{medio}" opacity=".45" filter="url(#halo)"/>',
         f'<polygon points="{pts(ext)}" fill="{oscuro}" stroke="#000" stroke-opacity=".6" stroke-width=".8"/>',
         *facetas,
         f'<polygon points="{pts(mesa)}" fill="url(#{id_})"/>',
         f'<path d="M{f(-r * .25)} {f(-r * .32)}L{f(r * .05)} {f(-r * .42)}L{f(-r * .05)} {f(-r * .1)}Z" fill="#fff" opacity=".85"/>']
    if brillo:
        g.append(f'<path d="M0 {f(-r * .9)}Q{f(r * .1)} {f(-r * .1)} {f(r * .9)} 0Q{f(r * .1)} {f(r * .1)} 0 {f(r * .9)}Q{f(-r * .1)} {f(r * .1)} {f(-r * .9)} 0Q{f(-r * .1)} {f(-r * .1)} 0 {f(-r * .9)}Z" fill="#fff">'
                 f'<animate attributeName="opacity" values="0;0;.95;0;0" keyTimes="0;.7;.8;.9;1" dur="{4 + (x * 7) % 3:.1f}s" repeatCount="indefinite"/></path>')
    g.append("</g>")
    return "".join(g)


def engaste(x, y, r, metal, rot=0):
    """Garras de metal alrededor de una gema."""
    out = [f'<g transform="translate({f(x)} {f(y)}) rotate({rot})" filter="url(#relieve)">',
           f'<circle r="{f(r + 3.4)}" fill="{metal}"/>']
    for k in range(4):
        a = k * 90 + 45
        out.append(f'<path transform="rotate({a})" d="M-2.2 {f(-r - 4)}Q0 {f(-r - 7)} 2.2 {f(-r - 4)}L1.2 {f(-r + 2)}H-1.2Z" fill="{metal}"/>')
    out.append("</g>")
    return "".join(out)


def hoja(r, ang, largo, ancho, incl, relleno, nervio):
    x0, y0 = polar(r, ang)
    return (f'<g transform="translate({f(x0)} {f(y0)}) rotate({f(ang + incl)})">'
            f'<path d="M0 0C{f(ancho)} {f(-largo * .25)} {f(ancho * .7)} {f(-largo * .8)} 0 {f(-largo)}C{f(-ancho * .7)} {f(-largo * .8)} {f(-ancho)} {f(-largo * .25)} 0 0Z" fill="{relleno}" stroke="#000" stroke-opacity=".45" stroke-width=".7"/>'
            f'<path d="M0 -1Q{f(ancho * .15)} {f(-largo * .5)} 0 {f(-largo * .92)}" fill="none" stroke="{nervio}" stroke-width=".8"/>'
            + "".join(f'<path d="M0 {f(-largo * t)}l{f(ancho * .55 * s)} {f(-largo * .12)}" stroke="{nervio}" stroke-width=".5"/>' for t in (.3, .5, .7) for s in (1, -1))
            + "</g>")


def voluta(x, y, rot, escala, color, ancho=1.6):
    """Espiral de filigrana."""
    return (f'<path transform="translate({f(x)} {f(y)}) rotate({f(rot)}) scale({escala})" '
            f'd="M0 0C4 -7 14 -7 15 0S8 8 5 3S9 -2 10 1M0 0C-4 -7 -14 -7 -15 0S-8 8 -5 3S-9 -2 -10 1" '
            f'fill="none" stroke="{color}" stroke-width="{ancho / escala:.2f}" stroke-linecap="round"/>')


def svg(defs, cuerpo, titulo):
    return f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="-30 -30 300 300" width="300" height="300" role="img" aria-label="{titulo}">
<title>{titulo}</title>
<defs>{defs}</defs>
{cuerpo}
</svg>
'''


# =========================================================================
# COMÚN (verde): madera tallada con hiedra y remaches de bronce
# =========================================================================
def comun():
    defs = filtros("#ffeccc") + '''
<radialGradient id="madera" cx=".5" cy=".5" r=".5"><stop offset=".78" stop-color="#3a2414"/><stop offset=".86" stop-color="#7a5230"/><stop offset=".93" stop-color="#5a3a22"/><stop offset="1" stop-color="#2a180c"/></radialGradient>
<filter id="vetas" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".9 .04" numOctaves="3" seed="7"/><feColorMatrix values="0 0 0 0 .1  0 0 0 0 .06  0 0 0 0 .03  0 0 0 .55 0"/><feComposite in2="SourceGraphic" operator="in"/></filter>
<linearGradient id="hj" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#1f6b2c"/><stop offset=".6" stop-color="#4fb06a"/><stop offset="1" stop-color="#a6e8a0"/></linearGradient>
<radialGradient id="bronce" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#ffe2b0"/><stop offset=".4" stop-color="#b8834a"/><stop offset="1" stop-color="#4a2c12"/></radialGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".7"><stop offset="0" stop-color="#eaffea"/><stop offset=".5" stop-color="#6fd38a"/><stop offset="1" stop-color="#1d6b33"/></radialGradient>'''
    p = [f'<g filter="url(#relieve)">{corona(80, 102, "url(#madera)")}</g>',
         f'<g filter="url(#vetas)">{corona(81, 101, "#000")}</g>',
         anillo(80.6, 1.4, "#1a0e06"), anillo(101.4, 1.4, "#1a0e06"),
         anillo(91, .8, "#c8955a", 'opacity=".35" stroke-dasharray="2 5"')]
    # Remaches
    for i in range(12):
        x, y = polar(98, i * 30 + 15)
        p.append(f'<circle cx="{f(x)}" cy="{f(y)}" r="2.4" fill="url(#bronce)" stroke="#2a180c" stroke-width=".6"/>')
    # Tallo de hiedra que serpentea y hojas con nervio
    pts = [polar(90 + 5 * math.sin(math.radians(i * 7)), i) for i in range(0, 361, 3)]
    tallo = "M" + "L".join(f"{f(x)} {f(y)}" for x, y in pts) + "Z"
    p.append(f'<path d="{tallo}" fill="none" stroke="#1a3d14" stroke-width="4.2" stroke-linejoin="round"/>')
    p.append(f'<path d="{tallo}" fill="none" stroke="#4f8a32" stroke-width="2.4" stroke-linejoin="round"/>')
    for i in range(22):
        a = i * (360 / 22)
        r = 90 + 5 * math.sin(math.radians(a * 7))
        p.append(hoja(r, a, 15 - (i % 3) * 2, 6, 65 if i % 2 else -65, "url(#hj)", "#164a20"))
    # Zarcillos
    for i in range(8):
        x, y = polar(92, i * 45 + 8)
        p.append(f'<path transform="translate({f(x)} {f(y)}) rotate({i * 45})" d="M0 0q4 -6 1 -9t-3 -1" fill="none" stroke="#5f9a3e" stroke-width="1.1" stroke-linecap="round"/>')
    # Gema pequeña arriba
    x, y = polar(101, 0)
    p.append(engaste(x, y, 6, "url(#bronce)"))
    p.append(gema(x, y, 6, "#c8f5cf", "#4fb06a", "#1d5a2c", id_="g", brillo=False))
    return svg(defs, "\n".join(p), "Marco común: madera tallada con hiedra")


# =========================================================================
# RARO (azul): plata azulada grabada, runas y cuatro zafiros engastados
# =========================================================================
def raro():
    defs = filtros("#eaf2ff", 235) + '''
<linearGradient id="plata" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f2f6ff"/><stop offset=".25" stop-color="#9fb8e6"/><stop offset=".5" stop-color="#4d6fae"/><stop offset=".75" stop-color="#b6c9ee"/><stop offset="1" stop-color="#2a4478"/></linearGradient>
<linearGradient id="banda" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0e2550"/><stop offset="1" stop-color="#061532"/></linearGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#ffffff"/><stop offset=".35" stop-color="#8fd0ff"/><stop offset="1" stop-color="#0c3a8f"/></radialGradient>
<radialGradient id="plataG" cx=".35" cy=".3" r=".9"><stop offset="0" stop-color="#ffffff"/><stop offset=".5" stop-color="#a9bde6"/><stop offset="1" stop-color="#2c4478"/></radialGradient>'''
    p = [f'<g filter="url(#relieve)">{corona(80, 104, "url(#plata)")}</g>',
         corona(86, 98, "url(#banda)"),
         anillo(86, 1, "#dbe6ff", 'opacity=".7"'), anillo(98, 1, "#dbe6ff", 'opacity=".7"')]
    runas = ["M-3 4L0 -4L3 4M-2 1H2", "M-3 -4V4M-3 0L3 -4M-3 0L3 4", "M0 -4V4M-3 -1L3 1", "M-3 4V-4L3 4V-4",
             "M-3 -4L3 4M3 -4L-3 4", "M0 -4L3 0L0 4L-3 0Z", "M-3 -4H3L-3 4H3", "M-2 -4V4H2M-2 0H1"]
    k = 0
    for i in range(36):
        a = i * 10
        if any(abs(((a - g + 180) % 360) - 180) < 12 for g in (0, 90, 180, 270)):
            continue
        p.append(f'<path {en(92, a)} d="{runas[k % len(runas)]}" fill="none" stroke="#7fc4ff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>')
        k += 1
    p.append(f'<g filter="url(#halo2)" opacity=".8">' + "".join(
        f'<path {en(92, i * 10)} d="M-2 0H2" stroke="#7fc4ff" stroke-width="1"/>' for i in range(36)) + "</g>")
    # Volutas de filigrana por fuera, entre gemas
    for a in (45, 135, 225, 315):
        x, y = polar(106, a)
        p.append(voluta(x, y, a, .55, "#c9dcff", 1.4))
    for a in (0, 90, 180, 270):
        x, y = polar(92, a)
        p.append(engaste(x, y, 9, "url(#plataG)", a))
        p.append(gema(x, y, 9, "#cfeaff", "#3b8be8", "#0b2a6e", a, "g"))
    return svg(defs, "\n".join(p), "Marco raro: plata grabada con runas y zafiros")


# =========================================================================
# ÉPICO (morado): espinas de obsidiana trenzadas y racimo de amatistas
# =========================================================================
def epico():
    defs = filtros("#f0dcff", 210) + '''
<linearGradient id="rama" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6e4a90"/><stop offset=".45" stop-color="#2e1640"/><stop offset="1" stop-color="#110618"/></linearGradient>
<linearGradient id="cr" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fbf2ff"/><stop offset=".35" stop-color="#c79bff"/><stop offset=".7" stop-color="#7a36d6"/><stop offset="1" stop-color="#3a0f80"/></linearGradient>
<linearGradient id="cr2" x1="1" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e2c8ff"/><stop offset="1" stop-color="#4a1aa0"/></linearGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="#d0a0ff"/><stop offset="1" stop-color="#4a128c"/></radialGradient>
<filter id="niebla" x="-10%" y="-10%" width="120%" height="120%"><feTurbulence type="fractalNoise" baseFrequency=".05" numOctaves="3" seed="3"/><feColorMatrix values="0 0 0 0 .6  0 0 0 0 .35  0 0 0 0 .95  0 0 0 .9 -.25"/><feComposite in2="SourceGraphic" operator="in"/></filter>'''
    p = [f'<g filter="url(#niebla)" opacity=".8">{corona(80, 114, "#000")}</g>',
         anillo(93, 22, "#a070e8", 'opacity=".25" filter="url(#halo)"')]
    ramas = []
    for desfase, grosor in ((0, 6.5), (120, 5.5), (240, 5)):
        pts = [polar(92 + 7 * math.sin(math.radians(i * 4 + desfase)), i) for i in range(0, 361, 2)]
        d = "M" + "L".join(f"{f(x)} {f(y)}" for x, y in pts) + "Z"
        ramas.append(f'<path d="{d}" fill="none" stroke="url(#rama)" stroke-width="{grosor}" stroke-linejoin="round"/>')
    p.append(f'<g filter="url(#relieve)">{"".join(ramas)}</g>')
    espinas = []
    for i in range(44):
        a = i * (360 / 44) + (3 if i % 2 else 0)
        fuera = i % 3 != 0
        largo = (12 + (i * 5) % 6) if fuera else 7
        rot = a + (24 if i % 2 else -24) + (0 if fuera else 180)
        espinas.append(f'<path {en(99 if fuera else 85, a, rot)} d="M-3 1Q-.6 {f(-largo * .45)} 0 {-largo}Q.6 {f(-largo * .45)} 3 1Z" fill="url(#rama)"/>')
    p.append(f'<g filter="url(#relieve)">{"".join(espinas)}</g>')
    # Racimo de amatistas arriba
    cris = [(-22, 20, 6), (-11, 30, 8), (0, 40, 10), (11, 30, 8), (22, 20, 6), (-5, 22, 5), (6, 24, 5)]
    for da, h, w in cris:
        x, y = polar(98, da)
        p.append(f'<g {en(98, da, da)} filter="url(#relieve)">'
                 f'<path d="M0 {-h}L{w} {f(-h * .62)}L{f(w * .7)} 3H{f(-w * .7)}L{-w} {f(-h * .62)}Z" fill="url(#cr)"/>'
                 f'<path d="M0 {-h}L{f(w * .25)} {f(-h * .55)}L0 3Z" fill="url(#cr2)" opacity=".7"/>'
                 f'<path d="M0 {-h}V3M{-w} {f(-h * .62)}L{f(w * .25)} {f(-h * .55)}L{w} {f(-h * .62)}" fill="none" stroke="#fff" stroke-opacity=".5" stroke-width=".7"/></g>')
    x, y = polar(96, 0)
    p.append(f'<circle cx="{f(x)}" cy="{f(y - 18)}" r="20" fill="#c79bff" opacity=".35" filter="url(#halo)"/>')
    # Gemas colgantes a los lados
    for a in (120, 240):
        x, y = polar(104, a)
        p.append(gema(x, y, 6.5, "#f0dcff", "#a070e8", "#3a0f80", a, "g"))
    p.append(anillo(80.5, 1.4, "#c79bff", 'opacity=".9"'))
    return svg(defs, "\n".join(p), "Marco épico: espinas de obsidiana con amatistas")


# =========================================================================
# LEGENDARIO (dorado): oro labrado, laurel, corona con gemas, d20 y cinta
# =========================================================================
def legendario():
    defs = filtros("#fff6d8", 225) + '''
<linearGradient id="oro" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff4c2"/><stop offset=".22" stop-color="#f1c74e"/><stop offset=".5" stop-color="#9c6a12"/><stop offset=".75" stop-color="#f6d77a"/><stop offset="1" stop-color="#6b4508"/></linearGradient>
<linearGradient id="hoja" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#7a4e08"/><stop offset=".55" stop-color="#e2b13e"/><stop offset="1" stop-color="#fff0b0"/></linearGradient>
<linearGradient id="cinta" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d9473a"/><stop offset=".5" stop-color="#9a2218"/><stop offset="1" stop-color="#5a1008"/></linearGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="#ff7a7a"/><stop offset="1" stop-color="#7a0010"/></radialGradient>
<radialGradient id="gz" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="#7fc4ff"/><stop offset="1" stop-color="#0c3a8f"/></radialGradient>
<linearGradient id="reflejo" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".75"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>
<mask id="aro"><rect width="240" height="240" fill="#000"/><circle cx="120" cy="120" r="90" fill="none" stroke="#fff" stroke-width="10"/></mask>'''
    p = [anillo(92, 26, "#e0b84a", 'opacity=".28" filter="url(#halo)"'),
         f'<g filter="url(#relieve)">{corona(80, 86, "url(#oro)")}{corona(94, 99, "url(#oro)")}</g>',
         corona(86, 94, "#3a2404")]
    # Cuentas en el canal interior
    for i in range(48):
        x, y = polar(90, i * 7.5)
        p.append(f'<circle cx="{f(x)}" cy="{f(y)}" r="2.6" fill="url(#oro)" stroke="#3a2404" stroke-width=".4"/>')
    # Reflejo que recorre el aro
    p.append(f'<g mask="url(#aro)"><rect x="-80" y="0" width="60" height="240" fill="url(#reflejo)" transform="skewX(-20)">'
             '<animate attributeName="x" values="-80;300" dur="4.5s" repeatCount="indefinite"/></rect></g>')
    # Laurel
    hojas = []
    for lado in (1, -1):
        for k in range(14):
            t = 16 + k * 10.8
            a = 180 + lado * t
            tam = 20 - k * .5
            hojas.append(hoja(103, a, tam, 6.8, lado * 55, "url(#hoja)", "#6b4508"))
            hojas.append(hoja(103, a + lado * 5, tam * .9, 6.2, lado * 125, "url(#hoja)", "#6b4508"))
    p.append(f'<g filter="url(#relieve)">{"".join(hojas)}</g>')
    # Corona con gemas y d20 en el centro
    cx, cy = polar(104, 0)
    p.append(f'<g transform="translate({f(cx)} {f(cy)})"><g filter="url(#relieve)">'
             '<path d="M-30 6L-34 -14L-20 -4L-12 -22L0 -8L12 -22L20 -4L34 -14L30 6Z" fill="url(#oro)"/>'
             '<path d="M-31 2H31V9H-31Z" fill="url(#oro)"/></g>'
             + gema(-20, -4, 3.2, "#cfeaff", "#3b8be8", "#0b2a6e", 0, "gz", False)
             + gema(20, -4, 3.2, "#cfeaff", "#3b8be8", "#0b2a6e", 0, "gz", False)
             + '<g filter="url(#relieve)" transform="translate(0 -15)"><path d="M0 -13L11.5 -6.5V6.5L0 13L-11.5 6.5V-6.5Z" fill="url(#oro)"/></g>'
             '<path transform="translate(0 -15)" d="M0 -13V-4M0 -4L11.5 -6.5M0 -4L-11.5 -6.5M0 -4L7 7M0 -4L-7 7M-7 7H7M-7 7L0 13M7 7L0 13" fill="none" stroke="#5a3a06" stroke-width=".8"/>'
             '<text y="-11" text-anchor="middle" font-family="Georgia,serif" font-weight="700" font-size="6" fill="#3a2404">20</text></g>')
    # Gemas laterales engastadas
    for a in (90, 270):
        x, y = polar(96.5, a)
        p.append(engaste(x, y, 7, "url(#oro)", a))
        p.append(gema(x, y, 7, "#ffd0d0", "#e0444c", "#6a0010", a, "g"))
    # Cinta
    bx, by = polar(106, 180)
    p.append(f'<g transform="translate({f(bx)} {f(by)})"><g filter="url(#relieve)">'
             '<path d="M-44 -4H-26V12H-44L-38 4Z" fill="url(#cinta)"/><path d="M44 -4H26V12H44L38 4Z" fill="url(#cinta)"/>'
             '<path d="M-32 -9Q0 -3 32 -9V8Q0 14 -32 8Z" fill="url(#cinta)"/></g>'
             '<path d="M-32 -9Q0 -3 32 -9" fill="none" stroke="#f1c74e" stroke-width="1"/><path d="M-32 8Q0 14 32 8" fill="none" stroke="#f1c74e" stroke-width="1"/>'
             '<text y="4.5" text-anchor="middle" font-family="Georgia,serif" font-weight="700" font-size="7.4" letter-spacing="1.4" fill="#ffe08a">LEGENDARIO</text></g>')
    # Destellos
    for a, r, t in ((40, 113, 5), (318, 111, 4), (215, 114, 3.5), (140, 115, 3)):
        x, y = polar(r, a)
        p.append(f'<path transform="translate({f(x)} {f(y)})" d="M0 -{t * 2}Q.6 -.6 {t * 2} 0Q.6 .6 0 {t * 2}Q-.6 .6 -{t * 2} 0Q-.6 -.6 0 -{t * 2}Z" fill="#fff6d0">'
                 f'<animate attributeName="opacity" values="1;.15;1" dur="{2 + a % 3}s" repeatCount="indefinite"/>'
                 f'<animateTransform attributeName="transform" type="scale" additive="sum" values="1;.6;1" dur="{2 + a % 3}s" repeatCount="indefinite"/></path>')
    return svg(defs, "\n".join(p), "Marco legendario: oro labrado con laurel y corona")


# =========================================================================
# ULTRARARO (rojo): todo animado. Fuego que ondea, runas que giran,
# escamas que laten, brasas que suben, cuernos y un rubí que palpita.
# =========================================================================
def ultrararo():
    defs = filtros("#ffd8c8", 225) + '''
<radialGradient id="fuego" cx=".5" cy=".5" r=".5"><stop offset=".66" stop-color="#ffe9a0"/><stop offset=".74" stop-color="#ff9a2a"/><stop offset=".86" stop-color="#d7261e"/><stop offset="1" stop-color="#4a0606" stop-opacity="0"/></radialGradient>
<linearGradient id="esc" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffc0a8"/><stop offset=".35" stop-color="#d0302a"/><stop offset="1" stop-color="#3a0606"/></linearGradient>
<linearGradient id="cuerno" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#2a0806"/><stop offset=".6" stop-color="#7a2a1a"/><stop offset="1" stop-color="#f0c0a0"/></linearGradient>
<linearGradient id="negro" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#4a1010"/><stop offset="1" stop-color="#0e0202"/></linearGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".35" stop-color="#ff6a6a"/><stop offset="1" stop-color="#5a0008"/></radialGradient>
<filter id="llama" x="-25%" y="-25%" width="150%" height="150%">
  <feTurbulence type="fractalNoise" baseFrequency=".03 .09" numOctaves="3" seed="4" result="r">
    <animate attributeName="seed" values="1;2;3;4;5;6;7;8" dur="1.2s" repeatCount="indefinite"/>
  </feTurbulence>
  <feDisplacementMap in="SourceGraphic" in2="r" scale="16" xChannelSelector="R" yChannelSelector="G"/>
</filter>
<mask id="hueco"><rect width="240" height="240" fill="#fff"/><circle cx="120" cy="120" r="82" fill="#000"/></mask>
<path id="pista" d="M120 120m-86 0a86 86 0 1 1 172 0a86 86 0 1 1 -172 0"/>'''
    p = []
    # Fuego exterior que ondea y respira
    lenguas = "".join(
        f'<path {en(98, a)} d="M-8 0Q-7 -14 0 -{22 + (a * 7) % 12}Q7 -14 8 0Z" fill="{"#ffb02a" if i % 2 else "#ff6a1a"}">'
        f'<animate attributeName="opacity" values=".95;.55;.95" dur="{.9 + (i % 4) * .2:.1f}s" repeatCount="indefinite"/></path>'
        for i, a in enumerate(range(0, 360, 12)))
    p.append(f'<g mask="url(#hueco)"><g filter="url(#llama)">'
             f'<circle cx="{C}" cy="{C}" r="117" fill="url(#fuego)"><animate attributeName="r" values="113;118;113" dur="1.6s" repeatCount="indefinite"/></circle>'
             f'{lenguas}</g></g>')
    # Aro negro con runas de fuego que giran
    p.append(f'<g filter="url(#relieve)">{corona(80, 96, "url(#negro)")}</g>')
    p.append('<g><animateTransform attributeName="transform" type="rotate" from="0 120 120" to="360 120 120" dur="24s" repeatCount="indefinite"/>'
             '<text font-family="Georgia,serif" font-size="9" font-weight="700" letter-spacing="3.2" fill="#ffb46a">'
             '<textPath href="#pista">ᚠᚢᚦᚨᚱᚲ · ᚷᚹᚺᚾᛁᛃ · ᛇᛈᛉᛊᛏᛒ · ᛖᛗᛚᛜᛞᛟ · ᚠᚢᚦᚨᚱᚲ · ᚷᚹᚺᚾᛁᛃ ·</textPath></text>'
             '<animate attributeName="opacity" values="1;.55;1" dur="2s" repeatCount="indefinite"/></g>')
    # Escamas por fuera que laten en ola
    esc = []
    for i in range(36):
        a = i * 10
        esc.append(f'<path {en(99, a)} d="M-6 -4Q0 -9 6 -4Q5 3 0 7Q-5 3 -6 -4Z" fill="url(#esc)">'
                   f'<animate attributeName="opacity" values="1;.55;1" dur="2.4s" begin="{-i * 2.4 / 36:.2f}s" repeatCount="indefinite"/></path>')
    p.append(f'<g filter="url(#relieve)">{"".join(esc)}</g>')
    p.append(anillo(80.6, 1.8, "#ffb46a"))
    p.append(anillo(96, 1.4, "#ffb46a", 'opacity=".8"'))
    # Brasas que suben
    for i in range(14):
        a = (i * 53) % 360
        x, y = polar(104, a)
        dur = 1.8 + (i % 5) * .35
        p.append(f'<circle cx="{f(x)}" cy="{f(y)}" r="{1.2 + (i % 3) * .5:.1f}" fill="#ffd27a">'
                 f'<animate attributeName="cy" values="{f(y)};{f(y - 26)}" dur="{dur:.2f}s" begin="{-i * .3:.1f}s" repeatCount="indefinite"/>'
                 f'<animate attributeName="opacity" values="0;1;0" dur="{dur:.2f}s" begin="{-i * .3:.1f}s" repeatCount="indefinite"/></circle>')
    # Cuernos que se mecen
    for lado in (1, -1):
        x, y = polar(97, lado * 16)
        p.append(f'<g transform="translate({f(x)} {f(y)}) scale({lado} 1)"><g filter="url(#relieve)">'
                 '<path d="M-5 2Q0 -16 16 -32Q11 -14 6 3Z" fill="url(#cuerno)">'
                 '<animateTransform attributeName="transform" type="rotate" values="0;-4;0" dur="3s" repeatCount="indefinite"/></path></g></g>')
    # Rubí que palpita
    rx, ry = polar(98, 0)
    p.append(f'<circle cx="{f(rx)}" cy="{f(ry)}" r="18" fill="#ff3a2a" filter="url(#halo)">'
             '<animate attributeName="opacity" values=".8;.25;.8" dur="1.8s" repeatCount="indefinite"/>'
             '<animate attributeName="r" values="16;21;16" dur="1.8s" repeatCount="indefinite"/></circle>')
    p.append(engaste(rx, ry, 10, "url(#negro)"))
    p.append(gema(rx, ry, 10, "#ffd0c8", "#e0242c", "#5a0008", 0, "g"))
    # Gemas pequeñas a los lados que se encienden por turnos
    for k, a in enumerate((90, 180, 270)):
        x, y = polar(88, a)
        p.append(f'<g><animate attributeName="opacity" values=".55;1;.55" dur="2.4s" begin="{k * .8}s" repeatCount="indefinite"/>'
                 + gema(x, y, 5, "#ffd0c8", "#e0242c", "#5a0008", a, "g", False) + "</g>")
    return svg(defs, "\n".join(p), "Marco ultrararo: anillo de fuego con runas, cuernos y rubí (animado)")


for nombre, fn in (("comun", comun), ("raro", raro), ("epico", epico), ("legendario", legendario), ("ultrararo", ultrararo)):
    with open(os.path.join(SALIDA, f"perfil-{nombre}.svg"), "w", encoding="utf-8") as fh:
        fh.write(fn())
print("ok")
