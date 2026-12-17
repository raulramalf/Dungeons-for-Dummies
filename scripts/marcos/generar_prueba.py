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

C = 120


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
def base_madera():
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
def base_plata():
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
def base_espinas():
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
def base_laurel():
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
def base_fuego():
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


# =========================================================================
# COMÚN: los cinco diseños base pasados a verde (duotono que respeta luces y sombras)
# =========================================================================
VERDE = '''<filter id="verde" color-interpolation-filters="sRGB">
  <feColorMatrix type="matrix" values=".33 .5 .17 0 0  .33 .5 .17 0 0  .33 .5 .17 0 0  0 0 0 1 0"/>
  <feComponentTransfer>
    <feFuncR type="table" tableValues=".02 .1 .3 .85"/>
    <feFuncG type="table" tableValues=".07 .32 .66 .98"/>
    <feFuncB type="table" tableValues=".04 .14 .36 .84"/>
  </feComponentTransfer>
</filter>'''


def a_verde(svg_texto, titulo):
    cabeza, resto = svg_texto.split("<defs>", 1)
    defs, cuerpo = resto.split("</defs>", 1)
    cuerpo = cuerpo.replace("</svg>", "")
    cabeza = cabeza.split("<title>")[0].replace(cabeza.split('aria-label="')[1].split('"')[0], titulo)
    cuerpo = cuerpo.replace(">LEGENDARIO<", ">✦ ✦ ✦<")
    return f'{cabeza}<title>{titulo}</title>\n<defs>{defs}{VERDE}</defs>\n<g filter="url(#verde)">{cuerpo}</g>\n</svg>\n'


# ---------- utilidades para formas orgánicas ----------
def cinta(espina, w0, w1, cierre=True):
    """Polígono que sigue una espina de puntos y se estrecha de w0 a w1."""
    n = len(espina)
    izq, der = [], []
    for i, (x, y) in enumerate(espina):
        xa, ya = espina[max(i - 1, 0)]
        xb, yb = espina[min(i + 1, n - 1)]
        dx, dy = xb - xa, yb - ya
        L = math.hypot(dx, dy) or 1
        nx, ny = -dy / L, dx / L
        w = (w0 + (w1 - w0) * i / (n - 1)) / 2
        izq.append((x + nx * w, y + ny * w))
        der.append((x - nx * w, y - ny * w))
    pts = izq + der[::-1]
    return "M" + "L".join(f"{f(a)} {f(b)}" for a, b in pts) + ("Z" if cierre else "")


def pluma(largo, ancho):
    return (f"M0 0C{f(ancho)} {f(-largo * .2)} {f(ancho * .8)} {f(-largo * .75)} 0 {f(-largo)}"
            f"C{f(-ancho * .8)} {f(-largo * .75)} {f(-ancho)} {f(-largo * .2)} 0 0Z")


def centelleo(x, y, t, dur, begin=0, color="#fff"):
    return (f'<path transform="translate({f(x)} {f(y)})" d="M0 -{f(t * 2)}Q.5 -.5 {f(t * 2)} 0Q.5 .5 0 {f(t * 2)}Q-.5 .5 -{f(t * 2)} 0Q-.5 -.5 0 -{f(t * 2)}Z" fill="{color}" opacity="0">'
            f'<animate attributeName="opacity" values="0;1;0" dur="{dur}s" begin="{begin}s" repeatCount="indefinite"/></path>')


# =========================================================================
# RARO (azul): Corona de Escarcha. Plata con nudo trenzado, coronada de
# esquirlas de hielo, copo de nieve con zafiro y escarcha que centellea.
# =========================================================================
def raro():
    defs = filtros("#eef6ff", 230) + '''
<linearGradient id="plata" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset=".25" stop-color="#a9c2ec"/><stop offset=".5" stop-color="#4b6daa"/><stop offset=".75" stop-color="#c3d5f4"/><stop offset="1" stop-color="#22396a"/></linearGradient>
<linearGradient id="hielo" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#1b4fa8" stop-opacity=".95"/><stop offset=".5" stop-color="#6fb8ff" stop-opacity=".85"/><stop offset="1" stop-color="#f2fbff"/></linearGradient>
<linearGradient id="hielo2" x1="1" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#0c2e6e" stop-opacity=".9"/><stop offset="1" stop-color="#bfe4ff" stop-opacity=".9"/></linearGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#ffffff"/><stop offset=".35" stop-color="#8fd0ff"/><stop offset="1" stop-color="#0a2f80"/></radialGradient>
<radialGradient id="plataG" cx=".35" cy=".3" r=".9"><stop offset="0" stop-color="#fff"/><stop offset=".5" stop-color="#a9bde6"/><stop offset="1" stop-color="#2c4478"/></radialGradient>
<radialGradient id="aura" cx=".5" cy=".5" r=".5"><stop offset=".6" stop-color="#7fc4ff" stop-opacity="0"/><stop offset=".8" stop-color="#7fc4ff" stop-opacity=".35"/><stop offset="1" stop-color="#7fc4ff" stop-opacity="0"/></radialGradient>
<filter id="escarcha" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency="1.4" numOctaves="2" seed="9"/><feColorMatrix values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  0 0 0 2.2 -1.3"/><feComposite in2="SourceGraphic" operator="in"/></filter>'''
    p = [f'<circle cx="{C}" cy="{C}" r="146" fill="url(#aura)"/>']
    # Esquirlas de hielo detrás (dos coronas desfasadas, más largas arriba)
    for capa, (r0, n, larg, fase) in enumerate(((98, 26, 30, 0), (100, 26, 22, 360 / 52))):
        es = []
        for i in range(n):
            a = i * 360 / n + fase
            arriba = math.cos(math.radians(a))  # 1 arriba, -1 abajo
            L = larg * (0.75 + 0.55 * max(arriba, 0) ** 2) * (1 + 0.18 * math.sin(i * 2.3))
            w = 5.5 + (i % 3)
            inc = math.sin(i * 1.7) * 6
            es.append(f'<g {en(r0, a, a + inc)}><path d="M{-w} 2L{f(-w * .45)} {f(-L * .8)}L0 {f(-L)}L{f(w * .4)} {f(-L * .72)}L{w} 2Z" fill="url(#{"hielo" if capa else "hielo2"})"/>'
                      f'<path d="M0 {f(-L)}L{f(-w * .15)} 2M{f(-w * .45)} {f(-L * .8)}L{f(w * .4)} {f(-L * .72)}" stroke="#fff" stroke-opacity=".55" stroke-width=".7" fill="none"/></g>')
        p.append(f'<g filter="url(#relieve)">{"".join(es)}</g>')
    # Aro de plata con nudo trenzado
    p.append(f'<g filter="url(#relieve)">{corona(80, 100, "url(#plata)")}</g>')
    p.append(corona(84, 96, "#0b1f45"))
    for fase, color in ((0, "#cfe0ff"), (180, "#8fb0e8")):
        pts = [polar(90 + 4.2 * math.sin(math.radians(i * 12 + fase)), i) for i in range(0, 361, 2)]
        d = "M" + "L".join(f"{f(x)} {f(y)}" for x, y in pts) + "Z"
        p.append(f'<path d="{d}" fill="none" stroke="#061230" stroke-width="4.4"/><path d="{d}" fill="none" stroke="{color}" stroke-width="2.4"/>')
    # Pasos «por debajo» del nudo: cortes oscuros alternos
    for i in range(60):
        if i % 2:
            continue
        a = i * 6 + 3
        p.append(f'<path {en(90, a)} d="M-1.3 -3.8V3.8" stroke="#061230" stroke-width="2.2"/>')
    p.append(f'<g filter="url(#escarcha)" opacity=".55">{corona(80, 100, "#fff")}</g>')
    p.append(anillo(80.6, 1.2, "#e6f0ff"))
    p.append(anillo(99.4, 1.2, "#e6f0ff"))
    # Cuatro zafiros menores engastados
    for a in (60, 120, 240, 300):
        x, y = polar(90, a)
        p.append(engaste(x, y, 5.5, "url(#plataG)", a) + gema(x, y, 5.5, "#cfeaff", "#3b8be8", "#0b2a6e", a, "g"))
    # Copo de nieve de plata arriba con zafiro grande
    cx, cy = polar(104, 0)
    rama = "M0 0V-24M0 -9L-6 -15M0 -9L6 -15M0 -16L-4.5 -20.5M0 -16L4.5 -20.5"
    copo = "".join(f'<path transform="rotate({k * 60})" d="{rama}" fill="none" stroke="url(#plata)" stroke-width="3" stroke-linecap="round"/>' for k in range(6))
    p.append(f'<g transform="translate({f(cx)} {f(cy)})"><circle r="26" fill="#9fd4ff" opacity=".35" filter="url(#halo)"/>'
             f'<g filter="url(#relieve)">{copo}</g>'
             '<animateTransform attributeName="transform" type="rotate" additive="sum" values="0;8;0" dur="9s" repeatCount="indefinite"/></g>')
    p.append(engaste(cx, cy, 9.5, "url(#plataG)") + gema(cx, cy, 9.5, "#e0f2ff", "#3b8be8", "#0b2a6e", 0, "g"))
    # Lágrimas de hielo colgando abajo
    for k, a in enumerate((165, 180, 195)):
        x, y = polar(100, a)
        L = 16 if a == 180 else 11
        p.append(f'<path transform="translate({f(x)} {f(y)})" d="M-3.5 0Q-3 {f(L * .6)} 0 {L}Q3 {f(L * .6)} 3.5 0Z" fill="url(#hielo)" stroke="#e6f6ff" stroke-width=".6"/>')
    # Escarcha que centellea
    for i in range(16):
        a = (i * 67) % 360
        x, y = polar(104 + (i % 4) * 9, a)
        p.append(centelleo(x, y, 1.6 + (i % 3) * .6, 2.2 + (i % 4) * .4, -i * .37, "#eaf6ff"))
    return svg(defs, "\n".join(p), "Marco raro: Corona de Escarcha")


# =========================================================================
# ÉPICO (morado): Ojo del Abismo. Tentáculos que se mecen, dos círculos
# arcanos que giran en sentidos opuestos y un ojo que parpadea.
# =========================================================================
def epico():
    defs = filtros("#f2e2ff", 215) + '''
<linearGradient id="tent" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#b07ae8"/><stop offset=".5" stop-color="#4a1d7a"/><stop offset="1" stop-color="#1a0630"/></linearGradient>
<linearGradient id="metal" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#d9c2f5"/><stop offset=".3" stop-color="#7a52b0"/><stop offset=".6" stop-color="#2a1048"/><stop offset=".85" stop-color="#9a70d0"/><stop offset="1" stop-color="#1a0630"/></linearGradient>
<radialGradient id="iris" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#fff6a0"/><stop offset=".35" stop-color="#f0a020"/><stop offset=".7" stop-color="#a02aa0"/><stop offset="1" stop-color="#2a0640"/></radialGradient>
<radialGradient id="vacio" cx=".5" cy=".5" r=".5"><stop offset=".55" stop-color="#2a0a4a" stop-opacity="0"/><stop offset=".72" stop-color="#5a1fa0" stop-opacity=".55"/><stop offset="1" stop-color="#140428" stop-opacity="0"/></radialGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="#d0a0ff"/><stop offset="1" stop-color="#4a128c"/></radialGradient>
<path id="pistaA" d="M120 120m-90 0a90 90 0 1 1 180 0a90 90 0 1 1 -180 0"/>
<path id="pistaB" d="M120 120m-121 0a121 121 0 1 0 242 0a121 121 0 1 0 -242 0"/>
<filter id="humo" x="-20%" y="-20%" width="140%" height="140%"><feTurbulence type="fractalNoise" baseFrequency=".022" numOctaves="3" seed="11"><animate attributeName="baseFrequency" values=".022;.03;.022" dur="8s" repeatCount="indefinite"/></feTurbulence><feDisplacementMap in="SourceGraphic" scale="22"/></filter>'''
    p = [f'<g filter="url(#humo)"><circle cx="{C}" cy="{C}" r="145" fill="url(#vacio)"/></g>']
    # Círculo arcano exterior (gira hacia la izquierda)
    p.append('<g opacity=".85"><animateTransform attributeName="transform" type="rotate" from="360 120 120" to="0 120 120" dur="60s" repeatCount="indefinite"/>'
             + anillo(121, .8, "#c79bff", 'opacity=".7"') + anillo(128, .6, "#c79bff", 'opacity=".5" stroke-dasharray="1 4"')
             + '<text font-family="Georgia,serif" font-size="7.5" letter-spacing="4" fill="#d8b8ff"><textPath href="#pistaB">✦ ᛟ ✧ ᛞ ✦ ᛉ ✧ ᛗ ✦ ᛇ ✧ ᚾ ✦ ᛒ ✧ ᛜ ✦ ᛟ ✧ ᛞ ✦ ᛉ ✧ ᛗ ✦ ᛇ ✧ ᚾ ✦ ᛒ ✧ ᛜ</textPath></text></g>')
    # Tentáculos que salen de detrás del aro hacia fuera y enroscan la punta
    for k in range(6):
        a0 = k * 60 + 30
        lado = 1 if k % 2 else -1
        local = []
        for i in range(22):  # tramo que sale hacia fuera, ondulando
            t = i / 21
            local.append((lado * 5 * math.sin(t * math.pi * 1.3), -30 * t))
        cx_, cy_ = lado * 11, -30
        for i in range(1, 46):  # espiral de la punta
            t = i / 45
            phi = math.pi + lado * t * math.pi * 2.6 if lado > 0 else -lado * t * math.pi * 2.6
            rad = 11 * (1 - .78 * t)
            ang = (math.pi - t * math.pi * 2.6) if lado < 0 else (math.pi + t * math.pi * 2.6)
            if lado < 0:
                local.append((cx_ - rad * math.cos(math.pi + t * math.pi * 2.6) * -1 * -1, cy_ + rad * math.sin(math.pi + t * math.pi * 2.6)))
            else:
                local.append((cx_ + rad * math.cos(ang), cy_ + rad * math.sin(ang)))
        if lado < 0:
            local = [(-x if j >= 22 else x, y) for j, (x, y) in enumerate(local)]
        d = cinta(local, 13, 1)
        ventosas = "".join(
            f'<circle cx="{f(local[i][0] + 3.2 * (1 - i / 70))}" cy="{f(local[i][1])}" r="{f(2 * (1 - i / 75))}" fill="#e6c8ff" stroke="#3a0f60" stroke-width=".5" opacity=".9"/>'
            for i in range(2, 40, 3))
        x0, y0 = polar(91, a0)
        dur = 4.5 + k * .6
        p.append(f'<g transform="translate({f(x0)} {f(y0)}) rotate({a0}) scale(1.18)">'
                 f'<animateTransform attributeName="transform" type="rotate" additive="sum" values="0;{7 * lado};0" dur="{dur:.1f}s" repeatCount="indefinite"/>'
                 f'<g filter="url(#relieve)"><path d="{d}" fill="url(#tent)"/></g>{ventosas}</g>')
    # Aro de metal arcano en relieve con círculo de runas que gira
    p.append(f'<g filter="url(#relieve)">{corona(80, 99, "url(#metal)")}</g>')
    p.append(corona(84, 95, "#12041f"))
    p.append('<g><animateTransform attributeName="transform" type="rotate" from="0 120 120" to="360 120 120" dur="30s" repeatCount="indefinite"/>'
             '<text font-family="Georgia,serif" font-size="8.4" font-weight="700" letter-spacing="2.6" fill="#d9a8ff"><textPath href="#pistaA">ᛉᛟᛞ ✧ ᚦᛁᚾ ✧ ᛇᛒᛗ ✧ ᚨᛚᛜ ✧ ᛉᛟᛞ ✧ ᚦᛁᚾ ✧ ᛇᛒᛗ ✧ ᚨᛚᛜ ✧</textPath></text>'
             '<animate attributeName="opacity" values="1;.5;1" dur="3s" repeatCount="indefinite"/></g>')
    p.append(anillo(80.6, 1.4, "#c79bff"))
    p.append(anillo(98.6, 1.2, "#c79bff", 'opacity=".8"'))
    # Ojo del abismo arriba, con párpado que parpadea
    ex, ey = polar(106, 0)
    p.append(f'<g transform="translate({f(ex)} {f(ey)})">'
             '<circle r="30" fill="#a070e8" opacity=".4" filter="url(#halo)"><animate attributeName="opacity" values=".4;.15;.4" dur="3s" repeatCount="indefinite"/></circle>'
             '<g filter="url(#relieve)"><path d="M-30 0Q-15 -21 0 -22Q15 -21 30 0Q15 21 0 22Q-15 21 -30 0Z" fill="url(#metal)"/></g>'
             '<path d="M-24 0Q-12 -15 0 -15Q12 -15 24 0Q12 15 0 15Q-12 15 -24 0Z" fill="#f3e8ff"/>'
             '<circle r="11" fill="url(#iris)"><animateTransform attributeName="transform" type="translate" values="0 0;-5 1;0 0;5 -1;0 0" dur="7s" repeatCount="indefinite"/></circle>'
             '<ellipse rx="2.4" ry="9" fill="#0a0012"><animateTransform attributeName="transform" type="translate" values="0 0;-5 1;0 0;5 -1;0 0" dur="7s" repeatCount="indefinite"/></ellipse>'
             '<path d="M-4 -7Q-1 -9 2 -7" stroke="#fff" stroke-width="1.6" fill="none" opacity=".8"/>'
             '<path d="M-24 0Q-12 -15 0 -15Q12 -15 24 0Q12 15 0 15Q-12 15 -24 0Z" fill="#3a1060" transform="scale(1 0)">'
             '<animateTransform attributeName="transform" type="scale" values="1 0;1 0;1 1;1 0;1 0" keyTimes="0;.86;.9;.94;1" dur="5s" repeatCount="indefinite"/></path></g>')
    # Gemas del vacío que se encienden por turnos
    for k, a in enumerate((90, 180, 270)):
        x, y = polar(89.5, a)
        p.append(engaste(x, y, 6.5, "url(#metal)", a)
                 + f'<g><animate attributeName="opacity" values=".6;1;.6" dur="2.7s" begin="{k * .9}s" repeatCount="indefinite"/>'
                 + gema(x, y, 6.5, "#f0dcff", "#a070e8", "#3a0f80", a, "g") + "</g>")
    # Motas arcanas
    for i in range(12):
        a = (i * 71) % 360
        x, y = polar(108 + (i % 3) * 10, a)
        p.append(centelleo(x, y, 1.6, 2.6 + (i % 3) * .5, -i * .4, "#e6c8ff"))
    return svg(defs, "\n".join(p), "Marco épico: Ojo del Abismo")


# =========================================================================
# LEGENDARIO (dorado): Dragón del Tesoro. Un dragón de oro enroscado al aro,
# alas abiertas, ojos que brillan, montón de monedas y destellos.
# =========================================================================
def legendario():
    defs = filtros("#fff4d0", 225) + '''
<linearGradient id="oro" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff4c2"/><stop offset=".22" stop-color="#f1c74e"/><stop offset=".5" stop-color="#9c6a12"/><stop offset=".75" stop-color="#f6d77a"/><stop offset="1" stop-color="#6b4508"/></linearGradient>
<linearGradient id="cuerpo" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff0b0"/><stop offset=".35" stop-color="#e0a92e"/><stop offset=".75" stop-color="#8a5a0a"/><stop offset="1" stop-color="#4a2c04"/></linearGradient>
<linearGradient id="membrana" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#5a1408"/><stop offset=".55" stop-color="#b8341a"/><stop offset="1" stop-color="#f08a3a"/></linearGradient>
<radialGradient id="ojo" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="#7fffd0"/><stop offset="1" stop-color="#0a8a5a"/></radialGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="#ff7a7a"/><stop offset="1" stop-color="#7a0010"/></radialGradient>
<radialGradient id="ge" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="#7fe0a0"/><stop offset="1" stop-color="#0a5a2a"/></radialGradient>
<radialGradient id="moneda" cx=".38" cy=".32" r=".8"><stop offset="0" stop-color="#fff6c8"/><stop offset=".45" stop-color="#e8b83e"/><stop offset="1" stop-color="#7a4e08"/></radialGradient>
<linearGradient id="reflejo" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".8"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>
<mask id="brillo"><rect x="-30" y="-30" width="300" height="300" fill="#000"/><circle cx="120" cy="120" r="90" fill="none" stroke="#fff" stroke-width="22"/></mask>'''
    p = [anillo(100, 50, "#ffcf5a", 'opacity=".22" filter="url(#halo)"')]
    # Alas detrás, arriba a cada lado
    for lado in (1, -1):
        ala = ("M0 0C8 -30 30 -58 64 -70C58 -56 60 -46 70 -40C58 -36 54 -26 60 -16C48 -16 42 -8 44 2C34 -2 24 0 18 8Z")
        nervios = "M0 0C14 -26 36 -52 64 -70M4 -2C22 -20 46 -36 70 -40M8 0C28 -10 46 -14 60 -16M12 4C24 0 34 0 44 2"
        p.append(f'<g transform="translate({f(C + lado * 46)} {f(C - 70)}) scale({lado} 1)">'
                 '<animateTransform attributeName="transform" type="rotate" additive="sum" values="0;-5;0" dur="4s" repeatCount="indefinite"/>'
                 f'<g filter="url(#relieve)"><path d="{ala}" fill="url(#membrana)"/></g>'
                 f'<path d="{nervios}" fill="none" stroke="url(#oro)" stroke-width="2.4" stroke-linecap="round"/></g>')
    # Aro de oro
    p.append(f'<g filter="url(#relieve)">{corona(80, 98, "url(#oro)")}</g>')
    p.append(corona(85, 93, "#3a2404"))
    for i in range(40):
        x, y = polar(89, i * 9)
        p.append(f'<circle cx="{f(x)}" cy="{f(y)}" r="2.3" fill="url(#oro)"/>')
    # Cuerpo del dragón enroscado (de la cabeza, arriba, da la vuelta hasta la cola)
    espina = []
    for i in range(160):
        t = i / 159
        ang = -10 - 320 * t
        r = 100 + 7 * math.sin(t * math.pi * 6)
        espina.append(polar(r, ang))
    cuerpo = cinta(espina, 17, 2.5)
    p.append(f'<g filter="url(#relieve)"><path d="{cuerpo}" fill="url(#cuerpo)"/></g>')
    # Escamas y crestas
    esc = []
    for i in range(3, 150, 3):
        x, y = espina[i]
        xa, ya = espina[i - 1]
        rot = math.degrees(math.atan2(y - ya, x - xa))
        w = 7.5 * (1 - i / 175)
        esc.append(f'<path transform="translate({f(x)} {f(y)}) rotate({f(rot)})" d="M{f(-w * .6)} {f(-w)}Q{f(w * .5)} 0 {f(-w * .6)} {f(w)}" fill="none" stroke="#5a3a06" stroke-width=".9" opacity=".75"/>')
        if i % 6 == 0:
            cx_, cy_ = C, C
            # cresta hacia fuera del aro
            ox, oy = x - cx_, y - cy_
            L = math.hypot(ox, oy)
            ux, uy = ox / L, oy / L
            h = 7 * (1 - i / 170)
            bx, by = x + ux * w * .9, y + uy * w * .9
            esc.append(f'<path d="M{f(bx - uy * 3)} {f(by + ux * 3)}L{f(bx + ux * h)} {f(by + uy * h)}L{f(bx + uy * 3)} {f(by - ux * 3)}Z" fill="#b8341a" stroke="#3a1004" stroke-width=".6"/>')
    p.append("".join(esc))
    # Cabeza del dragón arriba, mirando a la derecha
    hx, hy = polar(101, -6)
    p.append(f'<g transform="translate({f(hx)} {f(hy)}) rotate(-4)"><g filter="url(#relieve)">'
             '<path d="M-8 -9C4 -16 18 -14 30 -8L40 -4L41 1L30 3C24 8 16 12 4 12C-4 11 -10 6 -10 0Z" fill="url(#cuerpo)"/>'
             '<path d="M2 -12Q-6 -28 -20 -36Q-6 -30 8 -14Z" fill="url(#oro)"/><path d="M10 -13Q6 -26 -2 -36Q10 -28 16 -13Z" fill="url(#oro)"/>'
             '<path d="M28 3L39 2L36 9Q30 10 22 7Z" fill="#8a5a0a"/></g>'
             '<path d="M24 3L26 7L28 3M30 3L32 6L33 2.5" fill="#fff6e0"/>'
             '<circle cx="38" cy="-3" r="1.2" fill="#3a1004"/>'
             '<circle cx="16" cy="-5" r="6" fill="#7fffd0" opacity=".55" filter="url(#halo2)"><animate attributeName="opacity" values=".55;.15;.55" dur="2.2s" repeatCount="indefinite"/></circle>'
             '<ellipse cx="16" cy="-5" rx="4.2" ry="3" fill="url(#ojo)"/><ellipse cx="16.5" cy="-5" rx=".9" ry="2.6" fill="#032a1a"/>'
             '<path d="M-6 -6Q-14 -8 -20 -4M-4 4Q-12 6 -18 10" stroke="#8a5a0a" stroke-width="1.4" fill="none"/></g>')
    # Montón de monedas abajo con una gema
    monedas = []
    for i, (dx, dy, r) in enumerate(((-30, 6, 7), (-18, 10, 7.5), (-6, 13, 8), (6, 13, 8), (18, 10, 7.5), (30, 6, 7), (-24, -2, 6.5), (-11, 2, 7), (2, 4, 7.5), (14, 2, 7), (26, -2, 6.5), (-15, -7, 6), (-2, -5, 6.5), (11, -6, 6))):
        bx, by = C + dx, C + 110 + dy
        monedas.append(f'<ellipse cx="{f(bx)}" cy="{f(by)}" rx="{r}" ry="{f(r * .45)}" fill="url(#moneda)" stroke="#5a3a06" stroke-width=".7"/>'
                       f'<ellipse cx="{f(bx)}" cy="{f(by - .6)}" rx="{f(r * .55)}" ry="{f(r * .22)}" fill="none" stroke="#fff3b8" stroke-width=".6" opacity=".7"/>')
    p.append(f'<g filter="url(#relieve)">{"".join(monedas)}</g>')
    p.append(gema(C, C + 101, 7, "#ffd0d0", "#e0444c", "#6a0010", 0, "g"))
    # Gemas verdes engastadas a los lados
    for a in (90, 270):
        x, y = polar(89, a)
        p.append(engaste(x, y, 5.5, "url(#oro)", a) + gema(x, y, 5.5, "#d8ffe4", "#3ac070", "#0a4a24", a, "ge"))
    # Reflejo que recorre el oro
    p.append('<g mask="url(#brillo)"><rect x="-120" y="-30" width="70" height="300" fill="url(#reflejo)" transform="skewX(-22)">'
             '<animate attributeName="x" values="-120;340" dur="5s" repeatCount="indefinite"/></rect></g>')
    for i in range(14):
        a = (i * 49) % 360
        x, y = polar(112 + (i % 3) * 10, a)
        p.append(centelleo(x, y, 2 + (i % 3) * .8, 2.4 + (i % 4) * .4, -i * .33, "#fff6d0"))
    return svg(defs, "\n".join(p), "Marco legendario: Dragón del Tesoro")


# =========================================================================
# ULTRARARO (rojo, todo animado): Fénix Infernal. Alas de fuego que baten,
# aro de lava agrietada que bulle, dos círculos rúnicos que giran, cola de
# plumas, orbes de fuego en órbita, brasas y un rubí coronado que palpita.
# =========================================================================
def ultrararo():
    defs = filtros("#ffd8c0", 225) + '''
<linearGradient id="plumaG" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#7a0a06"/><stop offset=".35" stop-color="#e0301e"/><stop offset=".7" stop-color="#ff9a2a"/><stop offset="1" stop-color="#fff0a0"/></linearGradient>
<linearGradient id="plumaG2" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#4a0404"/><stop offset=".5" stop-color="#b81a14"/><stop offset="1" stop-color="#ff7a2a"/></linearGradient>
<radialGradient id="lava" cx=".5" cy=".5" r=".5"><stop offset=".78" stop-color="#2a0404"/><stop offset=".9" stop-color="#5a0a06"/><stop offset="1" stop-color="#1a0202"/></radialGradient>
<radialGradient id="calor" cx=".5" cy=".5" r=".5"><stop offset=".55" stop-color="#ff7a1a" stop-opacity="0"/><stop offset=".72" stop-color="#ff5a1a" stop-opacity=".55"/><stop offset="1" stop-color="#ff2a0a" stop-opacity="0"/></radialGradient>
<radialGradient id="orbe" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#fff"/><stop offset=".35" stop-color="#ffd27a"/><stop offset=".7" stop-color="#ff5a1a"/><stop offset="1" stop-color="#ff2a0a" stop-opacity="0"/></radialGradient>
<linearGradient id="negro" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#5a1410"/><stop offset=".5" stop-color="#1a0404"/><stop offset="1" stop-color="#3a0a08"/></linearGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".35" stop-color="#ff6a6a"/><stop offset="1" stop-color="#5a0008"/></radialGradient>
<filter id="grietas" x="0" y="0" width="100%" height="100%">
  <feTurbulence type="turbulence" baseFrequency=".09" numOctaves="2" seed="5" result="t"><animate attributeName="baseFrequency" values=".09;.1;.09" dur="4s" repeatCount="indefinite"/></feTurbulence>
  <feColorMatrix in="t" values="0 0 0 0 1  0 0 0 0 .55  0 0 0 0 .1  -9 0 0 0 1.6"/>
  <feComposite in2="SourceGraphic" operator="in"/>
</filter>
<filter id="llama" x="-25%" y="-25%" width="150%" height="150%">
  <feTurbulence type="fractalNoise" baseFrequency=".03 .1" numOctaves="3" seed="4" result="r"><animate attributeName="seed" values="1;2;3;4;5;6;7;8" dur="1s" repeatCount="indefinite"/></feTurbulence>
  <feDisplacementMap in="SourceGraphic" in2="r" scale="12" xChannelSelector="R" yChannelSelector="G"/>
</filter>
<path id="pistaA" d="M120 120m-88.5 0a88.5 88.5 0 1 1 177 0a88.5 88.5 0 1 1 -177 0"/>
<path id="pistaB" d="M120 120m-112 0a112 112 0 1 0 224 0a112 112 0 1 0 -224 0"/>'''
    p = [f'<circle cx="{C}" cy="{C}" r="148" fill="url(#calor)"><animate attributeName="opacity" values="1;.6;1" dur="2s" repeatCount="indefinite"/></circle>']
    # Alas de fénix: tres hileras de plumas que baten
    for lado in (1, -1):
        filas = []
        for fila, (n, L0, ancho, grad, r0) in enumerate(((9, 78, 10, "plumaG2", 0), (8, 60, 9, "plumaG", 4), (7, 38, 8, "plumaG", 8))):
            for k in range(n):
                ang = -8 + k * (98 / (n - 1))
                L = L0 * (1 - .25 * abs(k - n * .35) / n)
                filas.append(f'<path transform="rotate({f(ang)}) translate(0 {-r0})" d="{pluma(L, ancho)}" fill="url(#{grad})" stroke="#3a0404" stroke-width=".7"/>'
                             f'<path transform="rotate({f(ang)}) translate(0 {-r0})" d="M0 0V{f(-L * .92)}" stroke="#ffd27a" stroke-opacity=".55" stroke-width=".7"/>')
        p.append(f'<g transform="translate({f(C + lado * 62)} {f(C - 52)}) scale({lado} 1) rotate(18)">'
                 '<animateTransform attributeName="transform" type="rotate" additive="sum" values="0;-11;0" keyTimes="0;.45;1" dur="2.2s" repeatCount="indefinite"/>'
                 f'<g filter="url(#llama)">{"".join(filas)}</g></g>')
    # Cola de plumas abajo que se mece
    cola = []
    for k, (ang, L) in enumerate(((-26, 52), (-13, 64), (0, 74), (13, 64), (26, 52))):
        cola.append(f'<path transform="rotate({180 + ang})" d="{pluma(L, 9)}" fill="url(#plumaG)" stroke="#3a0404" stroke-width=".7"/>')
    p.append(f'<g transform="translate({C} {C + 92})"><animateTransform attributeName="transform" type="rotate" additive="sum" values="-4;4;-4" dur="3s" repeatCount="indefinite"/>'
             f'<g filter="url(#llama)">{"".join(cola)}</g></g>')
    # Círculo rúnico exterior (gira al revés)
    p.append('<g><animateTransform attributeName="transform" type="rotate" from="360 120 120" to="0 120 120" dur="40s" repeatCount="indefinite"/>'
             + anillo(112, .8, "#ffb46a", 'opacity=".6" stroke-dasharray="3 3"')
             + '<text font-family="Georgia,serif" font-size="8" letter-spacing="3.5" fill="#ffcf8a" opacity=".9"><textPath href="#pistaB">ᚠ ✶ ᚢ ✶ ᚦ ✶ ᚨ ✶ ᚱ ✶ ᚲ ✶ ᚷ ✶ ᚹ ✶ ᚺ ✶ ᚾ ✶ ᛁ ✶ ᛃ ✶ ᛇ ✶ ᛈ ✶ ᛉ ✶ ᛊ ✶ ᛏ ✶ ᛒ ✶ ᛖ ✶ ᛗ ✶</textPath></text></g>')
    # Aro de lava agrietada que bulle
    p.append(f'<g filter="url(#relieve)">{corona(80, 98, "url(#lava)")}</g>')
    p.append(f'<g filter="url(#grietas)">{corona(80.5, 97.5, "#fff")}</g>')
    p.append(corona(84, 93, "#140202", 'opacity=".85"'))
    p.append('<g><animateTransform attributeName="transform" type="rotate" from="0 120 120" to="360 120 120" dur="20s" repeatCount="indefinite"/>'
             '<text font-family="Georgia,serif" font-size="8.2" font-weight="700" letter-spacing="2.8" fill="#ffb46a"><textPath href="#pistaA">ᚠᚢᚦᚨᚱᚲ ✶ ᚷᚹᚺᚾᛁᛃ ✶ ᛇᛈᛉᛊᛏᛒ ✶ ᛖᛗᛚᛜᛞᛟ ✶ ᚠᚢᚦᚨᚱᚲ ✶ ᚷᚹᚺᚾᛁᛃ ✶</textPath></text>'
             '<animate attributeName="opacity" values="1;.5;1" dur="1.6s" repeatCount="indefinite"/></g>')
    p.append(anillo(80.6, 1.8, "#ffb46a"))
    p.append(anillo(97.4, 1.6, "#ffb46a"))
    # Orbes de fuego en órbita
    for k in range(3):
        x, y = polar(104, k * 120)
        p.append(f'<g><animateTransform attributeName="transform" type="rotate" from="{k * 120} 120 120" to="{k * 120 + 360} 120 120" dur="9s" repeatCount="indefinite"/>'
                 f'<circle cx="{C}" cy="{C - 104}" r="7" fill="url(#orbe)"><animate attributeName="r" values="6;8.5;6" dur="1s" repeatCount="indefinite"/></circle></g>')
    # Corona de fuego y rubí arriba
    rx, ry = polar(100, 0)
    p.append(f'<g transform="translate({f(rx)} {f(ry)})"><g filter="url(#llama)">'
             + "".join(f'<path transform="rotate({a})" d="{pluma(L, 6)}" fill="url(#plumaG)"/>' for a, L in ((-34, 22), (-17, 30), (0, 38), (17, 30), (34, 22)))
             + '</g><g filter="url(#relieve)"><path d="M-20 4L-16 -8L-8 -2L0 -12L8 -2L16 -8L20 4Z" fill="url(#negro)"/></g></g>')
    p.append(f'<circle cx="{f(rx)}" cy="{f(ry)}" r="18" fill="#ff3a2a" filter="url(#halo)"><animate attributeName="opacity" values=".85;.25;.85" dur="1.6s" repeatCount="indefinite"/>'
             '<animate attributeName="r" values="15;21;15" dur="1.6s" repeatCount="indefinite"/></circle>')
    p.append(engaste(rx, ry, 10, "url(#negro)") + gema(rx, ry, 10, "#ffd0c8", "#e0242c", "#5a0008", 0, "g"))
    # Gemas que se encienden por turnos
    for k, a in enumerate((60, 120, 240, 300)):
        x, y = polar(88.5, a)
        p.append(engaste(x, y, 5, "url(#negro)", a) + f'<g><animate attributeName="opacity" values=".5;1;.5" dur="2s" begin="{k * .5}s" repeatCount="indefinite"/>'
                 + gema(x, y, 5, "#ffd0c8", "#e0242c", "#5a0008", a, "g", False) + "</g>")
    # Brasas que suben
    for i in range(22):
        a = (i * 47) % 360
        x, y = polar(100 + (i % 4) * 8, a)
        dur = 1.6 + (i % 5) * .35
        p.append(f'<circle cx="{f(x)}" cy="{f(y)}" r="{1 + (i % 3) * .55:.1f}" fill="#ffd27a">'
                 f'<animate attributeName="cy" values="{f(y)};{f(y - 34)}" dur="{dur:.2f}s" begin="{-i * .27:.2f}s" repeatCount="indefinite"/>'
                 f'<animate attributeName="opacity" values="0;1;0" dur="{dur:.2f}s" begin="{-i * .27:.2f}s" repeatCount="indefinite"/></circle>')
    return svg(defs, "\n".join(p), "Marco ultrararo: Fénix Infernal (animado)")


# =========================================================================
# MARCOS RECTANGULARES (personajes). Lienzo 300 × 380 (viewBox -30 -30 300 380);
# hueco transparente de 160 × 220 en (40, 50) con esquinas de radio 10.
# =========================================================================
HX, HY, HW, HH, HR = 40, 50, 160, 220, 10


def svg_r(defs, cuerpo, titulo):
    return f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="-30 -30 300 380" width="300" height="380" role="img" aria-label="{titulo}">
<title>{titulo}</title>
<defs>{defs}<mask id="huecoR"><rect x="-30" y="-30" width="300" height="380" fill="#fff"/><path d="{rrect(HX + 1, HY + 1, HW - 2, HH - 2, HR)}" fill="#000"/></mask></defs>
{cuerpo}
</svg>
'''


def rrect(x, y, w, h, r):
    return (f"M{f(x + r)} {f(y)}H{f(x + w - r)}A{f(r)} {f(r)} 0 0 1 {f(x + w)} {f(y + r)}V{f(y + h - r)}"
            f"A{f(r)} {f(r)} 0 0 1 {f(x + w - r)} {f(y + h)}H{f(x + r)}A{f(r)} {f(r)} 0 0 1 {f(x)} {f(y + h - r)}"
            f"V{f(y + r)}A{f(r)} {f(r)} 0 0 1 {f(x + r)} {f(y)}Z")


def borde(d_in, d_out, relleno, extra=""):
    """Banda entre dos rectángulos redondeados: d = distancia hacia fuera desde el hueco."""
    def r_(d):
        return rrect(HX - d, HY - d, HW + 2 * d, HH + 2 * d, HR + d)
    return f'<path fill-rule="evenodd" fill="{relleno}" {extra} d="{r_(d_out)}{r_(d_in)}"/>'


def linea_r(d, ancho, trazo, extra=""):
    return f'<path d="{rrect(HX - d, HY - d, HW + 2 * d, HH + 2 * d, HR + d)}" fill="none" stroke="{trazo}" stroke-width="{f(ancho)}" {extra}/>'


def perimetro(d, n=400):
    """Puntos del contorno a distancia d, en sentido horario desde el centro de arriba,
    con el ángulo de la tangente (rotate(ang) deja el «arriba» local mirando hacia fuera)."""
    x, y, w, h, r = HX - d, HY - d, HW + 2 * d, HH + 2 * d, HR + d
    tramos = []
    def recta(x0, y0, x1, y1):
        tramos.append(("l", x0, y0, x1, y1))
    def arco(cx, cy, a0, a1):
        tramos.append(("a", cx, cy, a0, a1))
    recta(x + w / 2, y, x + w - r, y); arco(x + w - r, y + r, -90, 0)
    recta(x + w, y + r, x + w, y + h - r); arco(x + w - r, y + h - r, 0, 90)
    recta(x + w - r, y + h, x + r, y + h); arco(x + r, y + h - r, 90, 180)
    recta(x, y + h - r, x, y + r); arco(x + r, y + r, 180, 270)
    recta(x + r, y, x + w / 2, y)
    largos = [math.hypot(t[3] - t[1], t[4] - t[2]) if t[0] == "l" else math.radians(abs(t[4] - t[3])) * r for t in tramos]
    total = sum(largos)
    pts = []
    for i in range(n):
        s = total * i / n
        for t, L in zip(tramos, largos):
            if s <= L or t is tramos[-1]:
                u = s / L if L else 0
                if t[0] == "l":
                    px, py = t[1] + (t[3] - t[1]) * u, t[2] + (t[4] - t[2]) * u
                    ang = math.degrees(math.atan2(t[4] - t[2], t[3] - t[1]))
                else:
                    a = math.radians(t[3] + (t[4] - t[3]) * u)
                    px, py = t[1] + r * math.cos(a), t[2] + r * math.sin(a)
                    ang = math.degrees(a) + 90
                pts.append((px, py, ang))
                break
            s -= L
    return pts


def desplazar(p, dist):
    """Mueve un punto del perímetro hacia fuera (dist > 0) según su normal."""
    x, y, ang = p
    a = math.radians(ang)
    return x + math.sin(a) * dist, y - math.cos(a) * dist


def colocar(p, extra_rot=0):
    x, y, ang = p
    return f'transform="translate({f(x)} {f(y)}) rotate({f(ang + extra_rot)})"'


ESQ = {"si": (HX, HY), "sd": (HX + HW, HY), "ii": (HX, HY + HH), "id": (HX + HW, HY + HH)}
ESQ_ANG = {"si": -45, "sd": 45, "id": 135, "ii": 225}  # hacia fuera en diagonal


def esquina(clave, d):
    x, y = ESQ[clave]
    a = math.radians(ESQ_ANG[clave])
    return x + math.sin(a) * d, y - math.cos(a) * d


def tentaculo_local(lado):
    local = []
    for i in range(22):
        t = i / 21
        local.append((lado * 5 * math.sin(t * math.pi * 1.3), -30 * t))
    cx_, cy_ = 11, -30
    for i in range(1, 46):
        t = i / 45
        ang = math.pi + t * math.pi * 2.6
        rad = 11 * (1 - .78 * t)
        local.append((cx_ + rad * math.cos(ang), cy_ + rad * math.sin(ang)))
    if lado < 0:
        local = [(-x if j >= 22 else x, y) for j, (x, y) in enumerate(local)]
    return local


# ---------- Común rectangular: madera tallada con hiedra ----------
def r_madera():
    defs = filtros("#ffeccc") + '''
<linearGradient id="madera" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#8a5e36"/><stop offset=".5" stop-color="#5a3a22"/><stop offset="1" stop-color="#2e1a0c"/></linearGradient>
<filter id="vetas" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".04 .9" numOctaves="3" seed="7"/><feColorMatrix values="0 0 0 0 .1  0 0 0 0 .06  0 0 0 0 .03  0 0 0 .6 0"/><feComposite in2="SourceGraphic" operator="in"/></filter>
<linearGradient id="hj" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#1f6b2c"/><stop offset=".6" stop-color="#4fb06a"/><stop offset="1" stop-color="#a6e8a0"/></linearGradient>
<radialGradient id="bronce" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#ffe2b0"/><stop offset=".4" stop-color="#b8834a"/><stop offset="1" stop-color="#4a2c12"/></radialGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".7"><stop offset="0" stop-color="#eaffea"/><stop offset=".5" stop-color="#6fd38a"/><stop offset="1" stop-color="#1d6b33"/></radialGradient>'''
    p = [f'<g filter="url(#relieve)">{borde(0, 20, "url(#madera)")}</g>', f'<g filter="url(#vetas)">{borde(1, 19, "#000")}</g>',
         linea_r(.6, 1.4, "#1a0e06"), linea_r(19.4, 1.4, "#1a0e06"), linea_r(10, .8, "#c8955a", 'opacity=".35" stroke-dasharray="2 5"')]
    # Escuadras de bronce en las esquinas
    for k in ESQ:
        x, y = ESQ[k]
        sx = -1 if k in ("si", "ii") else 1
        sy = -1 if k in ("si", "sd") else 1
        p.append(f'<g transform="translate({x} {y}) scale({sx} {sy})" filter="url(#relieve)"><path d="M4 -2H22V4H10V16H4Z" fill="url(#bronce)"/><circle cx="16" cy="1" r="1.6" fill="#2a180c"/><circle cx="7" cy="11" r="1.6" fill="#2a180c"/></g>')
    per = perimetro(10, 360)
    tallo = []
    for i, pt in enumerate(per):
        tallo.append(desplazar(pt, 5 * math.sin(i / len(per) * math.pi * 2 * 14)))
    d = "M" + "L".join(f"{f(x)} {f(y)}" for x, y in tallo) + "Z"
    p.append(f'<path d="{d}" fill="none" stroke="#1a3d14" stroke-width="4.2"/><path d="{d}" fill="none" stroke="#4f8a32" stroke-width="2.4"/>')
    for i in range(0, 360, 12):
        x, y = tallo[i]
        ang = per[i][2]
        p.append(f'<g transform="translate({f(x)} {f(y)}) rotate({f(ang + (65 if (i // 12) % 2 else -65))})">'
                 f'<path d="M0 0C6 -4 4 -12 0 -15C-4 -12 -6 -4 0 0Z" fill="url(#hj)" stroke="#000" stroke-opacity=".45" stroke-width=".7"/><path d="M0 -1V-13" stroke="#164a20" stroke-width=".8"/></g>')
    x, y = HX + HW / 2, HY - 20
    p.append(engaste(x, y, 7, "url(#bronce)") + gema(x, y, 7, "#c8f5cf", "#4fb06a", "#1d5a2c", id_="g", brillo=False))
    return svg_r(defs, "\n".join(p), "Marco común de personaje: madera y hiedra")


# ---------- Raro rectangular: Corona de Escarcha ----------
def r_escarcha():
    defs = filtros("#eef6ff", 230) + '''
<linearGradient id="plata" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset=".25" stop-color="#a9c2ec"/><stop offset=".5" stop-color="#4b6daa"/><stop offset=".75" stop-color="#c3d5f4"/><stop offset="1" stop-color="#22396a"/></linearGradient>
<linearGradient id="hielo" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#1b4fa8" stop-opacity=".95"/><stop offset=".5" stop-color="#6fb8ff" stop-opacity=".85"/><stop offset="1" stop-color="#f2fbff"/></linearGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#ffffff"/><stop offset=".35" stop-color="#8fd0ff"/><stop offset="1" stop-color="#0a2f80"/></radialGradient>
<radialGradient id="plataG" cx=".35" cy=".3" r=".9"><stop offset="0" stop-color="#fff"/><stop offset=".5" stop-color="#a9bde6"/><stop offset="1" stop-color="#2c4478"/></radialGradient>
<filter id="escarcha" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency="1.4" numOctaves="2" seed="9"/><feColorMatrix values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  0 0 0 2.2 -1.3"/><feComposite in2="SourceGraphic" operator="in"/></filter>'''
    p = [f'<path d="{rrect(HX - 34, HY - 34, HW + 68, HH + 68, 40)}" fill="#7fc4ff" opacity=".22" filter="url(#halo)" mask="url(#huecoR)"/>']
    # Esquirlas: corona arriba y racimos en las esquinas
    es = []
    per = perimetro(18, 300)
    for i, pt in enumerate(per):
        x, y, ang = pt
        en_arriba = y < HY - 10
        en_esquina = min(math.hypot(x - ex, y - ey) for ex, ey in ESQ.values()) < 34
        if not (en_arriba or en_esquina) or i % 6:
            continue
        L = (30 if en_arriba else 22) * (1 + .3 * math.sin(i * 1.9)) * (1.3 if abs(x - (HX + HW / 2)) < 30 and en_arriba else 1)
        w = 5 + (i % 3)
        es.append(f'<g {colocar(pt, math.sin(i) * 8)}><path d="M{-w} 2L{f(-w * .45)} {f(-L * .8)}L0 {f(-L)}L{f(w * .4)} {f(-L * .72)}L{w} 2Z" fill="url(#hielo)"/>'
                  f'<path d="M0 {f(-L)}L{f(-w * .15)} 2" stroke="#fff" stroke-opacity=".55" stroke-width=".7"/></g>')
    p.append(f'<g filter="url(#relieve)">{"".join(es)}</g>')
    p.append(f'<g filter="url(#relieve)">{borde(0, 20, "url(#plata)")}</g>')
    p.append(borde(4, 16, "#0b1f45"))
    per = perimetro(10, 420)
    for fase, color in ((0, "#cfe0ff"), (math.pi, "#8fb0e8")):
        pts = [desplazar(pt, 4 * math.sin(i / 420 * math.pi * 2 * 30 + fase)) for i, pt in enumerate(per)]
        d = "M" + "L".join(f"{f(x)} {f(y)}" for x, y in pts) + "Z"
        p.append(f'<path d="{d}" fill="none" stroke="#061230" stroke-width="4.4"/><path d="{d}" fill="none" stroke="{color}" stroke-width="2.4"/>')
    p.append(f'<g filter="url(#escarcha)" opacity=".5">{borde(0, 20, "#fff")}</g>')
    p.append(linea_r(.6, 1.2, "#e6f0ff") + linea_r(19.4, 1.2, "#e6f0ff"))
    for k in ESQ:
        x, y = esquina(k, 14)
        p.append(engaste(x, y, 6, "url(#plataG)") + gema(x, y, 6, "#cfeaff", "#3b8be8", "#0b2a6e", 0, "g"))
    cx, cy = HX + HW / 2, HY - 22
    rama = "M0 0V-24M0 -9L-6 -15M0 -9L6 -15M0 -16L-4.5 -20.5M0 -16L4.5 -20.5"
    copo = "".join(f'<path transform="rotate({k * 60})" d="{rama}" fill="none" stroke="url(#plata)" stroke-width="3" stroke-linecap="round"/>' for k in range(6))
    p.append(f'<g transform="translate({f(cx)} {f(cy)})"><circle r="26" fill="#9fd4ff" opacity=".35" filter="url(#halo)"/><g filter="url(#relieve)">{copo}</g>'
             '<animateTransform attributeName="transform" type="rotate" additive="sum" values="0;8;0" dur="9s" repeatCount="indefinite"/></g>')
    p.append(engaste(cx, cy, 10, "url(#plataG)") + gema(cx, cy, 10, "#e0f2ff", "#3b8be8", "#0b2a6e", 0, "g"))
    for k, dx in enumerate((-40, -20, 0, 20, 40)):
        L = 18 if dx == 0 else 12 - abs(dx) / 10
        p.append(f'<path transform="translate({HX + HW / 2 + dx} {HY + HH + 20})" d="M-3.5 0Q-3 {f(L * .6)} 0 {f(L)}Q3 {f(L * .6)} 3.5 0Z" fill="url(#hielo)" stroke="#e6f6ff" stroke-width=".6"/>')
    for i in range(18):
        pt = perimetro(28 + (i % 3) * 8, 18)[i]
        p.append(centelleo(pt[0], pt[1], 1.6 + (i % 3) * .6, 2.2 + (i % 4) * .4, -i * .37, "#eaf6ff"))
    return svg_r(defs, "\n".join(p), "Marco raro de personaje: Corona de Escarcha")


# ---------- Épico rectangular: Ojo del Abismo ----------
def r_abismo():
    defs = filtros("#f2e2ff", 215) + f'''
<linearGradient id="tent" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#b07ae8"/><stop offset=".5" stop-color="#4a1d7a"/><stop offset="1" stop-color="#1a0630"/></linearGradient>
<linearGradient id="metal" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#d9c2f5"/><stop offset=".3" stop-color="#7a52b0"/><stop offset=".6" stop-color="#2a1048"/><stop offset=".85" stop-color="#9a70d0"/><stop offset="1" stop-color="#1a0630"/></linearGradient>
<radialGradient id="iris" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#fff6a0"/><stop offset=".35" stop-color="#f0a020"/><stop offset=".7" stop-color="#a02aa0"/><stop offset="1" stop-color="#2a0640"/></radialGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="#d0a0ff"/><stop offset="1" stop-color="#4a128c"/></radialGradient>
<path id="pistaR" d="{rrect(HX - 10, HY - 10, HW + 20, HH + 20, HR + 10)}"/>
<filter id="humo" x="-20%" y="-20%" width="140%" height="140%"><feTurbulence type="fractalNoise" baseFrequency=".022" numOctaves="3" seed="11"><animate attributeName="baseFrequency" values=".022;.03;.022" dur="8s" repeatCount="indefinite"/></feTurbulence><feDisplacementMap in="SourceGraphic" scale="22"/></filter>'''
    p = [f'<g mask="url(#huecoR)"><g filter="url(#humo)"><path d="{rrect(HX - 40, HY - 40, HW + 80, HH + 80, 50)}" fill="#5a1fa0" opacity=".45" filter="url(#halo)"/></g></g>']
    # Tentáculos desde las esquinas y los lados
    salidas = [(esquina(k, 12), ESQ_ANG[k], 1 if k in ("sd", "ii") else -1) for k in ESQ]
    salidas += [((HX - 12, HY + HH * .62), 270, 1), ((HX + HW + 12, HY + HH * .38), 90, -1)]
    for k, ((x0, y0), a0, lado) in enumerate(salidas):
        local = tentaculo_local(lado)
        d = cinta(local, 13, 1)
        ventosas = "".join(f'<circle cx="{f(local[i][0] + 3.2 * (1 - i / 70))}" cy="{f(local[i][1])}" r="{f(2 * (1 - i / 75))}" fill="#e6c8ff" stroke="#3a0f60" stroke-width=".5"/>' for i in range(2, 40, 3))
        p.append(f'<g transform="translate({f(x0)} {f(y0)}) rotate({a0}) scale(1.2)">'
                 f'<animateTransform attributeName="transform" type="rotate" additive="sum" values="0;{7 * lado};0" dur="{4.5 + k * .6:.1f}s" repeatCount="indefinite"/>'
                 f'<g filter="url(#relieve)"><path d="{d}" fill="url(#tent)"/></g>{ventosas}</g>')
    p.append(f'<g filter="url(#relieve)">{borde(0, 20, "url(#metal)")}</g>')
    p.append(borde(4, 16, "#12041f"))
    p.append('<text font-family="Georgia,serif" font-size="8.4" font-weight="700" letter-spacing="2.6" fill="#d9a8ff" dy="3">'
             '<textPath href="#pistaR">ᛉᛟᛞ ✧ ᚦᛁᚾ ✧ ᛇᛒᛗ ✧ ᚨᛚᛜ ✧ ᛉᛟᛞ ✧ ᚦᛁᚾ ✧ ᛇᛒᛗ ✧ ᚨᛚᛜ ✧ ᛉᛟᛞ ✧ ᚦᛁᚾ ✧ ᛇᛒᛗ ✧ ᚨᛚᛜ ✧ ᛉᛟᛞ ✧ ᚦᛁᚾ ✧ ᛇᛒᛗ ✧ ᚨᛚᛜ ✧ ᛉᛟᛞ ✧ ᚦᛁᚾ ✧'
             '<animate attributeName="startOffset" from="0" to="-200" dur="16s" repeatCount="indefinite"/></textPath>'
             '<animate attributeName="opacity" values="1;.5;1" dur="3s" repeatCount="indefinite"/></text>')
    p.append(linea_r(.6, 1.4, "#c79bff") + linea_r(19.4, 1.2, "#c79bff", 'opacity=".8"'))
    ex, ey = HX + HW / 2, HY - 24
    p.append(f'<g transform="translate({f(ex)} {f(ey)})">'
             '<circle r="30" fill="#a070e8" opacity=".4" filter="url(#halo)"><animate attributeName="opacity" values=".4;.15;.4" dur="3s" repeatCount="indefinite"/></circle>'
             '<g filter="url(#relieve)"><path d="M-30 0Q-15 -21 0 -22Q15 -21 30 0Q15 21 0 22Q-15 21 -30 0Z" fill="url(#metal)"/></g>'
             '<path d="M-24 0Q-12 -15 0 -15Q12 -15 24 0Q12 15 0 15Q-12 15 -24 0Z" fill="#f3e8ff"/>'
             '<circle r="11" fill="url(#iris)"><animateTransform attributeName="transform" type="translate" values="0 0;-5 1;0 0;5 -1;0 0" dur="7s" repeatCount="indefinite"/></circle>'
             '<ellipse rx="2.4" ry="9" fill="#0a0012"><animateTransform attributeName="transform" type="translate" values="0 0;-5 1;0 0;5 -1;0 0" dur="7s" repeatCount="indefinite"/></ellipse>'
             '<path d="M-24 0Q-12 -15 0 -15Q12 -15 24 0Q12 15 0 15Q-12 15 -24 0Z" fill="#3a1060" transform="scale(1 0)">'
             '<animateTransform attributeName="transform" type="scale" values="1 0;1 0;1 1;1 0;1 0" keyTimes="0;.86;.9;.94;1" dur="5s" repeatCount="indefinite"/></path></g>')
    for k, (x, y) in enumerate(((HX - 10, HY + HH * .3), (HX + HW + 10, HY + HH * .7), (HX + HW / 2, HY + HH + 10))):
        p.append(engaste(x, y, 6.5, "url(#metal)") + f'<g><animate attributeName="opacity" values=".6;1;.6" dur="2.7s" begin="{k * .9}s" repeatCount="indefinite"/>'
                 + gema(x, y, 6.5, "#f0dcff", "#a070e8", "#3a0f80", 0, "g") + "</g>")
    return svg_r(defs, "\n".join(p), "Marco épico de personaje: Ojo del Abismo")


# ---------- Legendario rectangular: Dragón del Tesoro ----------
def r_dragon():
    defs = filtros("#fff4d0", 225) + '''
<linearGradient id="oro" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff4c2"/><stop offset=".22" stop-color="#f1c74e"/><stop offset=".5" stop-color="#9c6a12"/><stop offset=".75" stop-color="#f6d77a"/><stop offset="1" stop-color="#6b4508"/></linearGradient>
<linearGradient id="cuerpo" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff0b0"/><stop offset=".35" stop-color="#e0a92e"/><stop offset=".75" stop-color="#8a5a0a"/><stop offset="1" stop-color="#4a2c04"/></linearGradient>
<linearGradient id="membrana" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#5a1408"/><stop offset=".55" stop-color="#b8341a"/><stop offset="1" stop-color="#f08a3a"/></linearGradient>
<radialGradient id="ojo" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="#7fffd0"/><stop offset="1" stop-color="#0a8a5a"/></radialGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="#ff7a7a"/><stop offset="1" stop-color="#7a0010"/></radialGradient>
<radialGradient id="moneda" cx=".38" cy=".32" r=".8"><stop offset="0" stop-color="#fff6c8"/><stop offset=".45" stop-color="#e8b83e"/><stop offset="1" stop-color="#7a4e08"/></radialGradient>
<linearGradient id="reflejo" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".8"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>'''
    defs += f'<mask id="brillo"><rect x="-30" y="-30" width="300" height="380" fill="#000"/>{borde(0, 20, "#fff")}</mask>'
    p = [f'<path d="{rrect(HX - 30, HY - 30, HW + 60, HH + 60, 40)}" fill="#ffcf5a" opacity=".22" filter="url(#halo)" mask="url(#huecoR)"/>']
    for lado in (1, -1):
        ala = "M0 0C8 -30 30 -58 64 -70C58 -56 60 -46 70 -40C58 -36 54 -26 60 -16C48 -16 42 -8 44 2C34 -2 24 0 18 8Z"
        nervios = "M0 0C14 -26 36 -52 64 -70M4 -2C22 -20 46 -36 70 -40M8 0C28 -10 46 -14 60 -16M12 4C24 0 34 0 44 2"
        x0 = HX + HW / 2 + lado * 34
        p.append(f'<g transform="translate({f(x0)} {HY - 18}) scale({lado * .9} .9)">'
                 '<animateTransform attributeName="transform" type="rotate" additive="sum" values="0;-5;0" dur="4s" repeatCount="indefinite"/>'
                 f'<g filter="url(#relieve)"><path d="{ala}" fill="url(#membrana)"/></g><path d="{nervios}" fill="none" stroke="url(#oro)" stroke-width="2.4" stroke-linecap="round"/></g>')
    p.append(f'<g filter="url(#relieve)">{borde(0, 18, "url(#oro)")}</g>')
    p.append(borde(5, 13, "#3a2404"))
    for pt in perimetro(9, 64):
        p.append(f'<circle cx="{f(pt[0])}" cy="{f(pt[1])}" r="2.2" fill="url(#oro)"/>')
    # Dragón: de la cabeza (arriba, a la izquierda del centro) da la vuelta entera
    per = perimetro(20, 480)
    ini = 470
    espina = []
    for i in range(400):
        j = (ini - i) % 480
        espina.append(desplazar(per[j], 4 + 5 * math.sin(i / 400 * math.pi * 10)))
    p.append(f'<g filter="url(#relieve)"><path d="{cinta(espina, 16, 2.4)}" fill="url(#cuerpo)"/></g>')
    esc = []
    for i in range(4, 380, 5):
        x, y = espina[i]
        xa, ya = espina[i - 1]
        rot = math.degrees(math.atan2(y - ya, x - xa))
        w = 7 * (1 - i / 440)
        esc.append(f'<path transform="translate({f(x)} {f(y)}) rotate({f(rot)})" d="M{f(-w * .6)} {f(-w)}Q{f(w * .5)} 0 {f(-w * .6)} {f(w)}" fill="none" stroke="#5a3a06" stroke-width=".9" opacity=".75"/>')
        if i % 10 == 4:
            h = 7 * (1 - i / 420)
            esc.append(f'<path transform="translate({f(x)} {f(y)}) rotate({f(rot)})" d="M-3 {f(-w * .85)}L0 {f(-w * .85 - h)}L3 {f(-w * .85)}Z" fill="#b8341a" stroke="#3a1004" stroke-width=".6"/>')
    p.append("".join(esc))
    hx, hy = espina[0]
    p.append(f'<g transform="translate({f(hx)} {f(hy - 2)})"><g filter="url(#relieve)">'
             '<path d="M-8 -9C4 -16 18 -14 30 -8L40 -4L41 1L30 3C24 8 16 12 4 12C-4 11 -10 6 -10 0Z" fill="url(#cuerpo)"/>'
             '<path d="M2 -12Q-6 -28 -20 -36Q-6 -30 8 -14Z" fill="url(#oro)"/><path d="M10 -13Q6 -26 -2 -36Q10 -28 16 -13Z" fill="url(#oro)"/>'
             '<path d="M28 3L39 2L36 9Q30 10 22 7Z" fill="#8a5a0a"/></g><path d="M24 3L26 7L28 3M30 3L32 6L33 2.5" fill="#fff6e0"/>'
             '<circle cx="16" cy="-5" r="6" fill="#7fffd0" opacity=".55" filter="url(#halo2)"><animate attributeName="opacity" values=".55;.15;.55" dur="2.2s" repeatCount="indefinite"/></circle>'
             '<ellipse cx="16" cy="-5" rx="4.2" ry="3" fill="url(#ojo)"/><ellipse cx="16.5" cy="-5" rx=".9" ry="2.6" fill="#032a1a"/></g>')
    monedas = []
    for dx, dy, r in ((-34, 6, 7), (-20, 10, 7.5), (-6, 13, 8), (8, 13, 8), (22, 10, 7.5), (36, 6, 7), (-27, -2, 6.5), (-13, 2, 7), (1, 4, 7.5), (15, 2, 7), (29, -2, 6.5), (-6, -6, 6.5), (8, -6, 6.5)):
        bx, by = HX + HW / 2 + dx, HY + HH + 28 + dy
        monedas.append(f'<ellipse cx="{f(bx)}" cy="{f(by)}" rx="{r}" ry="{f(r * .45)}" fill="url(#moneda)" stroke="#5a3a06" stroke-width=".7"/>')
    p.append(f'<g filter="url(#relieve)">{"".join(monedas)}</g>')
    p.append(gema(HX + HW / 2, HY + HH + 18, 7, "#ffd0d0", "#e0444c", "#6a0010", 0, "g"))
    p.append('<g mask="url(#brillo)"><rect x="-140" y="-30" width="70" height="380" fill="url(#reflejo)" transform="skewX(-22)">'
             '<animate attributeName="x" values="-140;380" dur="5s" repeatCount="indefinite"/></rect></g>')
    for i in range(14):
        pt = perimetro(34 + (i % 3) * 10, 14)[i]
        p.append(centelleo(pt[0], pt[1], 2 + (i % 3) * .8, 2.4 + (i % 4) * .4, -i * .33, "#fff6d0"))
    return svg_r(defs, "\n".join(p), "Marco legendario de personaje: Dragón del Tesoro")


# ---------- Ultrararo rectangular: Fénix Infernal (todo animado) ----------
def r_fenix():
    pista = rrect(HX - 10, HY - 10, HW + 20, HH + 20, HR + 10)
    defs = filtros("#ffd8c0", 225) + f'''
<linearGradient id="plumaG" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#7a0a06"/><stop offset=".35" stop-color="#e0301e"/><stop offset=".7" stop-color="#ff9a2a"/><stop offset="1" stop-color="#fff0a0"/></linearGradient>
<linearGradient id="plumaG2" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#4a0404"/><stop offset=".5" stop-color="#b81a14"/><stop offset="1" stop-color="#ff7a2a"/></linearGradient>
<linearGradient id="lava" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#5a0a06"/><stop offset=".5" stop-color="#1a0202"/><stop offset="1" stop-color="#3a0604"/></linearGradient>
<radialGradient id="orbe" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#fff"/><stop offset=".35" stop-color="#ffd27a"/><stop offset=".7" stop-color="#ff5a1a"/><stop offset="1" stop-color="#ff2a0a" stop-opacity="0"/></radialGradient>
<linearGradient id="negro" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#5a1410"/><stop offset=".5" stop-color="#1a0404"/><stop offset="1" stop-color="#3a0a08"/></linearGradient>
<radialGradient id="g" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".35" stop-color="#ff6a6a"/><stop offset="1" stop-color="#5a0008"/></radialGradient>
<filter id="grietas" x="0" y="0" width="100%" height="100%">
  <feTurbulence type="turbulence" baseFrequency=".09" numOctaves="2" seed="5" result="t"><animate attributeName="baseFrequency" values=".09;.1;.09" dur="4s" repeatCount="indefinite"/></feTurbulence>
  <feColorMatrix in="t" values="0 0 0 0 1  0 0 0 0 .55  0 0 0 0 .1  -9 0 0 0 1.6"/><feComposite in2="SourceGraphic" operator="in"/>
</filter>
<filter id="llama" x="-25%" y="-25%" width="150%" height="150%">
  <feTurbulence type="fractalNoise" baseFrequency=".03 .1" numOctaves="3" seed="4" result="r"><animate attributeName="seed" values="1;2;3;4;5;6;7;8" dur="1s" repeatCount="indefinite"/></feTurbulence>
  <feDisplacementMap in="SourceGraphic" in2="r" scale="12" xChannelSelector="R" yChannelSelector="G"/>
</filter>
<path id="pistaR" d="{pista}"/>'''
    p = [f'<path d="{rrect(HX - 40, HY - 40, HW + 80, HH + 80, 50)}" fill="#ff4a1a" opacity=".3" filter="url(#halo)" mask="url(#huecoR)"><animate attributeName="opacity" values=".3;.15;.3" dur="2s" repeatCount="indefinite"/></path>']
    for lado in (1, -1):
        filas = []
        for n, L0, ancho, grad, r0 in ((9, 74, 10, "plumaG2", 0), (8, 56, 9, "plumaG", 4), (7, 36, 8, "plumaG", 8)):
            for k in range(n):
                ang = -8 + k * (98 / (n - 1))
                L = L0 * (1 - .25 * abs(k - n * .35) / n)
                filas.append(f'<path transform="rotate({f(ang)}) translate(0 {-r0})" d="{pluma(L, ancho)}" fill="url(#{grad})" stroke="#3a0404" stroke-width=".7"/>')
        x0 = HX + HW / 2 + lado * 52
        p.append(f'<g transform="translate({f(x0)} {HY - 8}) scale({lado * .85} .85) rotate(10)">'
                 '<animateTransform attributeName="transform" type="rotate" additive="sum" values="0;-11;0" keyTimes="0;.45;1" dur="2.2s" repeatCount="indefinite"/>'
                 f'<g filter="url(#llama)">{"".join(filas)}</g></g>')
    cola = "".join(f'<path transform="rotate({180 + a})" d="{pluma(L, 9)}" fill="url(#plumaG)" stroke="#3a0404" stroke-width=".7"/>' for a, L in ((-26, 46), (-13, 58), (0, 66), (13, 58), (26, 46)))
    p.append(f'<g transform="translate({HX + HW / 2} {HY + HH + 12})"><animateTransform attributeName="transform" type="rotate" additive="sum" values="-4;4;-4" dur="3s" repeatCount="indefinite"/><g filter="url(#llama)">{cola}</g></g>')
    # Llamas por todo el borde
    lenguas = "".join(f'<path {colocar(pt)} d="M-6 0Q-5 -10 0 -{16 + (i * 7) % 9}Q5 -10 6 0Z" fill="{"#ffb02a" if i % 2 else "#ff6a1a"}">'
                      f'<animate attributeName="opacity" values=".95;.5;.95" dur="{.9 + (i % 4) * .2:.1f}s" repeatCount="indefinite"/></path>'
                      for i, pt in enumerate(perimetro(19, 44)))
    p.append(f'<g filter="url(#llama)">{lenguas}</g>')
    p.append(f'<g filter="url(#relieve)">{borde(0, 20, "url(#lava)")}</g>')
    p.append(f'<g filter="url(#grietas)">{borde(.5, 19.5, "#fff")}</g>')
    p.append(borde(4, 16, "#140202", 'opacity=".85"'))
    p.append('<text font-family="Georgia,serif" font-size="8.2" font-weight="700" letter-spacing="2.8" fill="#ffb46a" dy="3">'
             '<textPath href="#pistaR">ᚠᚢᚦᚨᚱᚲ ✶ ᚷᚹᚺᚾᛁᛃ ✶ ᛇᛈᛉᛊᛏᛒ ✶ ᛖᛗᛚᛜᛞᛟ ✶ ᚠᚢᚦᚨᚱᚲ ✶ ᚷᚹᚺᚾᛁᛃ ✶ ᛇᛈᛉᛊᛏᛒ ✶ ᛖᛗᛚᛜᛞᛟ ✶ ᚠᚢᚦᚨᚱᚲ ✶ ᚷᚹᚺᚾᛁᛃ ✶ ᛇᛈᛉᛊᛏᛒ ✶ ᛖᛗᛚᛜᛞᛟ ✶'
             '<animate attributeName="startOffset" from="0" to="-210" dur="12s" repeatCount="indefinite"/></textPath>'
             '<animate attributeName="opacity" values="1;.5;1" dur="1.6s" repeatCount="indefinite"/></text>')
    p.append(linea_r(.6, 1.8, "#ffb46a") + linea_r(19.4, 1.6, "#ffb46a"))
    # Orbes que recorren el marco
    for k in range(3):
        p.append(f'<circle r="7" fill="url(#orbe)"><animateMotion dur="9s" begin="{-k * 3}s" repeatCount="indefinite"><mpath href="#pistaR"/></animateMotion>'
                 '<animate attributeName="r" values="6;8.5;6" dur="1s" repeatCount="indefinite"/></circle>')
    rx, ry = HX + HW / 2, HY - 14
    p.append(f'<g transform="translate({f(rx)} {f(ry)})"><g filter="url(#llama)">'
             + "".join(f'<path transform="rotate({a})" d="{pluma(L, 6)}" fill="url(#plumaG)"/>' for a, L in ((-34, 22), (-17, 30), (0, 38), (17, 30), (34, 22)))
             + '</g><g filter="url(#relieve)"><path d="M-20 4L-16 -8L-8 -2L0 -12L8 -2L16 -8L20 4Z" fill="url(#negro)"/></g></g>')
    p.append(f'<circle cx="{f(rx)}" cy="{f(ry)}" r="18" fill="#ff3a2a" filter="url(#halo)"><animate attributeName="opacity" values=".85;.25;.85" dur="1.6s" repeatCount="indefinite"/><animate attributeName="r" values="15;21;15" dur="1.6s" repeatCount="indefinite"/></circle>')
    p.append(engaste(rx, ry, 10, "url(#negro)") + gema(rx, ry, 10, "#ffd0c8", "#e0242c", "#5a0008", 0, "g"))
    for k in ESQ:
        x, y = esquina(k, 14)
        p.append(engaste(x, y, 5.5, "url(#negro)") + f'<g><animate attributeName="opacity" values=".5;1;.5" dur="2s" begin="{list(ESQ).index(k) * .5}s" repeatCount="indefinite"/>'
                 + gema(x, y, 5.5, "#ffd0c8", "#e0242c", "#5a0008", 0, "g", False) + "</g>")
    for i, pt in enumerate(perimetro(24, 26)):
        x, y = pt[0], pt[1]
        dur = 1.6 + (i % 5) * .35
        p.append(f'<circle cx="{f(x)}" cy="{f(y)}" r="{1 + (i % 3) * .55:.1f}" fill="#ffd27a">'
                 f'<animate attributeName="cy" values="{f(y)};{f(y - 34)}" dur="{dur:.2f}s" begin="{-i * .27:.2f}s" repeatCount="indefinite"/>'
                 f'<animate attributeName="opacity" values="0;1;0" dur="{dur:.2f}s" begin="{-i * .27:.2f}s" repeatCount="indefinite"/></circle>')
    return svg_r(defs, "\n".join(p), "Marco ultrararo de personaje: Fénix Infernal (animado)")


def main(SALIDA):
    os.makedirs(SALIDA, exist_ok=True)
    for viejo in os.listdir(SALIDA):
        if viejo.endswith(".svg"):
            os.remove(os.path.join(SALIDA, viejo))
    NOMBRES_COMUN = ("Madera y hiedra", "Plata rúnica", "Espinas", "Laurel", "Brasas")
    for i, (base, nombre) in enumerate(zip((base_madera, base_plata, base_espinas, base_laurel, base_fuego), NOMBRES_COMUN), 1):
        with open(os.path.join(SALIDA, f"perfil-comun-{i}.svg"), "w", encoding="utf-8") as fh:
            fh.write(a_verde(base(), f"Marco común: {nombre}"))
    for nombre, fn in (("raro", raro), ("epico", epico), ("legendario", legendario), ("ultrararo", ultrararo)):
        with open(os.path.join(SALIDA, f"perfil-{nombre}.svg"), "w", encoding="utf-8") as fh:
            fh.write(fn())
    with open(os.path.join(SALIDA, "personaje-comun-1.svg"), "w", encoding="utf-8") as fh:
        fh.write(a_verde(r_madera(), "Marco común de personaje: madera y hiedra"))
    for nombre, fn in (("raro", r_escarcha), ("epico", r_abismo), ("legendario", r_dragon), ("ultrararo", r_fenix)):
        with open(os.path.join(SALIDA, f"personaje-{nombre}.svg"), "w", encoding="utf-8") as fh:
            fh.write(fn())


if __name__ == "__main__":
    main(sys.argv[1])
