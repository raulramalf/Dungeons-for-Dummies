"""Prototipos de marco al nivel de detalle de las referencias (uno por estilo).

Uso: python3 prototipos.py <carpeta>
"""
import math
import os
import random
import sys

from nucleo import Rectangular, Redondo, f, fuera, ruta, suave

RECT = Rectangular()
RED = Redondo()


# ---------------------------------------------------------------------------
# Utilidades
# ---------------------------------------------------------------------------
def documento(ct, titulo, defs, cuerpo, extra_mask=""):
    par = ' preserveAspectRatio="none"' if ct.tipo == "personaje" else ""
    hueco = (f'<circle cx="120" cy="120" r="{ct.R}" fill="#000"/>' if ct.tipo == "perfil"
             else f'<path d="{ct.camino(0)}" fill="#000"/>')
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{ct.vista}" width="{ct.ancho}" height="{ct.alto}"{par} role="img" aria-label="{titulo}">\n'
            f'<title>{titulo}</title>\n<defs>{defs}'
            f'<mask id="hueco" maskUnits="userSpaceOnUse" x="-30" y="-30" width="300" height="380"><rect x="-30" y="-30" width="300" height="380" fill="#fff"/>{hueco}{extra_mask}</mask></defs>\n'
            f'<g mask="url(#hueco)">\n{cuerpo}\n</g>\n</svg>\n')


def rama(espina, anchos):
    """Contorno suave de una rama: espina de puntos y anchura en cada punto."""
    n = len(espina)
    izq, der = [], []
    for i, (x, y) in enumerate(espina):
        xa, ya = espina[max(i - 1, 0)]
        xb, yb = espina[min(i + 1, n - 1)]
        dx, dy = xb - xa, yb - ya
        L = math.hypot(dx, dy) or 1
        nx, ny = -dy / L, dx / L
        w = anchos[i] / 2
        izq.append((x + nx * w, y + ny * w))
        der.append((x - nx * w, y - ny * w))
    return suave(izq + der[::-1], True)


def ruido1d(rnd, n=6):
    fases = [(rnd.uniform(0, math.tau), rnd.choice((1, 2, 3, 5, 7)), rnd.uniform(.4, 1)) for _ in range(n)]
    tot = sum(a for *_, a in fases)
    return lambda t: sum(a * math.sin(t * math.tau * m + ph) for ph, m, a in fases) / tot


def filtro_relieve(fid, freq, seed, luz, escala_bump=4, rugosidad=2.5, sombra=.7, brillo=1.1, exponente=16, elev=42):
    """Relieve con textura: bordes irregulares, bultos y luz especular."""
    return f'''<filter id="{fid}" x="-15%" y="-15%" width="130%" height="130%" color-interpolation-filters="sRGB">
<feTurbulence type="fractalNoise" baseFrequency="{freq}" numOctaves="4" seed="{seed}" result="n"/>
<feDisplacementMap in="SourceGraphic" in2="n" scale="{rugosidad}" xChannelSelector="R" yChannelSelector="G" result="src"/>
<feColorMatrix in="n" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  1.4 0 0 0 -.2" result="na"/>
<feGaussianBlur in="src" stdDeviation="1.8" result="sb"/>
<feComposite in="na" in2="sb" operator="arithmetic" k1=".9" k3=".55" result="h"/>
<feDiffuseLighting in="h" surfaceScale="{escala_bump}" diffuseConstant="1.15" lighting-color="#fff" result="df"><feDistantLight azimuth="225" elevation="{elev + 12}"/></feDiffuseLighting>
<feSpecularLighting in="h" surfaceScale="{escala_bump}" specularConstant="{brillo}" specularExponent="{exponente}" lighting-color="{luz}" result="sp"><feDistantLight azimuth="225" elevation="{elev}"/></feSpecularLighting>
<feComposite in="src" in2="df" operator="arithmetic" k1="1" result="lit"/>
<feComposite in="sp" in2="src" operator="in" result="sp2"/>
<feComposite in="lit" in2="sp2" operator="arithmetic" k2="1" k3="1" result="fin"/>
<feGaussianBlur in="src" stdDeviation="2.6" result="sbl"/><feOffset in="sbl" dx="1.5" dy="3" result="so"/>
<feFlood flood-color="#000" flood-opacity="{sombra}"/><feComposite in2="so" operator="in" result="sombra"/>
<feMerge><feMergeNode in="sombra"/><feMergeNode in="fin"/></feMerge>
</filter>'''


# ---------------------------------------------------------------------------
# 1 · COMÚN · Raíces del Bosque Muerto (rectangular)
# ---------------------------------------------------------------------------
def borde_rect(d, s):
    """Punto del borde rectangular redondeado a distancia d, con s en [0,1)."""
    return RECT.puntos(d, 1, s % 1)[0]


def raices(ct, semilla=7):
    rnd = random.Random(semilla)
    fondo, atras, troncos, enroscadas, ramitas = [], [], [], [], []
    fondo.append(f'<path fill-rule="evenodd" d="{ct.camino(17)}{ct.camino(1)}" fill="url(#tabla)"/>'
                 f'<path fill="none" stroke="#3a3028" stroke-width="1" d="{ct.camino(16)}"/><path fill="none" stroke="#000" stroke-width="2" opacity=".6" d="{ct.camino(2)}"/>'
                 + "".join(f'<path fill="none" stroke="#000" stroke-opacity=".45" stroke-width=".8" d="{ct.camino(d)}"/>' for d in (6, 9.5, 13)))

    def espina(s0, largo, d0, amp, n=120, ondas=2.0):
        ruido = ruido1d(rnd)
        pts = []
        for i in range(n):
            t = i / (n - 1)
            d = d0 + amp * ruido(t * ondas / 2)
            pts.append(ct.puntos(d, 1, (s0 + largo * t) % 1)[0])
        return pts

    def perfil(n, w0, w1, nudos=True):
        out = []
        for i in range(n):
            t = i / (n - 1)
            base = w1 + (w0 - w1) * (math.sin(math.pi * t) ** .5)
            if nudos:
                base *= 1 + .18 * math.sin(t * 41 + w0) + .1 * math.sin(t * 97)
            out.append(max(.7, base))
        return out

    def trazo(pts, anchos, capa, borde=1.1):
        d = rama([(x, y) for x, y, _ in pts], anchos)
        capa.append(f'<path d="{d}" fill="url(#corteza)" stroke="#050302" stroke-width="{borde}"/>')

    # raíces del fondo (más oscuras, detrás de los troncos)
    for k in range(10):
        pts = espina(rnd.random(), rnd.uniform(.15, .3), 10 + rnd.uniform(-6, 8), 7)
        trazo(pts, perfil(len(pts), rnd.uniform(4, 7), .8), atras, .8)
    # troncos principales, gruesos, que se solapan en las esquinas
    espinas = []
    for s0, L, w0 in ((.94, .6, 21), (.44, .62, 20), (.2, .3, 14), (.7, .32, 14)):
        pts = espina(s0, L, 10 + rnd.uniform(-1.5, 1.5), 3.5)
        an = perfil(len(pts), w0, 3)
        trazo(pts, an, troncos, 1.3)
        espinas.append((pts, an))
    # raíces que se enroscan sobre cada tronco (por delante): hacen la torsión
    for pts, an in espinas:
        n = len(pts)
        for fase in (0, math.pi * .7):
            vueltas = rnd.uniform(4, 6)
            sub, sw = [], []
            for i in range(int(n * .12), int(n * .88)):
                t = i / (n - 1)
                x, y, a = pts[i]
                off = (an[i] / 2 + 1.2) * math.sin(t * math.tau * vueltas + fase)
                sub.append(fuera((x, y, a), off))
                sw.append(2.2 + 2.6 * abs(math.cos(t * math.tau * vueltas + fase)))
            enroscadas.append(f'<path d="{rama(sub, sw)}" fill="url(#corteza)" stroke="#050302" stroke-width=".9"/>')

    # ramitas: hacia fuera y algunas hacia el hueco, con horquillas
    def ramita(x, y, ang, largo, ancho, nivel):
        pts, an = [(x, y)], [ancho]
        cx, cy, a = x, y, ang
        pasos = 6
        for i in range(pasos):
            a += rnd.uniform(-24, 24)
            r = math.radians(a)
            cx += math.sin(r) * largo / pasos
            cy -= math.cos(r) * largo / pasos
            pts.append((cx, cy))
            an.append(max(.45, ancho * (1 - (i + 1) / (pasos + .6)) ** 1.3))
        ramitas.append(f'<path d="{rama(pts, an)}" fill="url(#corteza)" stroke="#050302" stroke-width=".6"/>')
        if nivel < 2:
            for j in (2, 3, 5):
                if rnd.random() < .65:
                    ramita(*pts[j], a + rnd.choice((-1, 1)) * rnd.uniform(28, 60), largo * rnd.uniform(.35, .55), an[j] * .85, nivel + 1)

    for k in range(22):
        s = (k + rnd.random() * .7) / 22
        dentro = rnd.random() < .4
        x, y, a = ct.puntos(2 if dentro else 18, 1, s)[0]
        ang = a + 180 + rnd.uniform(-30, 30) if dentro else a + rnd.uniform(-45, 45)
        ramita(x, y, ang, rnd.uniform(16, 26) if dentro else rnd.uniform(22, 44), rnd.uniform(4, 6.5), 0)

    defs = ('<linearGradient id="tabla" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2c241d"/><stop offset=".5" stop-color="#15100c"/><stop offset="1" stop-color="#0a0806"/></linearGradient>'
            '<radialGradient id="corteza" cx=".3" cy=".25" r="1.1"><stop offset="0" stop-color="#30241a"/><stop offset=".5" stop-color="#1a120c"/><stop offset="1" stop-color="#080504"/></radialGradient>'
            + filtro_relieve("bark", ".07 .16", semilla, "#e89a58", 6, 1.4, .8, 1.05, 18, 34)
            + filtro_relieve("bark2", ".12 .22", semilla + 3, "#d08a4a", 4, 1, .65, .9, 18, 36)
            + filtro_relieve("tabla_f", ".02 .4", 2, "#a08060", 2, 0, .7, .6, 20, 50))
    cuerpo = (f'<g filter="url(#tabla_f)">{"".join(fondo)}</g><g filter="url(#bark2)">{"".join(atras)}</g>'
              f'<g filter="url(#bark)">{"".join(troncos)}</g><g filter="url(#bark)">{"".join(enroscadas)}</g>'
              f'<g filter="url(#bark2)">{"".join(ramitas)}</g>')
    return defs, cuerpo


# ---------------------------------------------------------------------------
# 2 · RARO · Filigrana del Relicario (negro con filos de plata)
# ---------------------------------------------------------------------------
def _local(x, y, ang, pts):
    r = math.radians(ang)
    c, s_ = math.cos(r), math.sin(r)
    return [(x + px * c - py * s_, y + px * s_ + py * c) for px, py in pts]


def filigrana(ct, semilla=11, pesadas=(.12, .62), ligeras=(.37, .87)):
    """Filigrana negra que nace densa en dos esquinas y se aclara por los lados."""
    rnd = random.Random(semilla)
    formas, ventanas = [], []

    def peso(s):
        def g(c, sig, amp):
            dd = min(abs(s - c), 1 - abs(s - c))
            return amp * math.exp(-(dd / sig) ** 2)
        return max([g(c, .085, 1.0) for c in pesadas] + [g(c, .06, .55) for c in ligeras] + [.12])

    def poner(pts, w0, w1, pot=.9):
        an = [w0 + (w1 - w0) * (i / (len(pts) - 1)) ** pot for i in range(len(pts))]
        formas.append(f'<path d="{rama(pts, an)}"/>')

    def local(p, ang, pts):
        x, y = p
        r = math.radians(ang)
        c, s_ = math.cos(r), math.sin(r)
        return [(x + px * c - py * s_, y + px * s_ + py * c) for px, py in pts]

    def voluta(p, ang, R, lado, w0):
        pts = []
        for i in range(46):
            t = i / 45
            th = t * math.tau * 1.25
            r = R * (1 - t * .78)
            pts.append((lado * (R * .9 - r * math.cos(th)) + lado * t * R * .6, -r * math.sin(th) - R * t * .9))
        poner(local(p, ang, pts), w0, .7)

    def garfio(p, ang, L, lado, w0):
        pts = [(lado * L * .55 * math.sin(t * math.pi * .7) ** 1.6, -L * t) for t in [i / 23 for i in range(24)]]
        poner(local(p, ang, pts), w0, .25, .7)

    def gota(p, L, w):
        x, y = p
        formas.append(f'<path d="{suave([(x, y - 2), (x + w, y + L * .5), (x, y + L), (x - w, y + L * .5)])}"/>')

    n = 64
    muestras = [(k / n, ct.puntos(5, 1, k / n)[0]) for k in range(n)]
    for k, (sv, (x, y, a)) in enumerate(muestras):
        w = peso(sv)
        # masa base: bultos pegados a la banda
        for _ in range(1 + int(w * 3)):
            px, py = fuera((x, y, a + rnd.uniform(-70, 70)), rnd.uniform(1, 6 + 12 * w))
            formas.append(f'<circle cx="{f(px)}" cy="{f(py)}" r="{f(2.5 + 6.5 * w * rnd.uniform(.6, 1))}"/>')
        if w > .3 and k % 2 == 0:
            lado = 1 if (k // 2) % 2 else -1
            voluta(fuera((x, y, a), 4 + 8 * w), a, 5 + 11 * w, lado, 3 + 6 * w)
        if w > .22 and k % 3 == 1:
            garfio(fuera((x, y, a), 6 + 10 * w), a + rnd.uniform(-25, 25), 10 + 30 * w * rnd.uniform(.7, 1.2), rnd.choice((-1, 1)), 3 + 7 * w)
        if w > .5 and k % 4 == 3 and 40 < a % 360 < 320:
            gota(fuera((x, y, a), 8 + 10 * w), 7 + 12 * w, 2 + 2 * w)
    # columnas góticas con ventana en las esquinas pesadas
    for c in pesadas:
        x, y, a = ct.puntos(14, 1, c + .03)[0]
        bx, by = fuera((x, y, a), 8)
        an_, al = 13, 34
        cuerpo = [(bx - an_ / 2, by + al / 2), (bx + an_ / 2, by + al / 2), (bx + an_ / 2, by - al / 2), (bx, by - al / 2 - 9), (bx - an_ / 2, by - al / 2)]
        formas.append(f'<path d="{ruta(cuerpo)}"/>')
        ventanas.append(f'<path d="M{f(bx - 3)} {f(by + al / 2 - 5)}V{f(by - al / 2 + 6)}L{f(bx)} {f(by - al / 2 + 1)}L{f(bx + 3)} {f(by - al / 2 + 6)}V{f(by + al / 2 - 5)}Z" fill="#cfd2de" stroke="#000" stroke-width="1.4"/>'
                        f'<path d="M{f(bx)} {f(by - al / 2 + 2)}V{f(by + al / 2 - 5)}M{f(bx - 3)} {f(by)}H{f(bx + 3)}" stroke="#000" stroke-width="1"/>')

    banda = f'<path fill-rule="evenodd" d="{ct.camino(8)}{ct.camino(-0.5)}"/>'
    lineas = "".join(f'<path d="{ct.camino(d)}" fill="none" stroke="#9a9cac" stroke-width=".7"/>' for d in (2.5, 5.5))
    chispas = "".join(
        f'<path transform="translate({f(x)} {f(y)}) scale({f(sc)})" d="M0 -14Q.6 -.6 9 0Q.6 .6 0 14Q-.6 .6 -9 0Q-.6 -.6 0 -14Z" fill="#fff" opacity=".2">'
        f'<animate attributeName="opacity" values=".15;.95;.15" dur="{d:.1f}s" begin="{-b:.1f}s" repeatCount="indefinite"/></path>'
        for x, y, sc, d, b in [(*ct.puntos(rnd.uniform(30, 46), 1, sv)[0][:2], rnd.uniform(.45, .8), rnd.uniform(2.5, 4.5), rnd.random() * 3) for sv in ligeras + (.25, .75)])
    defs = ('<filter id="cromo" x="-20%" y="-20%" width="140%" height="140%" color-interpolation-filters="sRGB">'
            '<feMorphology in="SourceAlpha" operator="erode" radius="1.2" result="er"/><feComposite in="SourceAlpha" in2="er" operator="out" result="borde"/>'
            '<feMorphology in="SourceAlpha" operator="erode" radius="2.4" result="er2"/><feComposite in="er" in2="er2" operator="out" result="borde2"/>'
            '<feFlood flood-color="#f6f6fc"/><feComposite in2="borde" operator="in" result="b1"/>'
            '<feFlood flood-color="#55576a"/><feComposite in2="borde2" operator="in" result="b2"/>'
            '<feTurbulence type="turbulence" baseFrequency=".11" numOctaves="3" seed="4" result="t"/>'
            '<feColorMatrix in="t" values="0 0 0 0 .86  0 0 0 0 .86  0 0 0 0 .92  -11 0 0 0 1.35" result="v"/><feComposite in="v" in2="er2" operator="in" result="venas"/>'
            '<feGaussianBlur in="SourceAlpha" stdDeviation="2" result="bl"/><feSpecularLighting in="bl" surfaceScale="4" specularConstant="1" specularExponent="26" lighting-color="#fff" result="sp"><feDistantLight azimuth="225" elevation="40"/></feSpecularLighting>'
            '<feComposite in="sp" in2="er" operator="in" result="sp2"/>'
            '<feFlood flood-color="#040406"/><feComposite in2="SourceAlpha" operator="in" result="negro"/>'
            '<feGaussianBlur in="SourceAlpha" stdDeviation="2.5" result="sb"/><feOffset in="sb" dy="2" result="so"/><feFlood flood-color="#000" flood-opacity=".7"/><feComposite in2="so" operator="in" result="sombra"/>'
            '<feMerge><feMergeNode in="sombra"/><feMergeNode in="negro"/><feMergeNode in="venas"/><feMergeNode in="sp2"/><feMergeNode in="b2"/><feMergeNode in="b1"/></feMerge></filter>')
    cuerpo = f'<g filter="url(#cromo)">{banda}{"".join(formas)}</g>{lineas}{"".join(ventanas)}{chispas}'
    return defs, cuerpo


# ---------------------------------------------------------------------------
# Plástico (monitor y cartucho)
# ---------------------------------------------------------------------------
def filtro_plastico(fid, luz="#fff", grano=.9, brillo=.55):
    return (f'<filter id="{fid}" x="-10%" y="-10%" width="120%" height="120%" color-interpolation-filters="sRGB">'
            f'<feTurbulence type="fractalNoise" baseFrequency="{grano}" numOctaves="2" seed="3" result="n"/>'
            '<feColorMatrix in="n" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 .5 0" result="na"/>'
            '<feGaussianBlur in="SourceAlpha" stdDeviation="2.2" result="bl"/>'
            '<feComposite in="bl" in2="na" operator="arithmetic" k2="1" k3=".25" result="h"/>'
            f'<feSpecularLighting in="h" surfaceScale="3.5" specularConstant="{brillo}" specularExponent="14" lighting-color="{luz}" result="sp"><feDistantLight azimuth="225" elevation="48"/></feSpecularLighting>'
            '<feComposite in="sp" in2="SourceAlpha" operator="in" result="sp2"/>'
            '<feDiffuseLighting in="h" surfaceScale="3" diffuseConstant="1.05" lighting-color="#fff" result="df"><feDistantLight azimuth="225" elevation="60"/></feDiffuseLighting>'
            '<feComposite in="SourceGraphic" in2="df" operator="arithmetic" k1="1" result="lit"/>'
            '<feComposite in="lit" in2="sp2" operator="arithmetic" k2="1" k3=".8" result="fin"/>'
            '<feGaussianBlur in="SourceAlpha" stdDeviation="3" result="sb"/><feOffset in="sb" dx="2" dy="4" result="so"/>'
            '<feFlood flood-color="#000" flood-opacity=".55"/><feComposite in2="so" operator="in" result="sombra"/>'
            '<feMerge><feMergeNode in="sombra"/><feMergeNode in="fin"/></feMerge></filter>')


def arco(r, a0, a1, cx=120, cy=120):
    """Arco de a0 a a1 grados (0 = arriba, sentido horario si a1 > a0)."""
    p = lambda a: (cx + r * math.sin(math.radians(a)), cy - r * math.cos(math.radians(a)))
    (x0, y0), (x1, y1) = p(a0), p(a1)
    barrido = 1 if a1 > a0 else 0
    grande = 1 if abs(a1 - a0) > 180 else 0
    return f"M{f(x0)} {f(y0)}A{f(r)} {f(r)} 0 {grande} {barrido} {f(x1)} {f(y1)}"


def rrect(x, y, w, h, r):
    return (f"M{f(x + r)} {f(y)}H{f(x + w - r)}A{f(r)} {f(r)} 0 0 1 {f(x + w)} {f(y + r)}V{f(y + h - r)}A{f(r)} {f(r)} 0 0 1 {f(x + w - r)} {f(y + h)}"
            f"H{f(x + r)}A{f(r)} {f(r)} 0 0 1 {f(x)} {f(y + h - r)}V{f(y + r)}A{f(r)} {f(r)} 0 0 1 {f(x + r)} {f(y)}Z")


TXT = 'font-family="ui-monospace,Consolas,monospace"'


# ---------------------------------------------------------------------------
# 3 · ÉPICO · Terminal del Tecnomante (monitor de fósforo)
# ---------------------------------------------------------------------------
def terminal(ct):
    beige = ('<linearGradient id="beige" x1="0" y1="0" x2=".6" y2="1"><stop offset="0" stop-color="#e2ddb8"/><stop offset=".55" stop-color="#c9c49c"/><stop offset="1" stop-color="#9e9a78"/></linearGradient>'
             '<linearGradient id="beige2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#b8b48e"/><stop offset="1" stop-color="#8a8666"/></linearGradient>'
             '<linearGradient id="hundido" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#14160f"/><stop offset=".5" stop-color="#2c2e24"/><stop offset="1" stop-color="#5a5a46"/></linearGradient>'
             '<radialGradient id="perilla" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#f4f0d8"/><stop offset=".6" stop-color="#b4ae8a"/><stop offset="1" stop-color="#6a6650"/></radialGradient>'
             '<radialGradient id="fosforo"><stop offset=".7" stop-color="#5aff8a" stop-opacity="0"/><stop offset="1" stop-color="#5aff8a" stop-opacity=".55"/></radialGradient>'
             + filtro_plastico("plast", "#fffbe8", .85, .5))
    cuerpo, extras = [], []
    if ct.tipo == "personaje":
        carcasa = rrect(12, 18, 216, 288, 12)
        cuerpo.append(f'<path d="{carcasa}" fill="url(#beige)" stroke="#4a4632" stroke-width="1.2"/>')
        # teclado
        cuerpo.append(f'<path d="{rrect(6, 312, 228, 36, 6)}" fill="url(#beige2)" stroke="#4a4632" stroke-width="1.2"/>')
        teclas = []
        letras = "QWERTYUIOPASDFGHJKLZXCVBNM1234567890"
        for fila in range(2):
            for col in range(15):
                kx, ky = 12 + col * 13.6, 316 + fila * 14
                if col >= 13 and fila == 1:
                    continue
                teclas.append(f'<rect x="{f(kx)}" y="{f(ky)}" width="11.6" height="11" rx="1.6" fill="#ddd8b8" stroke="#5a5640" stroke-width=".7"/>'
                              f'<rect x="{f(kx + 1.4)}" y="{f(ky + 1)}" width="8.8" height="7.6" rx="1" fill="#efeacc"/>'
                              f'<text x="{f(kx + 5.8)}" y="{f(ky + 7.4)}" {TXT} font-size="5.6" text-anchor="middle" fill="#3a3828">{letras[(fila * 15 + col) % len(letras)]}</text>')
        teclas.append('<path d="M188 330h40v12h-26v-12z" fill="#ddd8b8" stroke="#5a5640" stroke-width=".7"/><path d="M220 334v4h-10l3-2.4M210 338l3 2.4" fill="none" stroke="#3a3828" stroke-width="1.1"/>')
        teclas.append('<rect x="52" y="330" width="13" height="11" rx="1.6" fill="#c8c3a2" stroke="#5a5640" stroke-width=".7"><animate attributeName="y" values="330;330;331.5;330" keyTimes="0;.8;.85;1" dur="2.2s" repeatCount="indefinite"/></rect>')
        extras.append("".join(teclas))
        # rejilla de ventilación arriba
        extras.append("".join(f'<rect x="{f(150 + k * 7)}" y="27" width="3.6" height="14" rx="1.6" fill="#2a281c" opacity=".75"/>' for k in range(9)))
        # tira de controles bajo la pantalla
        etiquetas = ("BRILLO", "CONTR", "V-POS", "H-POS", "VOL")
        for k, et in enumerate(etiquetas):
            px = 30 + k * 26
            extras.append(f'<circle cx="{px}" cy="288" r="6.5" fill="#3a3828"/><circle cx="{px}" cy="287.5" r="5.8" fill="url(#perilla)"/>'
                          f'<path d="M{px} 283v3.4" stroke="#3a3828" stroke-width="1.2"/><text x="{px}" y="300" {TXT} font-size="4.6" text-anchor="middle" fill="#4a4632">{et}</text>')
        extras.append('<rect x="186" y="281" width="16" height="7" rx="1.5" fill="#3a3828"/><rect x="187" y="282" width="14" height="5" rx="1" fill="#d4cfac"/>'
                      '<circle cx="210" cy="292" r="3" fill="#1a3a1a"/><circle cx="210" cy="292" r="2.4" fill="#4aff6a"><animate attributeName="opacity" values="1;.35;1" dur="2.6s" repeatCount="indefinite"/></circle>'
                      '<circle cx="210" cy="292" r="6" fill="#4aff6a" opacity=".35" filter="url(#halo)"><animate attributeName="opacity" values=".45;.1;.45" dur="2.6s" repeatCount="indefinite"/></circle>'
                      f'<text x="194" y="300" {TXT} font-size="5.4" font-weight="700" text-anchor="middle" fill="#2a6a2a">POWER</text>')
        extras.append(f'<text x="22" y="38" {TXT} font-size="7" font-weight="700" fill="#4a4632" letter-spacing=".6">TECNOMANTE 386</text>')
        tornillos = [(20, 24), (220, 24), (20, 300), (220, 300)]
    else:
        cuerpo.append(f'<path d="{ct.camino(36)}" fill="url(#beige)" stroke="#4a4632" stroke-width="1.2"/>')
        for k, ang in enumerate((150, 170, 190, 210)):
            x, y, _ = ct.en_angulo(ang, 26)
            extras.append(f'<circle cx="{f(x)}" cy="{f(y)}" r="5.6" fill="#3a3828"/><circle cx="{f(x)}" cy="{f(y - .4)}" r="5" fill="url(#perilla)"/>'
                          f'<path d="M{f(x)} {f(y - 4)}v3" stroke="#3a3828" stroke-width="1.1"/>')
        x, y, _ = ct.en_angulo(232, 26)
        extras.append(f'<circle cx="{f(x)}" cy="{f(y)}" r="2.6" fill="#4aff6a"><animate attributeName="opacity" values="1;.35;1" dur="2.6s" repeatCount="indefinite"/></circle>')
        for k in range(9):
            x, y, a = ct.en_angulo(-24 + k * 6, 25)
            extras.append(f'<rect transform="translate({f(x)} {f(y)}) rotate({f(a)})" x="-1.7" y="-6" width="3.4" height="12" rx="1.5" fill="#2a281c" opacity=".75"/>')
        tornillos = [ct.en_angulo(a, 28)[:2] for a in (45, 135, 225, 315)]
        rid = "pistaT"
        extras.append(f'<defs><path id="{rid}" d="{ct.camino(25)}"/></defs><text {TXT} font-size="6.4" font-weight="700" fill="#4a4632" letter-spacing="1"><textPath href="#{rid}" startOffset="72%">TECNOMANTE 386</textPath></text>')
    extras.append("".join(f'<circle cx="{f(x)}" cy="{f(y)}" r="2.6" fill="#8a8668" stroke="#4a4632" stroke-width=".6"/><path d="M{f(x - 1.6)} {f(y)}h3.2" stroke="#4a4632" stroke-width=".8"/>' for x, y in tornillos))
    # marco hundido de la pantalla y brillo del fósforo
    hundido = f'<path fill-rule="evenodd" d="{ct.camino(10)}{ct.camino(-1)}" fill="url(#hundido)" stroke="#2a281c" stroke-width="1"/>'
    hundido += f'<path d="{ct.camino(10)}" fill="none" stroke="#f4f0d4" stroke-width="1" opacity=".7" transform="translate(.6 .8)"/>'
    brillo = (f'<path d="{ct.camino(1.5)}" fill="none" stroke="#5aff8a" stroke-width="4" opacity=".35" filter="url(#halo)">'
              '<animate attributeName="opacity" values=".2;.45;.25;.4;.2" dur="3.4s" repeatCount="indefinite"/></path>')
    cursor = ""
    if ct.tipo == "personaje":
        cursor = (f'<text x="92" y="38" {TXT} font-size="6.4" fill="#2a6a2a">C:\\DUNGEON&gt;</text>'
                  '<rect x="136" y="32.5" width="4" height="6" fill="#2a6a2a"><animate attributeName="opacity" values="1;1;0;0" keyTimes="0;.5;.5;1" dur="1s" repeatCount="indefinite"/></rect>')
    defs = beige + '<filter id="halo" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="3"/></filter>'
    return defs, f'<g filter="url(#plast)">{"".join(cuerpo)}</g>{hundido}{brillo}{"".join(extras)}{cursor}'


# ---------------------------------------------------------------------------
# 4 · LEGENDARIO · Cartucho Perdido
# ---------------------------------------------------------------------------
def cartucho(ct):
    defs = ('<linearGradient id="carcasa" x1="0" y1="0" x2=".7" y2="1"><stop offset="0" stop-color="#8a8c92"/><stop offset=".5" stop-color="#5e6066"/><stop offset="1" stop-color="#3c3e44"/></linearGradient>'
            '<linearGradient id="etiqueta" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fbfaf6"/><stop offset="1" stop-color="#e6e4dc"/></linearGradient>'
            '<linearGradient id="holo" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ff7ad8"/><stop offset=".25" stop-color="#7ad8ff"/><stop offset=".5" stop-color="#b8ff7a"/><stop offset=".75" stop-color="#ffe27a"/><stop offset="1" stop-color="#ff7ad8"/>'
            '<animateTransform attributeName="gradientTransform" type="rotate" from="0 .5 .5" to="360 .5 .5" dur="5s" repeatCount="indefinite"/></linearGradient>'
            '<linearGradient id="barrido" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".55"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>'
            + filtro_plastico("plast2", "#ffffff", 1.1, .75)
            + '<filter id="papel"><feTurbulence type="fractalNoise" baseFrequency="1.4" numOctaves="2" seed="5"/><feColorMatrix values="0 0 0 0 .4  0 0 0 0 .38  0 0 0 0 .34  0 0 0 -1.6 .9"/><feComposite in2="SourceAlpha" operator="in"/></filter>')
    partes = []
    if ct.tipo == "personaje":
        concha = "M30 6H214A14 14 0 0 1 228 20V300L214 314H18A8 8 0 0 1 10 306V26Z"
        etiqueta = rrect(24, 16, 192, 288, 5)
        partes.append(f'<g filter="url(#plast2)"><path d="{concha}" fill="url(#carcasa)" stroke="#202226" stroke-width="1.4"/></g>')
        partes.append(f'<path d="{rrect(19, 11, 202, 298, 7)}" fill="none" stroke="#2a2c30" stroke-width="1.6" opacity=".8"/><path d="{rrect(20, 12, 202, 298, 7)}" fill="none" stroke="#a0a2a8" stroke-width=".8" opacity=".6"/>')
        partes.append("".join(f'<rect x="13" y="{f(120 + k * 6)}" width="5" height="2.2" rx="1" fill="#2a2c30" opacity=".7"/>' for k in range(10)))
        partes.append(f'<path d="{etiqueta}" fill="url(#etiqueta)" stroke="#9a9890" stroke-width=".8"/><path d="{etiqueta}" filter="url(#papel)" opacity=".55"/>')
        partes.append(f'<g transform="translate(120 34)"><text text-anchor="middle" font-family="Georgia,serif" font-style="italic" font-weight="900" font-size="18" fill="#1a1a1e" letter-spacing="-.4">DUNGEONS</text>'
                      '<text y="9" text-anchor="middle" font-family="Georgia,serif" font-size="6.2" fill="#4a4a52" letter-spacing="2.4">FOR · DUMMIES</text></g>'
                      '<g transform="translate(196 28)"><path d="M0 -9L8 -4.5V4.5L0 9L-8 4.5V-4.5Z" fill="#1a1a1e"/><path d="M0 -9V-2M0 -2L8 -4.5M0 -2L-8 -4.5M0 -2L5 5M0 -2L-5 5M-5 5H5M-5 5L0 9M5 5L0 9" fill="none" stroke="#fbfaf6" stroke-width=".7"/>'
                      '<text y="4.2" text-anchor="middle" font-family="Georgia,serif" font-weight="700" font-size="4" fill="#fbfaf6">20</text></g>')
        partes.append('<g transform="translate(30 276)"><rect width="18" height="22" rx="1.5" fill="#1a1a1e"/><rect x="1.4" y="1.4" width="15.2" height="13" fill="#fbfaf6"/>'
                      '<text x="9" y="12.6" text-anchor="middle" font-family="Arial,sans-serif" font-weight="900" font-size="11" fill="#1a1a1e">12</text>'
                      '<text x="9" y="20" text-anchor="middle" font-family="Arial,sans-serif" font-weight="700" font-size="3.6" fill="#fbfaf6">AVENTURA</text></g>')
        partes.append(f'<text x="130" y="294" text-anchor="middle" {TXT} font-size="10" letter-spacing="1.6" fill="#2a2a30">DFD-LOT-A32E-ESP</text>')
        holo = '<ellipse cx="202" cy="290" rx="9" ry="6" fill="url(#holo)" stroke="#c8c8d0" stroke-width=".6"/>'
        barrido_d = concha
    else:
        partes.append(f'<g filter="url(#plast2)"><path fill-rule="evenodd" d="{ct.camino(40)}{ct.camino(30)}" fill="url(#carcasa)" stroke="#202226" stroke-width="1.4"/></g>')
        partes.append(f'<path fill-rule="evenodd" d="{ct.camino(31)}{ct.camino(-0.5)}" fill="url(#etiqueta)" stroke="#9a9890" stroke-width=".8"/>'
                      f'<path fill-rule="evenodd" d="{ct.camino(31)}{ct.camino(-0.5)}" filter="url(#papel)" opacity=".55"/>'
                      f'<path d="{ct.camino(36)}" fill="none" stroke="#2a2c30" stroke-width="1.2" stroke-dasharray="2 4" opacity=".6"/>'
                      f'<defs><path id="pistaC" d="{arco(ct.R + 15, -80, 80)}"/><path id="pistaC2" d="{arco(ct.R + 22, 235, 125)}"/><path id="pistaC3" d="{arco(ct.R + 7, -60, 60)}"/></defs>'
                      '<text font-family="Georgia,serif" font-style="italic" font-weight="900" font-size="16" fill="#1a1a1e" text-anchor="middle"><textPath href="#pistaC" startOffset="50%">DUNGEONS</textPath></text>'
                      '<text font-family="Georgia,serif" font-size="5.6" letter-spacing="2.2" fill="#4a4a52" text-anchor="middle"><textPath href="#pistaC3" startOffset="50%">FOR · DUMMIES</textPath></text>'
                      f'<text {TXT} font-size="7.4" letter-spacing="1.4" fill="#2a2a30" text-anchor="middle"><textPath href="#pistaC2" startOffset="50%">DFD-LOT-A32E-ESP</textPath></text>')
        x, y, _ = ct.en_angulo(72, 21)
        holo = f'<ellipse cx="{f(x)}" cy="{f(y)}" rx="9" ry="6" fill="url(#holo)" stroke="#c8c8d0" stroke-width=".6"/>'
        barrido_d = ct.camino(40)
    partes.append(f'<path d="{ct.camino(2)}" fill="none" stroke="#b8b6ae" stroke-width="1.4"/>')
    partes.append(holo)
    mid = "barridoM"
    partes.append(f'<defs><mask id="{mid}" maskUnits="userSpaceOnUse" x="-30" y="-30" width="300" height="380"><path d="{barrido_d}" fill="#fff"/></mask></defs>'
                  f'<g mask="url(#{mid})"><rect x="-120" y="-40" width="60" height="420" fill="url(#barrido)" transform="skewX(-20)">'
                  '<animate attributeName="x" values="-120;-120;380" keyTimes="0;.55;1" dur="4.5s" repeatCount="indefinite"/></rect></g>')
    return defs, "".join(partes)


# ---------------------------------------------------------------------------
# 5 · ULTRARARO · Mundo de Bloques (vóxel, todo animado)
# ---------------------------------------------------------------------------
B = 16      # lado de un bloque
P = B / 4   # lado de un píxel


def textura(rnd, base, varios, motas=None, densidad=.18):
    """Bloque de 4x4 píxeles: base con variaciones y motas (mineral)."""
    out = []
    for i in range(4):
        for j in range(4):
            c = rnd.choice(varios) if rnd.random() < .55 else base
            if motas and rnd.random() < densidad:
                c = rnd.choice(motas)
            out.append((i, j, c))
    return out


def bloque(x, y, pix, sombra=True):
    r = "".join(f'<rect x="{f(x + i * P)}" y="{f(y + j * P)}" width="{f(P)}" height="{f(P)}" fill="{c}"/>' for i, j, c in pix)
    if sombra:
        r += (f'<path d="M{f(x)} {f(y + B)}h{B}v-{B}" fill="none" stroke="#000" stroke-opacity=".35" stroke-width="1"/>'
              f'<path d="M{f(x)} {f(y + B)}v-{B}h{B}" fill="none" stroke="#fff" stroke-opacity=".18" stroke-width="1"/>')
    return r


TIERRA = ("#7a5232", ("#5e3e24", "#8e6040", "#6a4628"))
HIERBA = ("#5aa83a", ("#4a9030", "#6ac046", "#3e7c28"))
PIEDRA = ("#7c7c80", ("#6a6a6e", "#8e8e92", "#5c5c60"))
MINERALES = {"diamante": ("#5ae8e0", "#b8fff8"), "oro": ("#f8d830", "#fff6a0"), "hierro": ("#d8a888", "#f0c8a8"), "esmeralda": ("#2ad860", "#9affb0"), "rubi": ("#e8303a", "#ff9aa0")}


def bloque_tipo(rnd, x, y, tipo, mineral=None):
    if tipo == "hierba":
        pix = textura(rnd, *TIERRA)
        pix = [(i, j, (rnd.choice(HIERBA[1]) if j == 0 or (j == 1 and rnd.random() < .45) else c)) for i, j, c in pix]
        return bloque(x, y, pix)
    if tipo == "tierra":
        return bloque(x, y, textura(rnd, *TIERRA))
    if tipo == "mineral":
        return bloque(x, y, textura(rnd, *PIEDRA, MINERALES[mineral], .3))
    return bloque(x, y, textura(rnd, *PIEDRA))


def esc(x, y, txt, k=1.45):
    return f'<g transform="translate({f(x)} {f(y)}) scale({k}) translate({f(-x)} {f(-y)})">{txt}</g>'


def voxel(ct, semilla=21):
    rnd = random.Random(semilla)
    capas, anim = [], []
    ocupado = set()
    # celdas de la rejilla que caen en la banda del marco (borde irregular)
    for gx in range(-2, 18):
        for gy in range(-2, 24):
            x, y = gx * B - 4, gy * B - 6
            cx, cy = x + B / 2, y + B / 2
            if ct.tipo == "perfil":
                d = math.hypot(cx - 120, cy - 120) - ct.R
            else:
                X, Y, W, H = 40, 50, 160, 220
                dx = max(X - cx, 0, cx - (X + W))
                dy = max(Y - cy, 0, cy - (Y + H))
                d = math.hypot(dx, dy) if (dx or dy) else -min(cx - X, X + W - cx, cy - Y, Y + H - cy)
            limite = 26 + 14 * math.sin(gx * 1.7 + gy * .9) * math.cos(gy * 1.3)
            if -6 < d < limite:
                ocupado.add((gx, gy))
    for gx, gy in sorted(ocupado, key=lambda c: (c[1], c[0])):
        x, y = gx * B - 4, gy * B - 6
        arriba = (gx, gy - 1) not in ocupado
        if arriba:
            capas.append(bloque_tipo(rnd, x, y, "hierba"))
        elif rnd.random() < .12:
            capas.append(bloque_tipo(rnd, x, y, "mineral", rnd.choice(list(MINERALES))))
        elif rnd.random() < .5:
            capas.append(bloque_tipo(rnd, x, y, "tierra"))
        else:
            capas.append(bloque_tipo(rnd, x, y, "piedra"))
    # minerales que centellean
    for k in range(6):
        gx, gy = rnd.choice(sorted(ocupado))
        x, y = gx * B - 4 + P, gy * B - 6 + P
        anim.append(f'<rect x="{f(x)}" y="{f(y)}" width="{f(P)}" height="{f(P)}" fill="#fff"><animate attributeName="opacity" values="0;0;1;0" keyTimes="0;.7;.8;1" dur="{2 + k * .4:.1f}s" repeatCount="indefinite"/></rect>')
    # superficies (bloque con hierba sin nada encima) para posar objetos
    tops = sorted([(gx, gy) for gx, gy in ocupado if (gx, gy - 1) not in ocupado], key=lambda c: (c[1], c[0]))
    arriba_izq = min(tops, key=lambda c: c[0] + c[1])
    arriba_der = min(tops, key=lambda c: -c[0] + c[1])
    abajo = [c for c in tops if c[1] > 15] or tops

    def en_celda(c, dy=-1):
        return c[0] * B - 4, (c[1] + dy) * B - 6

    # mesa de trabajo y setas arriba a la izquierda
    x, y = en_celda(arriba_izq)
    mesa = [(i, j, "#9a6a38" if j else "#c08a4a") for i in range(4) for j in range(4)]
    mesa = [(i, j, "#5a3a1a" if (i in (0, 3) and j > 1) else c) for i, j, c in mesa]
    capas.append(bloque(x, y, mesa) + f'<path d="M{f(x + 2)} {f(y + 2)}h8M{f(x + 2)} {f(y + 4)}h8" stroke="#5a3a1a" stroke-width=".8"/>')
    x2, y2 = x + B + 2, y + 4 - 3.5
    capas.append(esc(x2, y2 + 8, f'<rect x="{f(x2 + 2.5)}" y="{f(y2 + 3)}" width="3" height="5" fill="#f2ead6"/><rect x="{f(x2)}" y="{f(y2)}" width="8" height="3.5" fill="#e0302a"/><rect x="{f(x2 + 1.5)}" y="{f(y2 - 1.5)}" width="5" height="1.6" fill="#e0302a"/>'
                 f'<rect x="{f(x2 + 1.2)}" y="{f(y2 + .6)}" width="1.4" height="1.4" fill="#fff"/><rect x="{f(x2 + 5)}" y="{f(y2)}" width="1.4" height="1.4" fill="#fff"/>'))
    # enredaderas que cuelgan y se mecen
    for k in range(3):
        vx = x + k * 5 + 2
        hojas = "".join(f'<rect x="{f(vx + (1 if h % 2 else -1.5))}" y="{f(y + B + h * 4)}" width="2.6" height="2.6" fill="{"#3e8a28" if h % 2 else "#5ab03a"}"/>' for h in range(6 + k * 2))
        anim.append(f'<g><animateTransform attributeName="transform" type="rotate" values="-3 {f(vx)} {f(y + B)};3 {f(vx)} {f(y + B)};-3 {f(vx)} {f(y + B)}" dur="{3 + k}s" repeatCount="indefinite"/>'
                    f'<rect x="{f(vx)}" y="{f(y + B)}" width="1.2" height="{(6 + k * 2) * 4}" fill="#2e6a1e"/>{hojas}</g>')
    # murciélago de píxeles que revolotea arriba a la derecha
    x, y = en_celda(arriba_der, -2)
    ala = lambda s_: f'<path d="M0 0h{s_ * 4}v-3h{s_ * 3}v-3h{s_ * 3}v6h{-s_ * 3}v3h{-s_ * 7}z" fill="#2a1a3a"/>'
    anim.append(f'<g transform="translate({f(x)} {f(y)}) scale(1.6)"><animateTransform attributeName="transform" type="translate" values="0 0;-6 -5;0 0" dur="3s" repeatCount="indefinite" additive="sum"/>'
                f'<g>{ala(1)}<animateTransform attributeName="transform" type="scale" values="1 1;1 -.4;1 1" dur=".35s" repeatCount="indefinite"/></g>'
                f'<g>{ala(-1)}<animateTransform attributeName="transform" type="scale" values="1 1;1 -.4;1 1" dur=".35s" repeatCount="indefinite"/></g>'
                '<rect x="-3" y="-3" width="6" height="6" fill="#3a2a4a"/><rect x="-2" y="-1.6" width="1.4" height="1.4" fill="#ff3a3a"/><rect x=".6" y="-1.6" width="1.4" height="1.4" fill="#ff3a3a"/></g>')
    # limo verde que bota en el lado derecho
    lado_der = max(ocupado, key=lambda c: (c[0], -abs(c[1] - 12)))
    x, y = lado_der[0] * B - 4 + 1, lado_der[1] * B - 6 - 19
    anim.append(esc(x, y + 13, f'<g><animateTransform attributeName="transform" type="translate" values="0 0;0 -10;0 0;0 0" keyTimes="0;.35;.7;1" dur="1.4s" repeatCount="indefinite"/>'
                f'<rect x="{f(x)}" y="{f(y)}" width="13" height="13" fill="#6ad84a" fill-opacity=".75" stroke="#2a7a1a" stroke-width="1"/><rect x="{f(x + 3)}" y="{f(y + 3)}" width="7" height="7" fill="#4ab02a" fill-opacity=".7"/>'
                f'<rect x="{f(x + 2.5)}" y="{f(y + 3)}" width="2.6" height="2.6" fill="#103a08"/><rect x="{f(x + 8)}" y="{f(y + 3)}" width="2.6" height="2.6" fill="#103a08"/><rect x="{f(x + 5)}" y="{f(y + 8)}" width="3" height="1.4" fill="#103a08"/></g>'))
    # antorcha con llama que parpadea (lado derecho, más abajo)
    der_bajo = max([c for c in ocupado if c[1] > lado_der[1] + 3] or [lado_der], key=lambda c: c[0])
    x, y = der_bajo[0] * B - 4 + B + 1, der_bajo[1] * B - 6
    anim.append(esc(x, y + 10, f'<rect x="{f(x)}" y="{f(y)}" width="3" height="10" fill="#8a5a2a"/><circle cx="{f(x + 1.5)}" cy="{f(y - 2)}" r="7" fill="#ffb040" opacity=".35" filter="url(#hv)"><animate attributeName="opacity" values=".25;.5;.3;.45;.25" dur=".9s" repeatCount="indefinite"/></circle>'
                f'<g><animateTransform attributeName="transform" type="translate" values="0 0;0 -.8;0 .4;0 0" dur=".5s" repeatCount="indefinite"/><rect x="{f(x - .5)}" y="{f(y - 5)}" width="4" height="5" fill="#ff8a1a"/><rect x="{f(x + .5)}" y="{f(y - 7)}" width="2" height="3" fill="#ffe27a"/></g>'))
    # cofre, horno con fuego, espada y flores abajo
    base = sorted(abajo, key=lambda c: c[0])
    if len(base) >= 4:
        cx_, cy_ = en_celda(base[-2])
        capas.append(bloque(cx_, cy_, [(i, j, "#a06a2a" if j != 1 else "#6a4218") for i in range(4) for j in range(4)])
                     + f'<rect x="{f(cx_ + 5)}" y="{f(cy_ + 3)}" width="2" height="3" fill="#d8d8d8"/>')
        hx, hy = en_celda(base[-1])
        capas.append(bloque(hx, hy, textura(rnd, *PIEDRA)) + f'<rect x="{f(hx + 3)}" y="{f(hy + 6)}" width="6" height="4" fill="#1a1010"/>')
        anim.append(f'<rect x="{f(hx + 3)}" y="{f(hy + 7)}" width="6" height="3" fill="#ff7a1a"><animate attributeName="fill" values="#ff7a1a;#ffd23a;#ff5a1a;#ff7a1a" dur=".8s" repeatCount="indefinite"/></rect>'
                    f'<rect x="{f(hx + 2)}" y="{f(hy + 4)}" width="8" height="8" fill="#ff9a2a" opacity=".3" filter="url(#hv)"><animate attributeName="opacity" values=".2;.5;.2" dur="1.1s" repeatCount="indefinite"/></rect>')
        ex, ey = en_celda(base[len(base) // 2])
        anim.append(f'<g transform="translate({f(ex + 6)} {f(ey + B)}) rotate(15) scale(1.5)"><g><animateTransform attributeName="transform" type="translate" values="0 0;0 -2;0 0" dur="2s" repeatCount="indefinite"/>'
                    '<rect x="-1.5" y="-22" width="3" height="16" fill="#5ae8e0"/><rect x="-.5" y="-22" width="1" height="14" fill="#c8fff8"/><rect x="-5" y="-7" width="10" height="2" fill="#5a3a1a"/><rect x="-1" y="-5" width="2" height="5" fill="#7a5a2a"/></g></g>')
        fx, fy = en_celda(base[1])
        capas.append(f'<rect x="{f(fx + 5)}" y="{f(fy + 6)}" width="1.6" height="6" fill="#3a8a2a"/><rect x="{f(fx + 3.4)}" y="{f(fy + 3)}" width="4.8" height="4" fill="#ffd23a"/><rect x="{f(fx + 4.6)}" y="{f(fy + 4.2)}" width="2.4" height="1.6" fill="#c88a08"/>')
    # bloques sueltos que flotan y grava que cae
    for k in range(4):
        ang = rnd.uniform(0, 360)
        px, py, _ = ct.en_angulo(ang, 44)
        anim.append(f'<g><animateTransform attributeName="transform" type="translate" values="0 0;0 -4;0 0" dur="{2.4 + k * .5:.1f}s" repeatCount="indefinite"/>'
                    f'<g transform="translate({f(px)} {f(py)}) scale(.5)">{bloque_tipo(rnd, 0, 0, rnd.choice(("piedra", "mineral", "tierra")), rnd.choice(list(MINERALES)))}</g></g>')
    for k in range(10):
        px = rnd.uniform(-20, 260)
        dur = rnd.uniform(3, 6)
        anim.append(f'<rect width="{f(P)}" height="{f(P)}" fill="{rnd.choice(("#7c7c80", "#8e6040", "#5c5c60"))}" x="{f(px)}" y="-30" opacity="0">'
                    f'<animate attributeName="y" values="-30;{380 if ct.tipo == "personaje" else 300}" dur="{dur:.1f}s" begin="{-rnd.random() * dur:.1f}s" repeatCount="indefinite"/>'
                    f'<animate attributeName="opacity" values="0;.8;.8;0" dur="{dur:.1f}s" begin="{-rnd.random() * dur:.1f}s" repeatCount="indefinite"/></rect>')
    defs = ('<filter id="hv" x="-100%" y="-100%" width="300%" height="300%"><feGaussianBlur stdDeviation="3"/></filter>'
            '<filter id="sombra_vox" x="-10%" y="-10%" width="120%" height="120%"><feGaussianBlur in="SourceAlpha" stdDeviation="2.4"/><feOffset dx="2" dy="3"/><feComponentTransfer><feFuncA type="linear" slope=".6"/></feComponentTransfer><feMerge><feMergeNode/><feMergeNode in="SourceGraphic"/></feMerge></filter>')
    return defs, f'<g shape-rendering="crispEdges" filter="url(#sombra_vox)">{"".join(capas)}</g><g shape-rendering="crispEdges">{"".join(anim)}</g>'


# ---------------------------------------------------------------------------
# 6 · Estrella de los Mil Ojos (redondo de referencia)
# ---------------------------------------------------------------------------
def estrella_ojos(ct, semilla=5):
    rnd = random.Random(semilla)
    cx, cy = ct.centro
    # silueta de púas irregulares con lados cóncavos
    n = 19
    pts = []
    for i in range(n):
        a0 = (i + rnd.uniform(-.2, .2)) / n * 360
        largo = rnd.uniform(26, 50)
        pts.append(("pico", a0, largo))
    d = ""
    for i, (_, a, L) in enumerate(pts):
        a2 = pts[(i + 1) % n][1] + (360 if i == n - 1 else 0)
        pico = ct.en_angulo(a, 8 + L)
        valle = ct.en_angulo((a + a2) / 2, 12)
        sig = ct.en_angulo(a2, 8 + pts[(i + 1) % n][2])
        q1 = ct.en_angulo(a + (a2 - a) * .3, 16)
        q2 = ct.en_angulo(a + (a2 - a) * .7, 16)
        if i == 0:
            d += f"M{f(pico[0])} {f(pico[1])}"
        d += f"Q{f(q1[0])} {f(q1[1])} {f(valle[0])} {f(valle[1])}Q{f(q2[0])} {f(q2[1])} {f(sig[0])} {f(sig[1])}"
    cuerpo = f'<path d="{d}Z" fill="url(#gris)" stroke="#1a1a1e" stroke-width="1.2"/>'
    # aguja interior más clara (doble capa como en la referencia)
    d2 = ""
    for i in range(n):
        a = (i + .5) / n * 360 + rnd.uniform(-3, 3)
        b = ct.en_angulo(a - 7, 4)
        pk = ct.en_angulo(a, 4 + rnd.uniform(18, 30))
        c = ct.en_angulo(a + 7, 4)
        d2 += f"M{f(b[0])} {f(b[1])}Q{f(ct.en_angulo(a - 2, 14)[0])} {f(ct.en_angulo(a - 2, 14)[1])} {f(pk[0])} {f(pk[1])}Q{f(ct.en_angulo(a + 2, 14)[0])} {f(ct.en_angulo(a + 2, 14)[1])} {f(c[0])} {f(c[1])}Z"
    cuerpo += f'<path d="{d2}" fill="url(#gris2)" opacity=".85"/>'
    ojos = []
    for k in range(11):
        a = k / 11 * 360 + rnd.uniform(-8, 8)
        grande = k % 3 == 0
        dist = rnd.uniform(14, 20) if grande else rnd.uniform(8, 34)
        x, y, _ = ct.en_angulo(a, dist)
        L = rnd.uniform(16, 22) if grande else rnd.uniform(7, 12)
        rot = a + rnd.uniform(-40, 40) + 90
        dur = rnd.uniform(3, 6)
        mira = rnd.uniform(-1, 1) * L * .25
        ojos.append(
            f'<g transform="translate({f(x)} {f(y)}) rotate({f(rot)})">'
            f'<path d="M{-L} 0Q0 {-L * .62} {L} 0Q0 {L * .62} {-L} 0Z" fill="#0e0e12" stroke="#0e0e12" stroke-width="{f(L * .32)}" stroke-linejoin="round"/>'
            f'<path d="M{-L} 0Q0 {-L * .62} {L} 0Q0 {L * .62} {-L} 0Z" fill="#7a7a84" stroke="#e8e8ee" stroke-width="{f(max(1, L * .16))}" stroke-linejoin="round"/>'
            f'<g><animateTransform attributeName="transform" type="translate" values="0 0;{f(mira)} 0;0 0;{f(-mira)} 0;0 0" dur="{dur * 1.6:.1f}s" repeatCount="indefinite"/>'
            f'<ellipse rx="{f(L * .14)}" ry="{f(L * .36)}" fill="#e8e8ee"/><ellipse rx="{f(L * .06)}" ry="{f(L * .28)}" fill="#0e0e12"/></g>'
            f'<path d="M{-L * 1.1} 0Q0 {-L * .7} {L * 1.1} 0Q0 {-L * .7} {-L * 1.1} 0Z" fill="#3a3a42" stroke="#0e0e12" stroke-width="{f(L * .12)}">'
            f'<animate attributeName="d" values="M{-L * 1.1} 0Q0 {-L * .7} {L * 1.1} 0Q0 {-L * .7} {-L * 1.1} 0Z;M{-L * 1.1} 0Q0 {-L * .7} {L * 1.1} 0Q0 {-L * .7} {-L * 1.1} 0Z;M{-L * 1.1} 0Q0 {-L * .7} {L * 1.1} 0Q0 {L * .7} {-L * 1.1} 0Z;M{-L * 1.1} 0Q0 {-L * .7} {L * 1.1} 0Q0 {-L * .7} {-L * 1.1} 0Z" keyTimes="0;.85;.92;1" dur="{dur:.1f}s" begin="{-rnd.random() * dur:.1f}s" repeatCount="indefinite"/></path></g>')
    defs = ('<radialGradient id="gris" cx="120" cy="120" r="150" gradientUnits="userSpaceOnUse"><stop offset=".5" stop-color="#1a1a1e"/><stop offset=".7" stop-color="#5a5a62"/><stop offset="1" stop-color="#9a9aa2"/></radialGradient>'
            '<radialGradient id="gris2" cx="120" cy="120" r="120" gradientUnits="userSpaceOnUse"><stop offset=".6" stop-color="#2a2a30"/><stop offset="1" stop-color="#b8b8c0"/></radialGradient>'
            '<filter id="sombra_o" x="-10%" y="-10%" width="120%" height="120%"><feGaussianBlur in="SourceAlpha" stdDeviation="3"/><feOffset dx="2" dy="4"/><feComponentTransfer><feFuncA type="linear" slope=".7"/></feComponentTransfer><feMerge><feMergeNode/><feMergeNode in="SourceGraphic"/></feMerge></filter>')
    vineta = f'<path d="{ct.camino(10)}" fill="none" stroke="#000" stroke-width="20" opacity=".55" filter="url(#bl6)"/>'
    defs += '<filter id="bl6" x="-20%" y="-20%" width="140%" height="140%"><feGaussianBlur stdDeviation="5"/></filter>'
    return defs, f'<g filter="url(#sombra_o)">{cuerpo}</g>{vineta}{"".join(ojos)}'


# ---------------------------------------------------------------------------
# 7 · Pacto Infernal (redondo de referencia)
# ---------------------------------------------------------------------------
def rosa(x, y, r, rot=0, c=("#ff7aa0", "#e0306a", "#8a0a34")):
    capas = []
    for k, (rr, n) in enumerate(((r, 6), (r * .74, 5), (r * .48, 4))):
        for i in range(n):
            a = rot + i * 360 / n + k * 31
            capas.append(f'<path transform="rotate({f(a)})" d="M0 0C{f(rr * .55)} {f(-rr * .2)} {f(rr * .55)} {f(-rr)} 0 {f(-rr * 1.02)}C{f(-rr * .55)} {f(-rr)} {f(-rr * .55)} {f(-rr * .2)} 0 0Z" fill="{c[k]}" stroke="#4a0018" stroke-width=".7"/>')
    capas.append(f'<path d="M{f(-r * .2)} 0A{f(r * .2)} {f(r * .2)} 0 1 1 {f(r * .2)} 0" fill="none" stroke="#4a0018" stroke-width=".9"/>')
    return f'<g transform="translate({f(x)} {f(y)})">{"".join(capas)}</g>'


def pacto(ct):
    cx, cy = ct.centro
    partes, atras = [], []
    banda = f'<path fill-rule="evenodd" d="{ct.camino(16)}{ct.camino(-1)}" fill="url(#rojo)"/>'
    partes.append(f'<g filter="url(#rel_p)">{banda}</g><clipPath id="clip_p"><path fill-rule="evenodd" clip-rule="evenodd" d="{ct.camino(16)}{ct.camino(-1)}"/></clipPath>'
                  f'<path fill-rule="evenodd" d="{ct.camino(16)}{ct.camino(-1)}" fill="url(#rojo_sombra)"/>')
    partes.append(f'<path d="{ct.camino(16)}" fill="none" stroke="#1a0006" stroke-width="3"/><path d="{ct.camino(12)}" fill="none" stroke="#ff4a7a" stroke-width="1" opacity=".7"/>'
                  f'<path d="{ct.camino(1)}" fill="none" stroke="#1a0006" stroke-width="2.4"/>')
    # pentagrama: sólo asoma sobre la banda (el hueco lo tapa)
    R = (ct.R if ct.tipo == "perfil" else 120) + 14
    puntas = [(cx + R * math.sin(math.radians(i * 72)), cy - R * math.cos(math.radians(i * 72))) for i in range(5)]
    estrella = ruta([puntas[(i * 2) % 5] for i in range(5)])
    partes.append(f'<path clip-path="url(#clip_p)" d="{estrella}" fill="none" stroke="#ff4a8a" stroke-width="1.8" opacity=".8"><animate attributeName="opacity" values=".5;1;.5" dur="2.4s" repeatCount="indefinite"/></path>')
    # flechas que apuntan hacia fuera
    for a in (0, 90, 180, 270):
        x, y, _ = ct.en_angulo(a, 12)
        partes.append(f'<g transform="translate({f(x)} {f(y)}) rotate({a})"><path d="M-6 4V-4H-10L0 -14L10 -4H6V4Z" fill="#ff6a9a" stroke="#4a0018" stroke-width="1.2" stroke-linejoin="round"/>'
                      '<path d="M-3 2V-5H-5L0 -10" fill="none" stroke="#ffc0d4" stroke-width="1"/></g>')
    for a in (40, 135, 220, 315):
        x, y, _ = ct.en_angulo(a, 9)
        partes.append(rosa(x, y, 10, a))
    # brillos que laten en los lados
    for a in (100, 260):
        x, y, _ = ct.en_angulo(a, 10)
        partes.append(f'<ellipse cx="{f(x)}" cy="{f(y)}" rx="9" ry="5" fill="#fff" opacity=".7" filter="url(#bl_p)"><animate attributeName="opacity" values=".2;.9;.2" dur="1.8s" repeatCount="indefinite"/></ellipse>')
    # cuernos
    for lado in (1, -1):
        x, y, _ = ct.en_angulo(lado * 22, 14)
        partes.append(f'<path transform="translate({f(x)} {f(y)}) scale({lado} 1)" d="M-5 2Q0 -14 14 -22Q6 -10 5 4Z" fill="#a0102a" stroke="#2a0008" stroke-width="1.2"/>')
    # alas de murciélago que baten
    ala = ("M0 0C6 -18 18 -40 44 -56C40 -44 42 -36 50 -30C40 -28 38 -20 42 -12C32 -12 28 -6 30 2C22 -1 14 1 8 8Z")
    for lado in (1, -1):
        x, y, _ = ct.en_angulo(lado * 62, 12)
        atras.append(f'<g transform="translate({f(x)} {f(y)}) scale({lado * 1.15} 1.15)"><g><animateTransform attributeName="transform" type="rotate" values="0;-12;0" dur="1.6s" repeatCount="indefinite"/>'
                     f'<path d="{ala}" fill="url(#memb)" stroke="#4a0010" stroke-width="1.4"/>'
                     '<path d="M2 0C14 -20 28 -40 44 -56M4 2C20 -14 36 -26 50 -30M6 4C22 -4 34 -10 42 -12" fill="none" stroke="#5a0014" stroke-width="1.2"/></g></g>')
    # cola que se mece desde abajo a la derecha
    x, y, _ = ct.en_angulo(118, 14)
    cola = "M0 0C18 14 30 34 24 54C20 70 2 74 -8 66"
    atras.append(f'<g transform="translate({f(x)} {f(y)})"><g><animateTransform attributeName="transform" type="rotate" values="-6;8;-6" dur="2.8s" repeatCount="indefinite"/>'
                 f'<path d="{cola}" fill="none" stroke="#2a0008" stroke-width="6.5" stroke-linecap="round"/><path d="{cola}" fill="none" stroke="#d01a3a" stroke-width="4.4" stroke-linecap="round"/>'
                 '<path d="M-8 66L-20 58L-15 72L-2 76Z" fill="#d01a3a" stroke="#2a0008" stroke-width="1.4" stroke-linejoin="round"/></g></g>')
    defs = ('<linearGradient id="rojo" x1="0" y1="0" x2=".5" y2="1"><stop offset="0" stop-color="#d8203a"/><stop offset=".5" stop-color="#8a0a1e"/><stop offset="1" stop-color="#3a0008"/></linearGradient>'
            '<radialGradient id="rojo_sombra" cx="120" cy="120" r="130" gradientUnits="userSpaceOnUse"><stop offset=".6" stop-color="#000" stop-opacity=".5"/><stop offset=".75" stop-color="#000" stop-opacity="0"/></radialGradient>'
            '<linearGradient id="memb" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#6a0418"/><stop offset=".6" stop-color="#c8142e"/><stop offset="1" stop-color="#ff4a5a"/></linearGradient>'
            '<filter id="bl_p" x="-100%" y="-100%" width="300%" height="300%"><feGaussianBlur stdDeviation="2.5"/></filter>'
            + filtro_relieve("rel_p", ".015", 3, "#ff9ab0", 1.5, 0, .6, .7, 24, 50))
    return defs, "".join(atras) + "".join(partes)


def main(salida):
    os.makedirs(salida, exist_ok=True)
    for ct in (RECT, RED):
        defs, cuerpo = raices(ct)
        open(os.path.join(salida, f"1-raices-{ct.tipo}.svg"), "w").write(documento(ct, "Raíces del Bosque Muerto", defs, cuerpo))
        defs, cuerpo = filigrana(ct)
        open(os.path.join(salida, f"2-filigrana-{ct.tipo}.svg"), "w").write(documento(ct, "Filigrana del Relicario", defs, cuerpo))
        defs, cuerpo = terminal(ct)
        open(os.path.join(salida, f"3-terminal-{ct.tipo}.svg"), "w").write(documento(ct, "Terminal del Tecnomante", defs, cuerpo))
        defs, cuerpo = cartucho(ct)
        open(os.path.join(salida, f"4-cartucho-{ct.tipo}.svg"), "w").write(documento(ct, "Cartucho Perdido", defs, cuerpo))
        defs, cuerpo = voxel(ct)
        open(os.path.join(salida, f"5-bloques-{ct.tipo}.svg"), "w").write(documento(ct, "Mundo de Bloques", defs, cuerpo))
        defs, cuerpo = estrella_ojos(ct)
        open(os.path.join(salida, f"6-ojos-{ct.tipo}.svg"), "w").write(documento(ct, "Estrella de los Mil Ojos", defs, cuerpo))
        defs, cuerpo = pacto(ct)
        open(os.path.join(salida, f"7-pacto-{ct.tipo}.svg"), "w").write(documento(ct, "Pacto Infernal", defs, cuerpo))


if __name__ == "__main__":
    main(sys.argv[1])
