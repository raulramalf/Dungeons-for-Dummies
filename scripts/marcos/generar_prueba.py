"""Genera los 5 marcos redondos de prueba (uno por rareza) en public/images/marcos/prueba."""
import math
import os
import sys

SALIDA = sys.argv[1]
C = 120  # centro; el hueco para la foto tiene radio 80
os.makedirs(SALIDA, exist_ok=True)


def polar(r, ang):
    a = math.radians(ang - 90)
    return C + r * math.cos(a), C + r * math.sin(a)


def f(x):
    return f"{x:.2f}".rstrip("0").rstrip(".")


def hoja(r, ang, largo, ancho, inclinacion=0, clase="hoja"):
    """Hoja en forma de almendra que nace en el anillo de radio r."""
    x0, y0 = polar(r, ang)
    rot = ang + inclinacion
    return (
        f'<path class="{clase}" transform="translate({f(x0)} {f(y0)}) rotate({f(rot)})" '
        f'd="M0 0C{f(ancho)} {f(-largo*0.3)} {f(ancho*0.6)} {f(-largo*0.85)} 0 {f(-largo)}'
        f'C{f(-ancho*0.6)} {f(-largo*0.85)} {f(-ancho)} {f(-largo*0.3)} 0 0Z"/>'
    )


def svg(rareza, defs, cuerpo, titulo):
    return f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240" width="240" height="240" role="img" aria-label="{titulo}">
<title>{titulo}</title>
<defs>{defs}</defs>
{cuerpo}
</svg>
'''


def anillo(r, ancho, trazo, extra=""):
    return f'<circle cx="{C}" cy="{C}" r="{f(r)}" fill="none" stroke="{trazo}" stroke-width="{f(ancho)}" {extra}/>'


# ---------- Común: anillo de madera con una enredadera ----------
def comun():
    defs = '''
<linearGradient id="m" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#7a5232"/><stop offset=".5" stop-color="#4e3220"/><stop offset="1" stop-color="#2e1d12"/></linearGradient>
<linearGradient id="h" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8fe08a"/><stop offset="1" stop-color="#2f8a3c"/></linearGradient>
<style>.hoja{fill:url(#h);stroke:#174d22;stroke-width:.8}.tallo{fill:none;stroke:#3d7a2e;stroke-width:2.4;stroke-linecap:round}</style>'''
    partes = [anillo(90, 14, "url(#m)"), anillo(83, 1.5, "#2a170c"), anillo(97, 1.5, "#2a170c")]
    # Vetas de la madera
    for i in range(36):
        a = i * 10 + 3
        x1, y1 = polar(85, a)
        x2, y2 = polar(95, a + 4)
        partes.append(f'<path d="M{f(x1)} {f(y1)}L{f(x2)} {f(y2)}" stroke="#2a170c" stroke-opacity=".35" stroke-width=".8"/>')
    # Enredadera ondulante con hojas alternas
    pts = []
    for i in range(0, 361, 4):
        r = 90 + 4 * math.sin(math.radians(i * 6))
        pts.append(polar(r, i))
    partes.append('<path class="tallo" d="M' + "L".join(f"{f(x)} {f(y)}" for x, y in pts) + 'Z"/>')
    for i in range(16):
        a = i * 22.5
        r = 90 + 4 * math.sin(math.radians(a * 6))
        partes.append(hoja(r, a, 13, 5, 60 if i % 2 else -60 + 180))
    return svg("comun", defs, "\n".join(partes), "Marco común: anillo de madera con enredadera")


# ---------- Raro: acero azul con runas y cuatro gemas ----------
def raro():
    defs = '''
<linearGradient id="a" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#dbe8ff"/><stop offset=".35" stop-color="#7fa6e6"/><stop offset=".6" stop-color="#2f5aa8"/><stop offset="1" stop-color="#132b5c"/></linearGradient>
<radialGradient id="g" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#fff"/><stop offset=".3" stop-color="#7fc4ff"/><stop offset="1" stop-color="#0d3c8a"/></radialGradient>
<filter id="b" x="-20%" y="-20%" width="140%" height="140%"><feGaussianBlur stdDeviation="2.2"/></filter>'''
    partes = [
        anillo(91, 22, "#0b1c3d"),
        anillo(91, 18, "url(#a)"),
        anillo(81.5, 2, "#c9dcff"),
        anillo(100.5, 2, "#c9dcff"),
    ]
    # Runas: pequeños trazos angulosos repartidos por la banda
    runas = ["M-3 4L0 -4L3 4M-2 1H2", "M-3 -4V4M-3 0L3 -4M-3 0L3 4", "M0 -4V4M-3 -1L3 1", "M-3 4V-4L3 4V-4", "M-3 -4L3 4M3 -4L-3 4", "M0 -4L3 0L0 4L-3 0Z", "M-3 -4H3L-3 4H3"]
    for i in range(28):
        a = i * (360 / 28)
        if i % 7 == 0:
            continue  # hueco para las gemas
        x, y = polar(91, a)
        partes.append(f'<path transform="translate({f(x)} {f(y)}) rotate({f(a)})" d="{runas[i % len(runas)]}" fill="none" stroke="#0b1c3d" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>')
    for a in (0, 90, 180, 270):
        x, y = polar(91, a)
        partes.append(f'<circle cx="{f(x)}" cy="{f(y)}" r="12" fill="#7fc4ff" opacity=".55" filter="url(#b)"/>')
        partes.append(f'<path transform="translate({f(x)} {f(y)}) rotate({a})" d="M0 -11L8 0L0 11L-8 0Z" fill="url(#g)" stroke="#dbe8ff" stroke-width="1.4"/>')
        partes.append(f'<path transform="translate({f(x)} {f(y)}) rotate({a})" d="M0 -11L0 11M-8 0H8" stroke="#ffffff" stroke-opacity=".45" stroke-width=".8"/>')
    return svg("raro", defs, "\n".join(partes), "Marco raro: acero azul con runas y gemas")


# ---------- Épico: corona de espinas trenzada con cristales ----------
def epico():
    defs = '''
<linearGradient id="r" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#5b3a7a"/><stop offset=".5" stop-color="#2e1640"/><stop offset="1" stop-color="#140820"/></linearGradient>
<linearGradient id="c" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f3e6ff"/><stop offset=".4" stop-color="#c08cff"/><stop offset="1" stop-color="#5b1fa8"/></linearGradient>
<filter id="br" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="3.5"/></filter>'''
    partes = [anillo(92, 18, "#a070e8", 'opacity=".35" filter="url(#br)"')]
    # Dos ramas trenzadas
    for desfase, grosor in ((0, 5.5), (180, 5)):
        pts = [polar(92 + 7 * math.sin(math.radians(i * 5 + desfase)), i) for i in range(0, 361, 3)]
        d = "M" + "L".join(f"{f(x)} {f(y)}" for x, y in pts) + "Z"
        partes.append(f'<path d="{d}" fill="none" stroke="#0e0518" stroke-width="{grosor + 2.4}" stroke-linejoin="round"/>')
        partes.append(f'<path d="{d}" fill="none" stroke="url(#r)" stroke-width="{grosor}" stroke-linejoin="round"/>')
    # Espinas hacia fuera y hacia dentro
    for i in range(30):
        a = i * 12 + (6 if i % 2 else 0)
        hacia_fuera = i % 3 != 0
        r = 98 if hacia_fuera else 85
        x, y = polar(r, a)
        largo = 11 if hacia_fuera else 6
        rot = a + (20 if i % 2 else -20) + (0 if hacia_fuera else 180)
        partes.append(f'<path transform="translate({f(x)} {f(y)}) rotate({f(rot)})" d="M-2.6 0Q0 {-largo * 0.4} 0 {-largo}Q0 {-largo * 0.4} 2.6 0Z" fill="#1b0b29" stroke="#c08cff" stroke-opacity=".5" stroke-width=".6"/>')
    # Tres cristales arriba
    for da, h, w in ((-16, 22, 7), (0, 32, 9), (16, 22, 7)):
        x, y = polar(97, da)
        partes.append(f'<path transform="translate({f(x)} {f(y)}) rotate({da})" d="M0 {-h}L{w} -{h * 0.35}L{w * 0.55} 4H-{w * 0.55}L-{w} -{h * 0.35}Z" fill="url(#c)" stroke="#f3e6ff" stroke-width="1.2"/>')
        partes.append(f'<path transform="translate({f(x)} {f(y)}) rotate({da})" d="M0 {-h}V4" stroke="#fff" stroke-opacity=".55" stroke-width=".9"/>')
    partes.append(anillo(80.5, 1.6, "#c08cff", 'opacity=".8"'))
    return svg("epico", defs, "\n".join(partes), "Marco épico: corona de espinas con cristales")


# ---------- Legendario: laurel de oro, emblema d20 y cinta ----------
def legendario():
    defs = '''
<linearGradient id="o" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff4c2"/><stop offset=".3" stop-color="#f1c74e"/><stop offset=".65" stop-color="#b9831c"/><stop offset="1" stop-color="#6b4508"/></linearGradient>
<linearGradient id="oh" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#8a5a0c"/><stop offset=".5" stop-color="#ffe08a"/><stop offset="1" stop-color="#a86f12"/></linearGradient>
<linearGradient id="cinta" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#c0392b"/><stop offset="1" stop-color="#6e1810"/></linearGradient>
<filter id="s" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="2.5"/></filter>
<style>.laurel{fill:url(#oh);stroke:#5a3a06;stroke-width:.8}</style>'''
    partes = [anillo(92, 16, "#e0b84a", 'opacity=".3" filter="url(#s)"'), anillo(86, 6, "url(#o)"), anillo(86, 1, "#5a3a06", 'opacity=".6"')]
    # Laurel a cada lado: de abajo (180°) hacia arriba
    for lado in (1, -1):
        rama = [polar(95, 180 + lado * t) for t in range(10, 166, 3)]
        partes.append('<path d="M' + "L".join(f"{f(x)} {f(y)}" for x, y in rama) + '" fill="none" stroke="#7a4f0a" stroke-width="2.5"/>')
        for k in range(13):
            t = 14 + k * 11.5
            a = 180 + lado * t
            tam = 19 - k * 0.45
            partes.append(hoja(95, a, tam, 6.5, lado * 55, "laurel"))
            partes.append(hoja(95, a + lado * 5, tam * 0.9, 6, lado * 125, "laurel"))
    # Emblema d20 arriba
    ex, ey = polar(100, 0)
    partes.append(f'<circle cx="{f(ex)}" cy="{f(ey)}" r="19" fill="#ffd76a" opacity=".45" filter="url(#s)"/>')
    partes.append(f'<g transform="translate({f(ex)} {f(ey)})"><path d="M0 -17L15 -8V9L0 17L-15 9V-8Z" fill="url(#o)" stroke="#5a3a06" stroke-width="1.5"/>'
                  '<path d="M0 -17V-5M0 -5L15 -8M0 -5L-15 -8M0 -5L9 9M0 -5L-9 9M-9 9H9M-9 9L-15 9M9 9L15 9M-9 9L0 17M9 9L0 17" fill="none" stroke="#5a3a06" stroke-width="1" stroke-linejoin="round"/>'
                  '<text y="5" text-anchor="middle" font-family="Georgia,serif" font-weight="700" font-size="8" fill="#3a2404">20</text></g>')
    # Cinta abajo
    bx, by = polar(103, 180)
    partes.append(f'<g transform="translate({f(bx)} {f(by)})"><path d="M-34 -6H34L28 3L34 12H-34L-28 3Z" fill="url(#cinta)" stroke="#3a0a06" stroke-width="1.2"/>'
                  '<path d="M-27 -8H27V8H-27Z" fill="url(#cinta)" stroke="#e0b84a" stroke-width="1.4"/>'
                  '<text y="4" text-anchor="middle" font-family="Georgia,serif" font-weight="700" font-size="7.5" letter-spacing="1.2" fill="#ffe08a">LEGENDARIO</text></g>')
    # Destellos
    for a, r, t in ((40, 112, 5), (300, 110, 4), (215, 114, 3.5)):
        x, y = polar(r, a)
        partes.append(f'<path transform="translate({f(x)} {f(y)})" d="M0 -{t * 2}Q.6 -.6 {t * 2} 0Q.6 .6 0 {t * 2}Q-.6 .6 -{t * 2} 0Q-.6 -.6 0 -{t * 2}Z" fill="#fff6d0"><animate attributeName="opacity" values="1;.2;1" dur="{2 + a % 3}s" repeatCount="indefinite"/></path>')
    return svg("legendario", defs, "\n".join(partes), "Marco legendario: laurel de oro con emblema d20")


# ---------- Ultrararo: anillo de fuego con cuernos y rubí ----------
def ultrararo():
    defs = '''
<radialGradient id="fu" cx=".5" cy=".5" r=".5"><stop offset=".62" stop-color="#ffde7a"/><stop offset=".72" stop-color="#ff7a1a"/><stop offset=".84" stop-color="#d7261e"/><stop offset="1" stop-color="#4a0606" stop-opacity="0"/></radialGradient>
<linearGradient id="ala" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ff5a4a"/><stop offset=".5" stop-color="#8a1010"/><stop offset="1" stop-color="#2a0404"/></linearGradient>
<radialGradient id="rubi" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#fff"/><stop offset=".3" stop-color="#ff6a6a"/><stop offset="1" stop-color="#6a0008"/></radialGradient>
<linearGradient id="esc" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffb4a0"/><stop offset=".4" stop-color="#b3221a"/><stop offset="1" stop-color="#3a0606"/></linearGradient>
<filter id="llama" x="-20%" y="-20%" width="140%" height="140%">
  <feTurbulence type="fractalNoise" baseFrequency=".035 .08" numOctaves="2" seed="4" result="ruido">
    <animate attributeName="baseFrequency" values=".035 .08;.04 .11;.035 .08" dur="3s" repeatCount="indefinite"/>
  </feTurbulence>
  <feDisplacementMap in="SourceGraphic" in2="ruido" scale="14"/>
</filter>
<filter id="br" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="3"/></filter>
<mask id="hueco"><rect width="240" height="240" fill="#fff"/><circle cx="120" cy="120" r="82" fill="#000"/></mask>'''
    partes = []
    # Fuego que ondea
    partes.append(f'<g mask="url(#hueco)"><g filter="url(#llama)"><circle cx="{C}" cy="{C}" r="114" fill="url(#fu)"/>'
                  + "".join(
                      f'<path transform="translate({f(polar(96, a)[0])} {f(polar(96, a)[1])}) rotate({a})" d="M-7 0Q-6 -12 0 -{20 + (a * 7) % 11}Q6 -12 7 0Z" fill="#ff8a1e" opacity=".85"/>'
                      for a in range(0, 360, 15))
                  + "</g></g>")
    # Anillo de escamas
    partes.append(anillo(88, 14, "#2a0404"))
    for i in range(40):
        a = i * 9
        x, y = polar(88, a + (4.5 if i % 2 else 0))
        partes.append(f'<path transform="translate({f(x)} {f(y)}) rotate({f(a)})" d="M-5 -5Q0 -8 5 -5Q4 2 0 6Q-4 2 -5 -5Z" fill="url(#esc)" stroke="#1a0202" stroke-width=".6"/>')
    partes.append(anillo(80.8, 1.8, "#ffb46a"))
    partes.append(anillo(95.2, 1.6, "#ffb46a", 'opacity=".8"'))
    # Cuernos y rubí arriba
    for lado in (1, -1):
        x, y = polar(96, lado * 14)
        partes.append(f'<path transform="translate({f(x)} {f(y)}) scale({lado} 1)" d="M-4 0Q2 -14 14 -26Q6 -12 5 2Z" fill="url(#esc)" stroke="#1a0202" stroke-width="1"/>')
    rx, ry = polar(97, 0)
    partes.append(f'<circle cx="{f(rx)}" cy="{f(ry)}" r="16" fill="#ff3a2a" opacity=".6" filter="url(#br)"><animate attributeName="opacity" values=".6;.25;.6" dur="2.4s" repeatCount="indefinite"/></circle>')
    partes.append(f'<path transform="translate({f(rx)} {f(ry)})" d="M0 -13L11 -4L7 10H-7L-11 -4Z" fill="url(#rubi)" stroke="#ffd0c0" stroke-width="1.3"/>')
    partes.append(f'<path transform="translate({f(rx)} {f(ry)})" d="M0 -13L-4 -3L0 10L4 -3Z M-11 -4H11" fill="none" stroke="#fff" stroke-opacity=".5" stroke-width=".8"/>')
    return svg("ultrararo", defs, "\n".join(partes), "Marco ultrararo: anillo de fuego con cuernos y rubí")


for nombre, fn in (("comun", comun), ("raro", raro), ("epico", epico), ("legendario", legendario), ("ultrararo", ultrararo)):
    with open(os.path.join(SALIDA, f"perfil-{nombre}.svg"), "w") as fh:
        fh.write(fn())
print("ok")
