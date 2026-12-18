"""Piezas decorativas para los marcos. Todas dibujan sobre un Lienzo y sirven
para el contorno redondo y el rectangular."""
import math
import random

from nucleo import C, GEMAS, MATERIALES, cinta, en, f, forma, fuera, gema, joya, pluma, ruta, suave

ESQUINAS = ("si", "sd", "ii", "id")
CRUZ = ("arriba", "der", "abajo", "izq")


def _par(lz, d0, d1):
    return lz.ct.camino(d1) + lz.ct.camino(d0)


def placa(lz, mat, d1, tipo="liso", d0=0, borde=None, textura=True, **k):
    """Placa maciza del hueco hasta la silueta exterior."""
    ct = lz.ct
    d = forma(ct, tipo, d1, **k) + ct.camino(d0)
    lz += f'<g filter="url(#relieve)"><path fill-rule="evenodd" fill="{lz.mat(mat)}" d="{d}"/></g>'
    t = lz.textura(mat) if textura else None
    if t:
        lz += f'<path fill-rule="evenodd" d="{d}" fill="#000" filter="url(#{t})"/>'
    luz = MATERIALES[mat][1][0]
    lz += f'<path d="{forma(ct, tipo, d1, **k)}" fill="none" stroke="{borde or MATERIALES[mat][1][3]}" stroke-width="1.2" opacity=".8"/>'
    lz += f'<path d="{ct.camino(d0 + .8)}" fill="none" stroke="{luz}" stroke-width="1" opacity=".55"/>'


def aro(lz, d0, d1, mat, estilo="liso", **k):
    """Banda que sigue el borde del hueco, con estilos de decoración."""
    ct = lz.ct
    m = MATERIALES[mat][1]
    lz += f'<g filter="url(#relieve)"><path fill-rule="evenodd" fill="{lz.mat(mat)}" d="{_par(lz, d0, d1)}"/></g>'
    t = lz.textura(mat)
    if t and estilo in ("liso", "estriado"):
        lz += f'<path fill-rule="evenodd" d="{_par(lz, d0, d1)}" fill="#000" filter="url(#{t})"/>'
    mid, w = (d0 + d1) / 2, d1 - d0
    L = ct.largo(mid)
    if estilo == "cuentas":
        n = int(L / max(w * 1.05, 4))
        lz += "".join(f'<circle cx="{f(x)}" cy="{f(y)}" r="{f(w * .42)}" fill="{lz.mat(mat, 300)}" stroke="{m[3]}" stroke-width=".5"/>'
                      f'<circle cx="{f(x - w * .12)}" cy="{f(y - w * .14)}" r="{f(w * .12)}" fill="#fff" opacity=".7"/>' for x, y, _ in ct.puntos(mid, n))
    elif estilo == "estriado":
        n = int(L / 3.6)
        lz += "".join(f'<path {en(p)} d="M0 {f(-w * .4)}V{f(w * .4)}" stroke="{m[3]}" stroke-opacity=".5" stroke-width=".9"/>' for p in ct.puntos(mid, n))
    elif estilo == "cordon":
        n = int(L / (w * .9))
        lz += "".join(f'<path {en(p, 0)} d="M{f(-w * .5)} {f(w * .45)}Q0 0 {f(w * .5)} {f(-w * .45)}" fill="none" stroke="{m[3]}" stroke-width="{f(w * .18)}" opacity=".7"/>'
                      f'<path {en(p, 0)} d="M{f(-w * .4)} {f(w * .3)}Q0 -.5 {f(w * .38)} {f(-w * .32)}" fill="none" stroke="{m[0]}" stroke-width="{f(w * .08)}" opacity=".8"/>' for p in ct.puntos(mid, n))
    elif estilo == "greca":
        n = int(L / (w * 1.3))
        g = f"M{f(-w * .5)} {f(w * .3)}V{f(-w * .3)}H{f(w * .3)}V{f(w * .1)}H{f(-w * .1)}"
        lz += "".join(f'<path {en(p)} d="{g}" fill="none" stroke="{k.get("color", m[3])}" stroke-width="{f(w * .13)}" stroke-linecap="square"/>' for p in ct.puntos(mid, n))
    elif estilo == "ovas":
        n = int(L / (w * 1.1))
        lz += "".join(f'<ellipse transform="translate({f(x)} {f(y)}) rotate({f(a)})" rx="{f(w * .3)}" ry="{f(w * .36)}" fill="{lz.mat(mat, 200)}" stroke="{m[3]}" stroke-width=".7"/>'
                      for x, y, a in ct.puntos(mid, n))
        lz += "".join(f'<path {en(p)} d="M0 {f(-w * .4)}L{f(-w * .08)} 0L0 {f(w * .42)}L{f(w * .08)} 0Z" fill="{m[3]}"/>' for p in ct.puntos(mid, n, .5))
    elif estilo == "puntos":
        n = int(L / (w * 1.6))
        lz += "".join(f'<circle cx="{f(x)}" cy="{f(y)}" r="{f(w * .18)}" fill="{k.get("color", m[0])}"/>' for x, y, _ in ct.puntos(mid, n))
    elif estilo == "dientes":
        n = int(L / (w * .9))
        lz += "".join(f'<path {en(p)} d="M{f(-w * .4)} {f(w * .5)}L0 {f(-w * .5)}L{f(w * .4)} {f(w * .5)}Z" fill="{m[3]}" opacity=".55"/>' for p in ct.puntos(mid, n))
    lz += f'<path d="{ct.camino(d0 + .5)}" fill="none" stroke="{m[0]}" stroke-width=".8" opacity=".75"/>'
    lz += f'<path d="{ct.camino(d1 - .5)}" fill="none" stroke="{m[3]}" stroke-width=".9" opacity=".7"/>'


def teselas(lz, d0, d1, colores, filas=1, lineas="#1a120c"):
    """Mosaico de teselas de colores en una banda."""
    ct = lz.ct
    rnd = random.Random(len(colores) * 31 + int(d0))
    w = (d1 - d0) / filas
    out = []
    for fila in range(filas):
        a, b = d0 + fila * w, d0 + (fila + 1) * w
        L = ct.largo((a + b) / 2)
        n = int(L / (w * 1.05))
        pa, pb = ct.puntos(a, n, fila * .5), ct.puntos(b, n, fila * .5)
        for i in range(n):
            j = (i + 1) % n
            pts = [pa[i][:2], pa[j][:2], pb[j][:2], pb[i][:2]]
            out.append(f'<path d="{ruta(pts)}" fill="{rnd.choice(colores)}" stroke="{lineas}" stroke-width="1.1"/>')
    lz += f'<g filter="url(#suave)">{"".join(out)}</g>'
    lz += f'<path d="{ct.camino(d0 + .3)}" fill="none" stroke="#fff" stroke-width=".7" opacity=".4"/>'


def vidriera(lz, d0, d1, colores, plomo="#1d1a1f", n=None, animado=False):
    """Vidriera: segmentos de cristal de colores con emplomado."""
    ct = lz.ct
    L = ct.largo((d0 + d1) / 2)
    n = n or int(L / 18)
    pa, pm, pb = ct.puntos(d0, n), ct.puntos((d0 + d1) / 2, n, .5), ct.puntos(d1, n)
    out = []
    for i in range(n):
        j = (i + 1) % n
        c1, c2 = colores[i % len(colores)], colores[(i + 2) % len(colores)]
        out.append(f'<path d="{ruta([pa[i][:2], pm[i][:2], pa[j][:2]])}" fill="{c1}"/>')
        out.append(f'<path d="{ruta([pa[j][:2], pm[i][:2], pb[j][:2], pb[i][:2]])}" fill="{c2}"/>' if False else
                   f'<path d="{ruta([pm[i][:2], pb[j][:2], pb[i][:2]])}" fill="{c2}"/>')
        out.append(f'<path d="{ruta([pm[i][:2], pa[j][:2], pb[j][:2]])}" fill="{colores[(i + 1) % len(colores)]}"/>')
    lz.def_("vidrio", '<linearGradient id="vidrio" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".45"/><stop offset=".4" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".35"/></linearGradient>')
    brillo = '<animate attributeName="opacity" values=".85;1;.85" dur="3s" repeatCount="indefinite"/>' if animado else ""
    if animado:
        lz.animado = True
    lz += f'<g opacity=".92">{brillo}{"".join(out)}</g>'
    lz += f'<path fill-rule="evenodd" d="{_par(lz, d0, d1)}" fill="url(#vidrio)"/>'
    lineas = "".join(f'<path d="M{f(pa[i][0])} {f(pa[i][1])}L{f(pm[i][0])} {f(pm[i][1])}L{f(pa[(i + 1) % n][0])} {f(pa[(i + 1) % n][1])}M{f(pm[i][0])} {f(pm[i][1])}L{f(pb[i][0])} {f(pb[i][1])}M{f(pm[i][0])} {f(pm[i][1])}L{f(pb[(i + 1) % n][0])} {f(pb[(i + 1) % n][1])}"/>' for i in range(n))
    lz += f'<g fill="none" stroke="{plomo}" stroke-width="1.8" stroke-linejoin="round">{lineas}<path d="{ct.camino(d0)}"/><path d="{ct.camino(d1)}"/></g>'


def remaches(lz, d, n, mat="hierro", r=2.4):
    m = lz.mat(mat, 300)
    lz += "".join(f'<g filter="url(#suave)"><circle cx="{f(x)}" cy="{f(y)}" r="{r}" fill="{m}"/></g><circle cx="{f(x - r * .3)}" cy="{f(y - r * .35)}" r="{f(r * .35)}" fill="#fff" opacity=".6"/>'
                  for x, y, _ in lz.ct.puntos(d, n))


def gemas(lz, d, donde, tipo="rubi", r=6, metal="oro", talla="brillante", destello=False):
    for k, nombre in enumerate(donde):
        x, y, ang = lz.ct.ancla(nombre, d) if isinstance(nombre, str) else lz.ct.en_angulo(nombre, d)
        lz += joya(lz, x, y, r, tipo, metal, 0, talla, destello)


def runas(lz, d, color, tam=8, animado=False, dur=40, sentido=1, brillo=False, texto=None):
    pid = lz.def_(f"pista{int(d * 10)}", f'<path id="pista{int(d * 10)}" d="{lz.ct.camino(d)}"/>')
    base = texto or "ᚠᚢᚦᚨᚱᚲ ᚷᚹᚺᚾᛁᛃ ᛇᛈᛉᛊᛏᛒ ᛖᛗᛚᛜᛞᛟ "
    rep = max(1, int(lz.ct.largo(d) / (len(base) * tam * .62)) + 1)
    off = ""
    if animado:
        lz.animado = True
        off = f'<animate attributeName="startOffset" values="0%;{-100 * sentido / rep:.1f}%" dur="{dur}s" repeatCount="indefinite"/>'
    capa = (f'<text font-family="Georgia,serif" font-size="{tam}" font-weight="700" letter-spacing="1.6" fill="{color}" dy="{f(tam * .35)}">'
            f'<textPath href="#{pid}">{base * (rep + 1)}{off}</textPath></text>')
    lz += f'<g filter="url(#brillo)">{capa}</g>' if brillo else capa


# ---------------------------------------------------------------------------
# Vegetación
# ---------------------------------------------------------------------------
def hoja(x, y, ang, largo, ancho, relleno, nervio, forma_="lanza"):
    if forma_ == "roble":
        d = (f"M0 0C{f(ancho * .6)} {f(-largo * .1)} {f(ancho)} {f(-largo * .25)} {f(ancho * .5)} {f(-largo * .35)}C{f(ancho * 1.1)} {f(-largo * .45)} {f(ancho * .9)} {f(-largo * .65)} {f(ancho * .4)} {f(-largo * .7)}"
             f"C{f(ancho * .7)} {f(-largo * .85)} {f(ancho * .3)} {f(-largo)} 0 {f(-largo)}C{f(-ancho * .3)} {f(-largo)} {f(-ancho * .7)} {f(-largo * .85)} {f(-ancho * .4)} {f(-largo * .7)}"
             f"C{f(-ancho * .9)} {f(-largo * .65)} {f(-ancho * 1.1)} {f(-largo * .45)} {f(-ancho * .5)} {f(-largo * .35)}C{f(-ancho)} {f(-largo * .25)} {f(-ancho * .6)} {f(-largo * .1)} 0 0Z")
    elif forma_ == "corazon":
        d = f"M0 0C{f(ancho * 1.2)} {f(-largo * .2)} {f(ancho * 1.1)} {f(-largo * .9)} {f(ancho * .3)} {f(-largo)}Q0 {f(-largo * .85)} {f(-ancho * .3)} {f(-largo)}C{f(-ancho * 1.1)} {f(-largo * .9)} {f(-ancho * 1.2)} {f(-largo * .2)} 0 0Z"
    else:
        d = f"M0 0C{f(ancho)} {f(-largo * .25)} {f(ancho * .7)} {f(-largo * .8)} 0 {f(-largo)}C{f(-ancho * .7)} {f(-largo * .8)} {f(-ancho)} {f(-largo * .25)} 0 0Z"
    return (f'<g transform="translate({f(x)} {f(y)}) rotate({f(ang)})"><path d="{d}" fill="{relleno}" stroke="#000" stroke-opacity=".35" stroke-width=".6"/>'
            f'<path d="M0 -1Q{f(ancho * .12)} {f(-largo * .5)} 0 {f(-largo * .9)}" fill="none" stroke="{nervio}" stroke-width=".7" opacity=".8"/></g>')


def grad_hoja(lz, colores):
    gid = "hj" + "".join(c[1:3] for c in colores)
    lz.def_(gid, f'<linearGradient id="{gid}" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="{colores[0]}"/><stop offset=".55" stop-color="{colores[1]}"/><stop offset="1" stop-color="{colores[2]}"/></linearGradient>')
    return f"url(#{gid})"


def enredadera(lz, d, colores, tallo="#2a3a12", densidad=1.0, forma_="lanza", tam=13, ondas=None):
    ct = lz.ct
    n = 420
    pts = ct.puntos(d, n)
    ondas = ondas or int(ct.largo(d) / 36)
    q = [fuera(p, 4.5 * math.sin(i / n * math.tau * ondas)) for i, p in enumerate(pts)]
    lz += f'<path d="{ruta(q)}" fill="none" stroke="#000" stroke-opacity=".5" stroke-width="4"/><path d="{ruta(q)}" fill="none" stroke="{tallo}" stroke-width="2.4"/>'
    relleno = grad_hoja(lz, colores)
    paso = max(5, int(n / (ct.largo(d) / 14 * densidad)))
    hojas = []
    for k, i in enumerate(range(0, n, paso)):
        x, y = q[i]
        hojas.append(hoja(x, y, pts[i][2] + (62 if k % 2 else -62), tam - (k % 3) * 1.6, tam * .45, relleno, colores[0], forma_))
    lz += f'<g filter="url(#suave)">{"".join(hojas)}</g>'


def rama_laurel(lz, d, colores, tam=16, bayas=None):
    ct = lz.ct
    relleno = grad_hoja(lz, colores)
    out = []
    for lado in (1, -1):
        for k in range(14):
            t = .04 + k * .031
            ang = 180 - lado * (t * 360)
            x, y, a = ct.en_angulo(ang % 360, d)
            hacia = a - 90 * lado
            tm = tam - k * .5
            out.append(hoja(x, y, hacia + lado * 38, tm, tm * .36, relleno, colores[0]))
            out.append(hoja(x, y, hacia + lado * 150, tm * .85, tm * .32, relleno, colores[0]))
            if bayas and k % 3 == 1:
                bx, by = fuera((x, y, a), 4)
                out.append(f'<circle cx="{f(bx)}" cy="{f(by)}" r="2.3" fill="{bayas}" stroke="#000" stroke-opacity=".4" stroke-width=".5"/>')
    lz += f'<g filter="url(#suave)">{"".join(out)}</g>'


def flor(x, y, r, petalos, color, centro, tipo="rosa", rot=0):
    if tipo == "rosa":
        capas = []
        for k, (rr, n, op) in enumerate(((r, 5, 1), (r * .7, 5, 1), (r * .4, 4, 1))):
            for i in range(n):
                a = rot + i * 360 / n + k * 36
                capas.append(f'<ellipse transform="rotate({f(a)}) translate(0 {f(-rr * .45)})" rx="{f(rr * .55)}" ry="{f(rr * .6)}" fill="{color[k % len(color)]}" stroke="#000" stroke-opacity=".25" stroke-width=".5"/>')
        capas.append(f'<circle r="{f(r * .22)}" fill="{centro}"/>')
        return f'<g transform="translate({f(x)} {f(y)})">{"".join(capas)}</g>'
    pet = "".join(f'<ellipse transform="rotate({f(rot + i * 360 / petalos)}) translate(0 {f(-r * .55)})" rx="{f(r * .28)}" ry="{f(r * .55)}" fill="{color[i % len(color)]}" stroke="#000" stroke-opacity=".25" stroke-width=".5"/>' for i in range(petalos))
    return f'<g transform="translate({f(x)} {f(y)})">{pet}<circle r="{f(r * .25)}" fill="{centro}"/><circle cx="{f(-r * .07)}" cy="{f(-r * .08)}" r="{f(r * .08)}" fill="#fff" opacity=".6"/></g>'


def flores(lz, d, angulos, r, color, centro, tipo="rosa"):
    lz += f'<g filter="url(#suave)">{"".join(flor(*lz.ct.en_angulo(a, d)[:2], r, 5 if tipo != "margarita" else 12, color, centro, tipo, a * 3) for a in angulos)}</g>'


def setas(lz, anclas, sombrero=("#ff6a5a", "#c8241c", "#6a0a06"), pie="#f2e6d0", topos="#fff6ea", tam=1.0):
    gid = lz.def_(f"seta{sombrero[1][1:]}", f'<radialGradient id="seta{sombrero[1][1:]}" cx=".4" cy=".3" r=".8"><stop offset="0" stop-color="{sombrero[0]}"/><stop offset=".6" stop-color="{sombrero[1]}"/><stop offset="1" stop-color="{sombrero[2]}"/></radialGradient>')
    out = []
    for k, (x, y, ang) in enumerate(anclas):
        grupo = []
        for dx, s, rot in ((-9, .75, -14), (0, 1.0, 0), (10, .62, 16)):
            s *= tam
            grupo.append(f'<g transform="translate({dx} 0) rotate({rot}) scale({f(s)})"><path d="M-4 0Q-5 -12 -3 -16H3Q5 -12 4 0Z" fill="{pie}" stroke="#7a6a50" stroke-width=".6"/>'
                         f'<path d="M-14 -14Q-13 -30 0 -31Q13 -30 14 -14Q0 -10 -14 -14Z" fill="url(#{gid})" stroke="{sombrero[2]}" stroke-width=".7"/>'
                         f'<circle cx="-6" cy="-21" r="2.2" fill="{topos}"/><circle cx="3" cy="-25" r="1.8" fill="{topos}"/><circle cx="8" cy="-18" r="1.5" fill="{topos}"/><circle cx="-1" cy="-17" r="1.2" fill="{topos}"/></g>')
        out.append(f'<g transform="translate({f(x)} {f(y)}) rotate({f(ang)})">{"".join(grupo)}</g>')
    lz += f'<g filter="url(#suave)">{"".join(out)}</g>'


def raices(lz, d, color="#4a2e18", n=7, largo=34):
    ct = lz.ct
    rnd = random.Random(5)
    out = []
    for i in range(n):
        ang = 180 + (i - (n - 1) / 2) * (110 / n)
        x, y, a = ct.en_angulo(ang, d)
        pts = [(x, y)]
        cx, cy, dir_ = x, y, a
        for s in range(6):
            dir_ += rnd.uniform(-28, 28)
            r = math.radians(dir_)
            cx += math.sin(r) * largo / 6
            cy -= math.cos(r) * largo / 6
            pts.append((cx, cy))
        out.append(f'<path d="{cinta(pts, 7, .8, True)}" fill="{color}" stroke="#000" stroke-opacity=".4" stroke-width=".6"/>')
    lz += f'<g filter="url(#relieve)">{"".join(out)}</g>'


# ---------------------------------------------------------------------------
# Objetos y criaturas
# ---------------------------------------------------------------------------
def engranaje(x, y, r, dientes, relleno, borde, girar=0, agujero=True):
    pts = []
    for i in range(dientes * 4):
        a = math.tau * i / (dientes * 4)
        rr = r if (i // 2) % 2 == 0 else r * .82
        pts.append((rr * math.cos(a), rr * math.sin(a)))
    anim = f'<animateTransform attributeName="transform" type="rotate" from="0" to="{360 if girar > 0 else -360}" dur="{abs(girar)}s" repeatCount="indefinite"/>' if girar else ""
    radios = "".join(f'<path transform="rotate({k * 72})" d="M-1.6 {f(-r * .3)}V{f(-r * .72)}H1.6V{f(-r * .3)}Z" fill="{borde}" opacity=".6"/>' for k in range(5))
    hueco = f'<circle r="{f(r * .28)}" fill="{borde}"/><circle r="{f(r * .14)}" fill="#000" opacity=".6"/>' if agujero else ""
    return (f'<g transform="translate({f(x)} {f(y)})"><g>{anim}<path d="{ruta(pts)}" fill="{relleno}" stroke="{borde}" stroke-width=".8"/>'
            f'<circle r="{f(r * .74)}" fill="none" stroke="{borde}" stroke-width=".8" opacity=".6"/>{radios}{hueco}</g></g>')


def engranajes(lz, lista, mat="laton", animado=False):
    m = lz.mat(mat)
    borde = MATERIALES[mat][1][3]
    out = []
    for k, (nombre, d, r, dientes) in enumerate(lista):
        x, y, _ = lz.ct.ancla(nombre, d) if isinstance(nombre, str) else lz.ct.en_angulo(nombre, d)
        out.append(engranaje(x, y, r, dientes, m, borde, (14 + r) * (1 if k % 2 else -1) if animado else 0))
    if animado:
        lz.animado = True
    lz += f'<g filter="url(#relieve)">{"".join(out)}</g>'


def cadena(lz, d, mat="hierro", eslabon=9):
    ct = lz.ct
    n = int(ct.largo(d) / (eslabon * .85))
    m = lz.mat(mat)
    out = []
    for i, p in enumerate(ct.puntos(d, n)):
        if i % 2:
            out.append(f'<rect {en(p, 90)} x="{f(-eslabon * .55)}" y="-1.6" width="{f(eslabon * 1.1)}" height="3.2" rx="1.6" fill="{m}"/>')
        else:
            out.append(f'<rect {en(p, 90)} x="{f(-eslabon * .6)}" y="{f(-eslabon * .32)}" width="{f(eslabon * 1.2)}" height="{f(eslabon * .64)}" rx="{f(eslabon * .32)}" fill="none" stroke="{m}" stroke-width="2.2"/>')
    lz += f'<g filter="url(#relieve)">{"".join(out)}</g>'


def calavera(x, y, s=1.0, hueso="#efe6d4", ojos="#1a0a08", brillo=None, rot=0):
    b = ""
    if brillo:
        b = (f'<circle cx="-4.5" cy="-2" r="2" fill="{brillo}"><animate attributeName="opacity" values="1;.35;1" dur="1.8s" repeatCount="indefinite"/></circle>'
             f'<circle cx="4.5" cy="-2" r="2" fill="{brillo}"><animate attributeName="opacity" values="1;.35;1" dur="1.8s" repeatCount="indefinite"/></circle>')
    return (f'<g transform="translate({f(x)} {f(y)}) rotate({f(rot)}) scale({f(s)})"><path d="M-11 0C-12 -10 -7 -16 0 -16S12 -10 11 0C11 3 8 4 7 6V10H-7V6C-8 4 -11 3 -11 0Z" fill="{hueso}" stroke="#5a4a38" stroke-width=".7"/>'
            f'<path d="M-8 -2a3.6 3.6 0 1 0 7.2 0a3.6 3.6 0 1 0 -7.2 0M.8 -2a3.6 3.6 0 1 0 7.2 0a3.6 3.6 0 1 0 -7.2 0" fill="{ojos}"/><path d="M0 3L-1.8 6.2H1.8Z" fill="{ojos}"/>'
            f'<path d="M-4.5 6.5V10M-1.5 6.5V10M1.5 6.5V10M4.5 6.5V10" stroke="#5a4a38" stroke-width=".7"/>{b}</g>')


def calaveras(lz, d, n, s=.6, brillo=None, desfase=.5):
    out = [calavera(x, y, s, rot=a, brillo=brillo) for x, y, a in lz.ct.puntos(d, n, desfase)]
    if brillo:
        lz.animado = True
    lz += f'<g filter="url(#suave)">{"".join(out)}</g>'


def huesos(lz, d, n, color="#efe6d4"):
    hueso_ = f'<path d="M-9 -1.4H9a2.2 2.2 0 1 1 1.6 2.8a2.2 2.2 0 1 1 -1.6 2.8H-9a2.2 2.2 0 1 1 -1.6 -2.8a2.2 2.2 0 1 1 1.6 -2.8Z" transform="translate(0 -1.4)" fill="{color}" stroke="#6a5a44" stroke-width=".6"/>'
    lz += f'<g filter="url(#suave)">{"".join(f"<g {en(p, 90)}>{hueso_}</g>" for p in lz.ct.puntos(d, n))}</g>'


def perlas(lz, d, r=2.6, color="perla"):
    ct = lz.ct
    n = int(ct.largo(d) / (r * 2.15))
    claro, medio, oscuro = GEMAS[color]
    gid = lz.def_(f"perla-{color}", f'<radialGradient id="perla-{color}" cx=".35" cy=".3" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".45" stop-color="{medio}"/><stop offset="1" stop-color="{oscuro}"/></radialGradient>')
    lz += "".join(f'<circle cx="{f(x)}" cy="{f(y)}" r="{r}" fill="url(#{gid})"/>' for x, y, _ in ct.puntos(d, n))


def concha(x, y, s, colores, rot=0):
    costillas = "".join(f'<path d="M0 8L{f(math.sin(math.radians(a)) * 15)} {f(-math.cos(math.radians(a)) * 15 + 2)}" stroke="{colores[2]}" stroke-width=".8" opacity=".7"/>' for a in range(-70, 71, 20))
    return (f'<g transform="translate({f(x)} {f(y)}) rotate({f(rot)}) scale({f(s)})"><path d="M-15 0C-15 -10 -8 -15 0 -15S15 -10 15 0L4 8H-4Z" fill="{colores[1]}" stroke="{colores[2]}" stroke-width=".8"/>'
            f'{costillas}<path d="M-5 8H5L3 12H-3Z" fill="{colores[0]}" stroke="{colores[2]}" stroke-width=".6"/></g>')


def conchas(lz, d, anclas, s=1.0, colores=("#fff0e6", "#ffb8a0", "#b0503e")):
    out = []
    for nombre in anclas:
        x, y, a = lz.ct.ancla(nombre, d) if isinstance(nombre, str) else lz.ct.en_angulo(nombre, d)
        out.append(concha(x, y, s, colores, a))
    lz += f'<g filter="url(#relieve)">{"".join(out)}</g>'


def coral(lz, d, angulos, color=("#ff8a7a", "#d0404a"), alto=30):
    rnd = random.Random(2)
    out = []
    for ang in angulos:
        x, y, a = lz.ct.en_angulo(ang, d)
        ramas = []
        for k in range(5):
            dx = (k - 2) * 4
            h = alto * rnd.uniform(.5, 1)
            b = rnd.uniform(-14, 14)
            ramas.append(f'<path d="M{dx} 0Q{f(dx + b * .3)} {f(-h * .5)} {f(dx + b)} {f(-h)}" fill="none" stroke="{color[k % 2]}" stroke-width="{f(3.4 - k * .3)}" stroke-linecap="round"/>'
                         f'<circle cx="{f(dx + b)}" cy="{f(-h)}" r="2" fill="{color[0]}"/>')
        out.append(f'<g transform="translate({f(x)} {f(y)}) rotate({f(a)})">{"".join(ramas)}</g>')
    lz += f'<g filter="url(#suave)">{"".join(out)}</g>'


def velas(lz, d, anclas, cera="#f3ead6", llama=True, alto=22):
    if llama:
        lz.animado = True
    lz.def_("llamaV", '<radialGradient id="llamaV" cx=".5" cy=".7" r=".6"><stop offset="0" stop-color="#fff"/><stop offset=".3" stop-color="#fff1a0"/><stop offset=".7" stop-color="#ff9a2a"/><stop offset="1" stop-color="#ff5a1a" stop-opacity="0"/></radialGradient>')
    out = []
    for k, nombre in enumerate(anclas):
        x, y, a = lz.ct.ancla(nombre, d) if isinstance(nombre, str) else lz.ct.en_angulo(nombre, d)
        h = alto * (1 - (k % 3) * .18)
        fl = ""
        if llama:
            fl = (f'<circle cx="0" cy="{f(-h - 6)}" r="10" fill="#ffb84a" opacity=".35" filter="url(#halo)"/>'
                  f'<path d="M0 {f(-h - 14)}Q4 {f(-h - 6)} 2.6 {f(-h - 2)}Q0 {f(-h)} -2.6 {f(-h - 2)}Q-4 {f(-h - 6)} 0 {f(-h - 14)}Z" fill="url(#llamaV)">'
                  f'<animateTransform attributeName="transform" type="scale" values="1 1;.85 1.12;1.08 .92;1 1" dur="{.9 + k * .13:.2f}s" repeatCount="indefinite" additive="sum"/></path>')
        out.append(f'<g transform="translate({f(x)} {f(y)}) rotate({f(a)})"><path d="M-4.5 0V{f(-h)}H4.5V0Z" fill="{cera}" stroke="#a89878" stroke-width=".6"/>'
                   f'<path d="M-4.5 {f(-h)}Q-2 {f(-h + 6)} -1 {f(-h + 3)}Q0 {f(-h + 9)} 1.5 {f(-h + 2)}Q3 {f(-h + 5)} 4.5 {f(-h)}Z" fill="#fff" opacity=".7"/>'
                   f'<path d="M0 {f(-h)}V{f(-h - 3)}" stroke="#2a1a10" stroke-width="1"/>{fl}</g>')
    lz += "".join(out)


def telarana(lz, esquinas_=ESQUINAS, d=0, color="#e6ecf2", tam=40, arana=True):
    out = []
    for k, nombre in enumerate(esquinas_):
        x, y, a = lz.ct.ancla(nombre, d)
        rayos = [-50, -25, 0, 25, 50]
        hilos = "".join(f'<path d="M0 0L{f(math.sin(math.radians(r)) * tam)} {f(-math.cos(math.radians(r)) * tam)}"/>' for r in rayos)
        arcos = []
        for s in (.3, .55, .8, 1.0):
            pts = [(math.sin(math.radians(r)) * tam * s, -math.cos(math.radians(r)) * tam * s) for r in rayos]
            arcos.append("M" + "".join(f"{'Q' if i else ''}{f((pts[i - 1][0] + pts[i][0]) * .42) + ' ' + f((pts[i - 1][1] + pts[i][1]) * .42) + ' ' if i else ''}{f(pts[i][0])} {f(pts[i][1])}" for i in range(len(pts))))
        out.append(f'<g transform="translate({f(x)} {f(y)}) rotate({f(a)})" fill="none" stroke="{color}" stroke-width=".7" opacity=".85">{hilos}<path d="{"".join(arcos)}"/></g>')
    lz += "".join(out)
    if arana:
        x, y, a = lz.ct.ancla(esquinas_[1], d)
        x2, y2 = fuera((x, y, a), tam * .7)
        lz.animado = True
        lz += (f'<g><animateTransform attributeName="transform" type="translate" values="0 0;0 14;0 0" dur="6s" repeatCount="indefinite"/>'
               f'<path d="M{f(x2)} {f(y2 - 30)}V{f(y2)}" stroke="{color}" stroke-width=".6"/>'
               f'<g transform="translate({f(x2)} {f(y2)})"><g stroke="#1a1418" stroke-width="1.1" fill="none">' +
               "".join(f'<path d="M0 0Q{s * 6} {-4 + k * 2.5} {s * 9} {-2 + k * 3.5}"/>' for s in (1, -1) for k in range(4)) +
               '</g><ellipse rx="3.6" ry="4.6" fill="#1a1418"/><circle cy="-4.6" r="2.4" fill="#1a1418"/><circle cx="-1" cy="-5.2" r=".7" fill="#ff3030"/><circle cx="1" cy="-5.2" r=".7" fill="#ff3030"/></g></g>')


def astas(lz, d, color=("#f6ead2", "#c8b088", "#6a5a40"), tam=1.0):
    x, y, _ = lz.ct.ancla("arriba", d)
    gid = lz.def_("asta", f'<linearGradient id="asta" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="{color[2]}"/><stop offset=".5" stop-color="{color[1]}"/><stop offset="1" stop-color="{color[0]}"/></linearGradient>')
    asta = ("M0 0C-6 -14 -10 -28 -22 -40C-26 -46 -30 -52 -34 -60L-31 -61C-26 -54 -22 -48 -18 -44C-18 -52 -16 -58 -12 -64L-9 -62C-12 -56 -13 -48 -12 -42"
            "C-9 -38 -6 -34 -4 -30C-2 -40 2 -48 8 -54L10 -51C5 -45 2 -36 2 -26C3 -18 5 -10 6 0Z")
    lz += (f'<g transform="translate({f(x)} {f(y + 4)}) scale({f(tam)})" filter="url(#relieve)">'
           f'<path transform="translate(-14 0)" d="{asta}" fill="url(#{gid})" stroke="{color[2]}" stroke-width=".8"/>'
           f'<path transform="translate(14 0) scale(-1 1)" d="{asta}" fill="url(#{gid})" stroke="{color[2]}" stroke-width=".8"/></g>')


def plumas(lz, d, angulos, colores, largo=34, ancho=7, mecer=False, cuerda="#6a4a2a"):
    """Plumas colgando (atrapasueños) en esos ángulos."""
    out = []
    for k, ang in enumerate(angulos):
        x, y, a = lz.ct.en_angulo(ang, d)
        c = colores[k % len(colores)]
        gid = lz.def_(f"pl{c[0][1:]}{c[1][1:]}", f'<linearGradient id="pl{c[0][1:]}{c[1][1:]}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{c[0]}"/><stop offset=".6" stop-color="{c[1]}"/><stop offset="1" stop-color="{c[2]}"/></linearGradient>')
        anim = f'<animateTransform attributeName="transform" type="rotate" values="-6;6;-6" dur="{3 + k * .4:.1f}s" repeatCount="indefinite" additive="sum"/>' if mecer else ""
        barbas = "".join(f'<path d="M0 {f(10 + j * 4)}L{s * f(ancho * .9)} {f(14 + j * 4)}" stroke="{c[2]}" stroke-width=".5" opacity=".6"/>' for j in range(int(largo / 5)) for s in (1, -1))
        out.append(f'<g transform="translate({f(x)} {f(y)})"><g>{anim}<path d="M0 0V8" stroke="{cuerda}" stroke-width="1.2"/>'
                   f'<circle cy="9" r="2.4" fill="{c[1]}" stroke="#000" stroke-opacity=".4" stroke-width=".5"/>'
                   f'<path transform="translate(0 {f(largo + 11)}) rotate(180)" d="{pluma(largo, ancho)}" fill="url(#{gid})" stroke="{c[2]}" stroke-width=".6"/>'
                   f'<path d="M0 11V{f(largo + 11)}" stroke="{c[2]}" stroke-width=".8"/>{barbas}</g></g>')
    if mecer:
        lz.animado = True
    lz += f'<g filter="url(#suave)">{"".join(out)}</g>'


def alas(lz, d, tipo, colores, escala=1.0, batir=False):
    """Alas a los lados de arriba: plumas, murcielago, mariposa."""
    capas = []
    for lado, k in ((1, "sd"), (-1, "si")):
        x, y, _ = lz.ct.ancla(k, d)
        if tipo == "plumas":
            gid = lz.def_(f"ala{colores[1][1:]}", f'<linearGradient id="ala{colores[1][1:]}" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="{colores[2]}"/><stop offset=".5" stop-color="{colores[1]}"/><stop offset="1" stop-color="{colores[0]}"/></linearGradient>')
            filas = []
            for n, L0, ancho, r0 in ((9, 70, 9, 0), (8, 50, 8, 5), (7, 32, 7, 9)):
                for j in range(n):
                    ang = -4 + j * (98 / (n - 1))
                    L = L0 * (1 - .28 * abs(j - n * .35) / n)
                    filas.append(f'<path transform="rotate({f(ang)}) translate(0 {-r0})" d="{pluma(L, ancho)}" fill="url(#{gid})" stroke="{colores[2]}" stroke-width=".6"/>')
            cuerpo = f'<g filter="url(#relieve)">{"".join(filas)}</g>'
            rot = -12
        elif tipo == "murcielago":
            gid = lz.def_(f"memb{colores[1][1:]}", f'<linearGradient id="memb{colores[1][1:]}" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="{colores[2]}"/><stop offset=".6" stop-color="{colores[1]}"/><stop offset="1" stop-color="{colores[0]}"/></linearGradient>')
            ala = "M0 0C8 -30 30 -58 64 -70C58 -56 60 -46 70 -40C58 -36 54 -26 60 -16C48 -16 42 -8 44 2C34 -2 24 0 18 8Z"
            nerv = "M0 0C14 -26 36 -52 64 -70M4 -2C22 -20 46 -36 70 -40M8 0C28 -10 46 -14 60 -16M12 4C24 0 34 0 44 2"
            cuerpo = f'<g filter="url(#relieve)"><path d="{ala}" fill="url(#{gid})"/></g><path d="{nerv}" fill="none" stroke="{colores[3] if len(colores) > 3 else colores[2]}" stroke-width="2.2" stroke-linecap="round"/>'
            rot = 0
        else:  # mariposa
            cuerpo = (f'<path d="M0 0C10 -40 50 -60 64 -40C70 -26 50 -10 30 -6Z" fill="{colores[1]}" stroke="{colores[2]}" stroke-width="1.6"/>'
                      f'<path d="M0 0C20 0 46 6 46 22C46 36 26 36 14 20Z" fill="{colores[0]}" stroke="{colores[2]}" stroke-width="1.6"/>'
                      f'<circle cx="40" cy="-38" r="6" fill="{colores[2]}" opacity=".8"/><circle cx="40" cy="-38" r="2.6" fill="#fff" opacity=".8"/>'
                      f'<circle cx="30" cy="20" r="4" fill="{colores[2]}" opacity=".7"/>'
                      f'<path d="M6 -6C20 -30 40 -44 56 -40M8 -2C24 -8 40 -14 50 -26M4 4C18 8 30 14 36 26" fill="none" stroke="{colores[2]}" stroke-width=".7" opacity=".7"/>')
            rot = 10
        dur = 2.4 if tipo != "mariposa" else 1.1
        anim = f'<animateTransform attributeName="transform" type="scale" values="1 1;.72 1;1 1" dur="{dur}s" repeatCount="indefinite" additive="sum"/>' if batir and tipo == "mariposa" else (
            f'<animateTransform attributeName="transform" type="rotate" values="0;-9;0" dur="{dur}s" repeatCount="indefinite" additive="sum"/>' if batir else "")
        capas.append(f'<g transform="translate({f(x - lado * 6)} {f(y + 4)}) scale({f(lado * .78 * escala)} {f(.78 * escala)}) rotate({rot})">{anim}{cuerpo}</g>')
    if batir:
        lz.animado = True
    lz.atras("".join(capas))


def tentaculos(lz, d, donde, mat=("#8a3aa0", "#4a1060", "#e0a0ff"), escala=1.0, ventosas="#f0c8ff"):
    lz.animado = True
    gid = lz.def_(f"tent{mat[0][1:]}", f'<linearGradient id="tent{mat[0][1:]}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{mat[2]}"/><stop offset=".45" stop-color="{mat[0]}"/><stop offset="1" stop-color="{mat[1]}"/></linearGradient>')
    capas = []
    for k, nombre in enumerate(donde):
        x, y, ang = lz.ct.ancla(nombre, d) if isinstance(nombre, str) else lz.ct.en_angulo(nombre, d)
        lado = 1 if k % 2 else -1
        local = []
        for i in range(48):
            t = i / 47
            rad = 26 * (1 - t) ** 1.3 + 3
            th = t * math.pi * 2.2 * lado
            local.append((lado * 6 * t * 4 + rad * math.sin(th) * t, -32 * t - rad * (1 - math.cos(th)) * t * .8))
        dd = cinta(local, 12, 1)
        vent = "".join(f'<circle cx="{f(local[i][0])}" cy="{f(local[i][1])}" r="{f(1.9 * (1 - i / 52))}" fill="{ventosas}" opacity=".8"/>' for i in range(2, 36, 3))
        capas.append(f'<g transform="translate({f(x)} {f(y)}) rotate({f(ang)}) scale({f(escala)})"><g>'
                     f'<animateTransform attributeName="transform" type="rotate" values="0;{8 * lado};0" dur="{4.5 + k * .6:.1f}s" repeatCount="indefinite"/>'
                     f'<g filter="url(#relieve)"><path d="{dd}" fill="url(#{gid})"/></g>{vent}</g></g>')
    lz.atras("".join(capas))


def serpiente(lz, d, mat, ojos="#ffd23a", vueltas=8, ancho=15, cabeza=True, lengua=True):
    """Cuerpo escamado que rodea el marco con la cabeza arriba."""
    ct = lz.ct
    c = MATERIALES[mat][1]
    gid = lz.def_(f"cuerpo{mat}", f'<linearGradient id="cuerpo{mat}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{c[0]}"/><stop offset=".35" stop-color="{c[1]}"/><stop offset=".75" stop-color="{c[2]}"/><stop offset="1" stop-color="{c[3]}"/></linearGradient>')
    pts = ct.puntos(d, 480)
    esp = [fuera(pts[(470 - i) % 480], 4 + 5 * math.sin(i / 400 * math.pi * vueltas)) for i in range(400)]
    lz += f'<g filter="url(#relieve)"><path d="{cinta(esp, ancho, 2.2)}" fill="url(#{gid})"/></g>'
    esc = []
    for i in range(4, 380, 5):
        x, y = esp[i]
        xa, ya = esp[i - 1]
        rot = math.degrees(math.atan2(y - ya, x - xa))
        w = ancho * .45 * (1 - i / 440)
        esc.append(f'<path transform="translate({f(x)} {f(y)}) rotate({f(rot)})" d="M{f(-w * .6)} {f(-w)}Q{f(w * .5)} 0 {f(-w * .6)} {f(w)}" fill="none" stroke="{c[3]}" stroke-width=".8" opacity=".7"/>')
    lz += "".join(esc)
    if cabeza:
        hx, hy = esp[0]
        lz.animado = lz.animado or lengua
        leng = ('<path d="M40 -1L50 -1L54 -4M50 -1L54 2" fill="none" stroke="#e0203a" stroke-width="1.2">'
                '<animate attributeName="opacity" values="0;1;0;0" keyTimes="0;.1;.2;1" dur="3s" repeatCount="indefinite"/></path>') if lengua else ""
        lz += (f'<g transform="translate({f(hx)} {f(hy - 2)})"><g filter="url(#relieve)">'
               f'<path d="M-8 -8C4 -14 18 -13 30 -8L40 -3L40 2L30 4C22 9 12 11 2 10C-5 9 -10 5 -10 0Z" fill="url(#{gid})"/></g>'
               f'<ellipse cx="17" cy="-4" rx="4" ry="3" fill="{ojos}"/><ellipse cx="17.5" cy="-4" rx=".9" ry="2.6" fill="#05030a"/>'
               f'<circle cx="17" cy="-4" r="6" fill="{ojos}" opacity=".35" filter="url(#halo2)"/>{leng}</g>')


# ---------------------------------------------------------------------------
# Remates (arriba / abajo)
# ---------------------------------------------------------------------------
def remate_gema(lz, d, r=9, tipo="rubi", metal="oro", talla="brillante", destello=True, halo=True):
    x, y, _ = lz.ct.ancla("arriba", d)
    if halo:
        lz += f'<circle cx="{f(x)}" cy="{f(y)}" r="{r * 2}" fill="{GEMAS[tipo][1]}" opacity=".35" filter="url(#halo)"/>'
    lz += joya(lz, x, y, r, tipo, metal, 0, talla, destello)


def corona(lz, d, mat="oro", gema_="rubi", puntas=5, alto=1.0):
    x, y, _ = lz.ct.ancla("arriba", d)
    m = lz.mat(mat)
    pts = []
    w = 34
    for i in range(puntas * 2 + 1):
        px = -w + i * (2 * w / (puntas * 2))
        py = (-24 if i % 2 else -6) * alto if i not in (0, puntas * 2) else -10 * alto
        pts.append((px, py))
    d_ = ruta([(-w + 2, 6)] + pts + [(w - 2, 6)])
    bolas = "".join(f'<circle cx="{f(px)}" cy="{f(py - 2.5)}" r="2.6" fill="{m}"/>' for i, (px, py) in enumerate(pts) if i % 2)
    joyas = "".join(gema(lz, dx, -1, r_, gema_, 0, "cabujon") for dx, r_ in ((-18, 3), (0, 4), (18, 3)))
    lz += f'<g transform="translate({f(x)} {f(y)})"><g filter="url(#relieve)"><path d="{d_}" fill="{m}"/><rect x="-33" y="-2" width="66" height="9" rx="2" fill="{m}"/>{bolas}</g>{joyas}</g>'


def escudo_heraldico(lz, d, campo=("#2a4ab0", "#c8202a"), carga="#f3cb52", mat="plata", figura="leon"):
    x, y, _ = lz.ct.ancla("arriba", d + 8)
    m = lz.mat(mat)
    fig = {"leon": '<path d="M-6 8L-4 -2L-8 -6L-4 -8L-2 -12L2 -10L6 -12L5 -6L8 -2L4 2L6 8L2 6L0 10L-2 6Z" fill="CARGA"/>',
           "flor": '<path d="M0 -12C3 -7 3 -3 0 0C-3 -3 -3 -7 0 -12ZM0 0C5 -4 10 -3 10 2C6 2 3 2 0 0ZM0 0C-5 -4 -10 -3 -10 2C-6 2 -3 2 0 0ZM-5 3H5V5H-5ZM-1.5 5H1.5L0 11Z" fill="CARGA"/>',
           "estrella": '<path d="M0 -11L3 -3H11L4.6 1.6L7 10L0 5L-7 10L-4.6 1.6L-11 -3H-3Z" fill="CARGA"/>',
           "torre": '<path d="M-7 10V-4H-9V-10H-5V-7H-2V-10H2V-7H5V-10H9V-4H7V10ZM-2 10V4A2 2 0 0 1 2 4V10Z" fill="CARGA"/>'}[figura].replace("CARGA", carga)
    lz += (f'<g transform="translate({f(x)} {f(y)})"><g filter="url(#relieve)"><path d="M-18 -18H18V2C18 14 8 20 0 24C-8 20 -18 14 -18 2Z" fill="{m}"/></g>'
           f'<path d="M-14 -14H0V21C-7 17 -14 12 -14 2Z" fill="{campo[0]}"/><path d="M0 -14H14V2C14 12 7 17 0 21Z" fill="{campo[1]}"/>'
           f'<g transform="translate(0 3)">{fig}</g></g>')


def espadas(lz, d, mat="acero_azul", pomo="oro", donde="arriba"):
    x, y, _ = lz.ct.ancla(donde, d)
    m, p = lz.mat(mat, 90), lz.mat(pomo)
    hoja_ = f'<path d="M-3 -10H3L2.4 -78L0 -86L-2.4 -78Z" fill="{m}"/><path d="M0 -12V-82" stroke="#fff" stroke-width=".6" opacity=".6"/>'
    guarda = f'<path d="M-14 -10H14L16 -6H-16Z" fill="{p}"/><rect x="-2.2" y="-6" width="4.4" height="14" fill="#4a2a18"/><circle cy="10" r="3.6" fill="{p}"/>'
    rot = 1 if donde == "arriba" else -1
    lz.atras(f'<g transform="translate({f(x)} {f(y + 34 * rot)})" filter="url(#relieve)">'
             f'<g transform="rotate({-38 * rot}) translate(0 {f(-6 * rot)})">{hoja_}{guarda}</g><g transform="rotate({38 * rot}) translate(0 {f(-6 * rot)})">{hoja_}{guarda}</g></g>')


def halo_crest(lz, d, color="#fff2b0", r=26):
    x, y, _ = lz.ct.ancla("arriba", d + 14)
    lz.animado = True
    lz += (f'<g transform="translate({f(x)} {f(y)})"><ellipse rx="{r + 6}" ry="9" fill="none" stroke="{color}" stroke-width="7" opacity=".35" filter="url(#halo)">'
           f'<animate attributeName="opacity" values=".25;.6;.25" dur="3s" repeatCount="indefinite"/></ellipse>'
           f'<ellipse rx="{r}" ry="6" fill="none" stroke="{color}" stroke-width="2.6"/><ellipse rx="{r}" ry="6" fill="none" stroke="#fff" stroke-width=".8"/></g>')


def sello_lacre(lz, d, color=("#e04050", "#a0101e", "#500008"), letra="✦", cinta_=("#c8a050", "#7a5a20")):
    x, y, _ = lz.ct.ancla("abajo", d)
    gid = lz.def_("lacre", f'<radialGradient id="lacre" cx=".4" cy=".35" r=".7"><stop offset="0" stop-color="{color[0]}"/><stop offset=".6" stop-color="{color[1]}"/><stop offset="1" stop-color="{color[2]}"/></radialGradient>')
    borde = ruta([(math.cos(a) * (15 + 1.6 * math.sin(a * 7 + 1)), math.sin(a) * (15 + 1.6 * math.sin(a * 7 + 1))) for a in [i * math.tau / 40 for i in range(40)]])
    lz += (f'<g transform="translate({f(x)} {f(y + 6)})"><path d="M-6 6L-14 30L-8 26L-4 32L0 8Z" fill="{cinta_[0]}" stroke="{cinta_[1]}" stroke-width=".7"/>'
           f'<path d="M6 6L14 30L8 26L4 32L0 8Z" fill="{cinta_[0]}" stroke="{cinta_[1]}" stroke-width=".7"/>'
           f'<g filter="url(#relieve)"><path d="{borde}" fill="url(#{gid})"/></g><circle r="10" fill="none" stroke="{color[2]}" stroke-width="1"/>'
           f'<text y="5" text-anchor="middle" font-family="Georgia,serif" font-size="14" font-weight="700" fill="{color[2]}">{letra}</text></g>')


def cinta_titulo(lz, d, colores=("#c8202a", "#7a0a14"), texto="", color_texto="#fff2c8"):
    x, y, _ = lz.ct.ancla("abajo", d + 4)
    lz += (f'<g transform="translate({f(x)} {f(y)})"><g filter="url(#relieve)"><path d="M-46 -5H-28V11H-46L-40 3Z" fill="{colores[1]}"/><path d="M46 -5H28V11H46L40 3Z" fill="{colores[1]}"/>'
           f'<path d="M-32 -10Q0 -4 32 -10V8Q0 14 -32 8Z" fill="{colores[0]}"/></g>'
           + (f'<text y="4" text-anchor="middle" font-family="Georgia,serif" font-weight="700" font-size="7" letter-spacing="1.2" fill="{color_texto}">{texto}</text>' if texto else
              f'<path d="M-16 1.5H16" stroke="{color_texto}" stroke-width="1.2" stroke-dasharray="1.5 3"/>') + "</g>")


def luna(lz, d, mat="plata", estrellas="#fff2c0", r=16):
    x, y, _ = lz.ct.ancla("arriba", d + 6)
    m = lz.mat(mat)
    lz += (f'<g transform="translate({f(x)} {f(y)})"><circle r="{r + 8}" fill="{MATERIALES[mat][1][1]}" opacity=".3" filter="url(#halo)"/>'
           f'<g filter="url(#relieve)"><path d="M2 -{r}A{r} {r} 0 1 0 2 {r}A{f(r * .66)} {r} 0 1 1 2 -{r}Z" fill="{m}"/></g>'
           + "".join(f'<path transform="translate({dx} {dy}) scale({s})" d="M0 -4L1 -1L4 0L1 1L0 4L-1 1L-4 0L-1 -1Z" fill="{estrellas}"/>' for dx, dy, s in ((12, -9, 1), (16, 4, .8), (8, 12, .7))) + "</g>")


def sol(lz, d, mat="oro", rayos=16, girar=0, cara=False):
    x, y, _ = lz.ct.ancla("arriba", d + 6)
    m = lz.mat(mat)
    rs = "".join(f'<path transform="rotate({f(i * 360 / rayos)})" d="M-3 -12Q0 {-26 if i % 2 else -20} 0 {-28 if i % 2 else -21}Q0 {-26 if i % 2 else -20} 3 -12Z" fill="{m}"/>' for i in range(rayos))
    anim = f'<animateTransform attributeName="transform" type="rotate" from="0" to="360" dur="{girar}s" repeatCount="indefinite"/>' if girar else ""
    if girar:
        lz.animado = True
    rostro = ('<circle cx="-4" cy="-2" r="1.4" fill="#7a4a08"/><circle cx="4" cy="-2" r="1.4" fill="#7a4a08"/><path d="M-4.5 4Q0 7.5 4.5 4" fill="none" stroke="#7a4a08" stroke-width="1.2"/>') if cara else ""
    lz += (f'<g transform="translate({f(x)} {f(y)})"><circle r="30" fill="{MATERIALES[mat][1][1]}" opacity=".35" filter="url(#halo)"/>'
           f'<g filter="url(#relieve)"><g>{anim}{rs}</g><circle r="12" fill="{lz.mat(mat, 300)}"/></g>{rostro}</g>')


def ojo(lz, d, iris=("#fff6a0", "#f0a020", "#a02aa0", "#2a0640"), mat="obsidiana", mirar=True):
    x, y, _ = lz.ct.ancla("arriba", d + 4)
    lz.def_(f"iris{iris[1][1:]}", f'<radialGradient id="iris{iris[1][1:]}"><stop offset="0" stop-color="{iris[0]}"/><stop offset=".35" stop-color="{iris[1]}"/><stop offset=".72" stop-color="{iris[2]}"/><stop offset="1" stop-color="{iris[3]}"/></radialGradient>')
    m = lz.mat(mat)
    mov = '<animateTransform attributeName="transform" type="translate" values="0 0;-5 1;0 0;5 -1;0 0" dur="7s" repeatCount="indefinite"/>' if mirar else ""
    parp = ('<path d="M-24 0Q-12 -15 0 -15Q12 -15 24 0Q12 15 0 15Q-12 15 -24 0Z" fill="FILL" transform="scale(1 0)">'
            '<animateTransform attributeName="transform" type="scale" values="1 0;1 0;1 1;1 0;1 0" keyTimes="0;.86;.9;.94;1" dur="5s" repeatCount="indefinite"/></path>').replace("FILL", MATERIALES[mat][1][2]) if mirar else ""
    if mirar:
        lz.animado = True
    lz += (f'<g transform="translate({f(x)} {f(y)})"><circle r="30" fill="{iris[2]}" opacity=".4" filter="url(#halo)"/>'
           f'<g filter="url(#relieve)"><path d="M-31 0Q-15 -22 0 -23Q15 -22 31 0Q15 22 0 23Q-15 22 -31 0Z" fill="{m}"/></g>'
           f'<path d="M-24 0Q-12 -15 0 -15Q12 -15 24 0Q12 15 0 15Q-12 15 -24 0Z" fill="#f6eefc"/>'
           f'<circle r="11" fill="url(#iris{iris[1][1:]})">{mov}</circle><ellipse rx="2.4" ry="9" fill="#0a0012">{mov}</ellipse>{parp}</g>')


def cuernos(lz, d, mat="obsidiana", mover=True, sep=22):
    for lado in (1, -1):
        x, y, _ = lz.ct.ancla("arriba", d - 2)
        anim = '<animateTransform attributeName="transform" type="rotate" values="0;-4;0" dur="3s" repeatCount="indefinite"/>' if mover else ""
        lz += (f'<g transform="translate({f(x + lado * sep)} {f(y)}) scale({lado} 1)"><g filter="url(#relieve)"><path d="M-6 3Q-2 -18 18 -38Q12 -16 7 4Z" fill="{lz.mat(mat, 80)}">{anim}</path></g></g>')
    if mover:
        lz.animado = True


def brujula(lz, d, mat="laton", aguja=("#c8202a", "#f2f2f2"), girar=False):
    x, y, _ = lz.ct.ancla("arriba", d + 8)
    m = lz.mat(mat)
    lz.animado = lz.animado or girar
    anim = '<animateTransform attributeName="transform" type="rotate" values="-12;10;-6;4;0;-12" dur="6s" repeatCount="indefinite"/>' if girar else ""
    lz += (f'<g transform="translate({f(x)} {f(y)})"><g filter="url(#relieve)"><circle r="20" fill="{m}"/></g><circle r="16" fill="#f2e6c8" stroke="#5a4020" stroke-width=".8"/>'
           + "".join(f'<path transform="rotate({a})" d="M0 -15L2 -2L0 0L-2 -2Z" fill="#3a2a18" opacity="{.9 if a % 90 == 0 else .4}"/>' for a in range(0, 360, 45))
           + f'<g>{anim}<path d="M0 -13L3 0L0 13L-3 0Z" fill="{aguja[1]}" stroke="#3a2a18" stroke-width=".5"/><path d="M0 -13L3 0H-3Z" fill="{aguja[0]}"/></g><circle r="1.8" fill="{m}"/>'
           + '<text y="-21.5" text-anchor="middle" font-family="Georgia,serif" font-size="6" font-weight="700" fill="#3a2a18">N</text></g>')


def libro(lz, d, tapa=("#7a1a1a", "#3a0606"), paginas="#f6ecd6", mat="oro"):
    x, y, _ = lz.ct.ancla("arriba", d + 10)
    m = lz.mat(mat)
    lz += (f'<g transform="translate({f(x)} {f(y)})"><g filter="url(#relieve)"><path d="M-30 -10Q-15 -16 0 -10Q15 -16 30 -10V12Q15 6 0 12Q-15 6 -30 12Z" fill="{tapa[0]}" stroke="{tapa[1]}" stroke-width="1"/></g>'
           f'<path d="M-27 -10Q-14 -15 -1 -9V10Q-14 4 -27 9Z" fill="{paginas}"/><path d="M27 -10Q14 -15 1 -9V10Q14 4 27 9Z" fill="{paginas}"/>'
           + "".join(f'<path d="M{s * 4} {-6 + k * 3.6}Q{s * 13} {-9 + k * 3.6} {s * 23} {-7 + k * 3.6}" fill="none" stroke="#8a7a5a" stroke-width=".5"/>' for s in (1, -1) for k in range(4))
           + f'<path d="M0 -10V12" stroke="{tapa[1]}" stroke-width="1.4"/><path d="M-30 -10Q-15 -16 0 -10Q15 -16 30 -10" fill="none" stroke="{m}" stroke-width="1.6"/></g>')


def cartas(lz, d, palos=("♠", "♥", "♦", "♣")):
    x, y, _ = lz.ct.ancla("arriba", d + 6)
    out = []
    for i, palo in enumerate(palos):
        a = -30 + i * 20
        rojo = palo in "♥♦"
        out.append(f'<g transform="rotate({a}) translate(0 -6)"><rect x="-10" y="-30" width="20" height="30" rx="2.5" fill="#fbf6ea" stroke="#5a4a38" stroke-width=".8"/>'
                   f'<text x="0" y="-11" text-anchor="middle" font-size="12" fill="{"#c0141e" if rojo else "#14141a"}">{palo}</text></g>')
    lz += f'<g transform="translate({f(x)} {f(y + 8)})" filter="url(#suave)">{"".join(out)}</g>'


def dado(lz, x, y, s=1.0, color=("#fff6e0", "#e0c080", "#5a3a10"), numero="20", rot=0):
    return (f'<g transform="translate({f(x)} {f(y)}) rotate({f(rot)}) scale({f(s)})"><path d="M0 -15L13 -7.5V7.5L0 15L-13 7.5V-7.5Z" fill="{color[0]}" stroke="{color[2]}" stroke-width="1"/>'
            f'<path d="M0 -15V-4M0 -4L13 -7.5M0 -4L-13 -7.5M0 -4L8 8M0 -4L-8 8M-8 8H8M-8 8L-13 7.5M8 8L13 7.5M-8 8L0 15M8 8L0 15" fill="none" stroke="{color[2]}" stroke-width=".8" stroke-linejoin="round"/>'
            f'<path d="M0 -4L8 8H-8Z" fill="{color[1]}" opacity=".6"/><text y="6" text-anchor="middle" font-family="Georgia,serif" font-weight="700" font-size="6.5" fill="{color[2]}">{numero}</text></g>')


def monedas(lz, d, donde="abajo", mat="oro"):
    x0, y0, _ = lz.ct.ancla(donde, d + 8)
    m = lz.mat(mat, 300)
    borde = MATERIALES[mat][1][3]
    lz += f'<g filter="url(#relieve)">' + "".join(
        f'<ellipse cx="{f(x0 + dx)}" cy="{f(y0 + dy)}" rx="{r}" ry="{f(r * .45)}" fill="{m}" stroke="{borde}" stroke-width=".7"/>'
        for dx, dy, r in ((-30, 6, 7), (-18, 10, 7.5), (-6, 13, 8), (6, 13, 8), (18, 10, 7.5), (30, 6, 7), (-24, -2, 6.5), (-11, 2, 7), (2, 4, 7.5), (14, 2, 7), (26, -2, 6.5), (-6, -6, 6.5), (8, -6, 6.5))) + "</g>"


def laud(lz, d, mat="cerezo"):
    x, y, _ = lz.ct.ancla("arriba", d + 10)
    m = lz.mat(mat, 90)
    lz += (f'<g transform="translate({f(x)} {f(y)}) rotate(-30)"><g filter="url(#relieve)"><ellipse cx="0" cy="8" rx="13" ry="15" fill="{m}"/><rect x="-2.6" y="-30" width="5.2" height="26" fill="{lz.mat("ebano", 90)}"/>'
           f'<path d="M-3.4 -30L-5 -40H5L3.4 -30Z" fill="{lz.mat("ebano")}"/></g><circle cy="6" r="4.4" fill="#1a0e06"/>'
           + "".join(f'<path d="M{dx} -38V20" stroke="#f2e6c8" stroke-width=".4"/>' for dx in (-1.6, -.5, .5, 1.6)) + "</g>")


def escarabajo(lz, d, mat="oro", alas_=("#1a6ab0", "#2ec6b4"), batir=False):
    x, y, _ = lz.ct.ancla("arriba", d + 10)
    m = lz.mat(mat)
    gid = lz.def_("escarab", f'<linearGradient id="escarab" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{alas_[1]}"/><stop offset="1" stop-color="{alas_[0]}"/></linearGradient>')
    anim = '<animateTransform attributeName="transform" type="rotate" values="0;-14;0" dur="2s" repeatCount="indefinite" additive="sum"/>' if batir else ""
    lz.animado = lz.animado or batir
    alas_txt = "".join(f'<g transform="scale({s} 1)"><g>{anim}<path d="M6 -4C20 -16 44 -16 56 -6C44 -4 30 2 8 6Z" fill="url(#{gid})" stroke="{MATERIALES[mat][1][3]}" stroke-width="1"/>'
                       f'<path d="M10 -2C24 -10 38 -10 50 -6" fill="none" stroke="{m}" stroke-width="1.4"/></g></g>' for s in (1, -1))
    lz += (f'<g transform="translate({f(x)} {f(y)})">{alas_txt}<g filter="url(#relieve)"><ellipse cy="2" rx="9" ry="12" fill="{m}"/><path d="M-7 -8Q0 -16 7 -8Q0 -6 -7 -8Z" fill="{m}"/></g>'
           f'<path d="M0 -8V13" stroke="{MATERIALES[mat][1][3]}" stroke-width="1"/><circle cy="-11" r="5" fill="#e0242c" opacity=".9"/><circle cx="-1.4" cy="-12.4" r="1.4" fill="#fff" opacity=".7"/></g>')


def matraces(lz, d, donde=("izq", "der"), liquidos=("#40e070", "#c050ff"), burbujear=True):
    out = []
    lz.animado = lz.animado or burbujear
    for k, nombre in enumerate(donde):
        x, y, a = lz.ct.ancla(nombre, d)
        liq = liquidos[k % len(liquidos)]
        burb = "".join(f'<circle cx="{dx}" cy="-4" r="{r}" fill="#fff" opacity=".8"><animate attributeName="cy" values="-4;-30" dur="{1.6 + i * .5:.1f}s" begin="{i * .4:.1f}s" repeatCount="indefinite"/>'
                       f'<animate attributeName="opacity" values=".9;0" dur="{1.6 + i * .5:.1f}s" begin="{i * .4:.1f}s" repeatCount="indefinite"/></circle>' for i, (dx, r) in enumerate(((-3, 1.4), (2, 1), (0, 1.8)))) if burbujear else ""
        out.append(f'<g transform="translate({f(x)} {f(y)}) rotate({f(a)}) translate(0 -2)"><path d="M-3.5 -30V-18L-12 -4Q-14 4 -6 4H6Q14 4 12 -4L3.5 -18V-30Z" fill="#dff2ff" fill-opacity=".35" stroke="#e8f4ff" stroke-width="1.2"/>'
                   f'<path d="M-9.5 -8L-12 -4Q-14 4 -6 4H6Q14 4 12 -4L9.5 -8Z" fill="{liq}" opacity=".85"/>{burb}<rect x="-5" y="-34" width="10" height="5" rx="1" fill="#8a5a32"/>'
                   f'<path d="M-2 -27V-19" stroke="#fff" stroke-width="1" opacity=".6"/></g>')
    lz += "".join(out)


def reloj_crest(lz, d, mat="laton", esfera="#f6ecd6", girar=True):
    x, y, _ = lz.ct.ancla("arriba", d + 10)
    m = lz.mat(mat)
    lz.animado = lz.animado or girar
    marcas = "".join(f'<path transform="rotate({i * 30})" d="M0 -15V{-12 if i % 3 else -10.5}" stroke="#2a1a0a" stroke-width="{1.4 if i % 3 == 0 else .8}"/>' for i in range(12))
    aguja = lambda L, w, dur: (f'<path d="M0 2V{-L}" stroke="#2a1a0a" stroke-width="{w}" stroke-linecap="round">'
                               + (f'<animateTransform attributeName="transform" type="rotate" from="0" to="360" dur="{dur}s" repeatCount="indefinite"/>' if girar else "") + "</path>")
    lz += (f'<g transform="translate({f(x)} {f(y)})"><g filter="url(#relieve)"><circle r="20" fill="{m}"/><circle cy="-22" r="4" fill="none" stroke="{m}" stroke-width="2.4"/></g>'
           f'<circle r="16.5" fill="{esfera}" stroke="#5a4020" stroke-width=".8"/>{marcas}{aguja(8, 2, 60)}{aguja(13, 1.1, 6)}<circle r="1.6" fill="#2a1a0a"/></g>')


def reloj_arena(lz, d, mat="oro", arena="#f0c86a"):
    x, y, _ = lz.ct.ancla("arriba", d + 12)
    m = lz.mat(mat)
    lz.animado = True
    lz += (f'<g transform="translate({f(x)} {f(y)})"><g><animateTransform attributeName="transform" type="rotate" values="0;0;180;180" keyTimes="0;.85;.95;1" dur="8s" repeatCount="indefinite"/>'
           f'<path d="M-11 -18H11Q11 -6 2 0Q11 6 11 18H-11Q-11 6 -2 0Q-11 -6 -11 -18Z" fill="#e8f4ff" fill-opacity=".3" stroke="#e8f4ff" stroke-width="1.1"/>'
           f'<path d="M-8 -14H8Q8 -7 0 -1Q-8 -7 -8 -14Z" fill="{arena}"><animate attributeName="opacity" values="1;.2;1" keyTimes="0;.85;1" dur="8s" repeatCount="indefinite"/></path>'
           f'<path d="M-9 17H9Q8 9 0 6Q-8 9 -9 17Z" fill="{arena}"><animate attributeName="opacity" values=".2;1;.2" keyTimes="0;.85;1" dur="8s" repeatCount="indefinite"/></path>'
           f'<path d="M0 -1V8" stroke="{arena}" stroke-width="1"/><g filter="url(#relieve)"><rect x="-15" y="-22" width="30" height="5" rx="1.5" fill="{m}"/><rect x="-15" y="17" width="30" height="5" rx="1.5" fill="{m}"/>'
           f'<rect x="-14" y="-17" width="2.6" height="34" fill="{m}"/><rect x="11.4" y="-17" width="2.6" height="34" fill="{m}"/></g></g></g>')


# ---------------------------------------------------------------------------
# Efectos (casi todos animados)
# ---------------------------------------------------------------------------
def aura(lz, d0, d1, color, opacidad=.35, latir=False):
    anim = f'<animate attributeName="opacity" values="{opacidad};{opacidad * .45:.2f};{opacidad}" dur="2.8s" repeatCount="indefinite"/>' if latir else ""
    if latir:
        lz.animado = True
    lz.atras(f'<path d="{lz.ct.camino((d0 + d1) / 2)}" fill="none" stroke="{color}" stroke-width="{d1 - d0}" opacity="{opacidad}" filter="url(#halo)">{anim}</path>')


def niebla(lz, d0, d1, color, opacidad=.5):
    lz.animado = True
    lz.def_("humo", '<filter id="humo" x="-20%" y="-20%" width="140%" height="140%"><feTurbulence type="fractalNoise" baseFrequency=".022" numOctaves="3" seed="11"><animate attributeName="baseFrequency" values=".022;.03;.022" dur="9s" repeatCount="indefinite"/></feTurbulence><feDisplacementMap in="SourceGraphic" scale="24"/></filter>')
    w = d1 - d0
    capas = "".join(f'<path d="{lz.ct.camino(d0 + w * t)}" fill="none" stroke="{color}" stroke-width="{f(w * .45)}" stroke-dasharray="{30 + k * 9} {18 + k * 7}" opacity="{opacidad * (1 - k * .25):.2f}">'
                    f'<animate attributeName="stroke-dashoffset" values="0;{(1 if k % 2 else -1) * 240}" dur="{14 + k * 5}s" repeatCount="indefinite"/></path>' for k, t in enumerate((.3, .55, .8)))
    lz.atras(f'<g filter="url(#humo)"><g filter="url(#halo)">{capas}</g></g>')


def llamas(lz, d, alto=18, colores=("#ffe27a", "#ff9a2a", "#ff4a1a"), paso=12):
    lz.animado = True
    lz.def_("llama", '''<filter id="llama" x="-25%" y="-25%" width="150%" height="150%">
  <feTurbulence type="fractalNoise" baseFrequency=".03 .1" numOctaves="3" seed="4" result="r"><animate attributeName="seed" values="1;2;3;4;5;6;7;8" dur="1s" repeatCount="indefinite"/></feTurbulence>
  <feDisplacementMap in="SourceGraphic" in2="r" scale="11" xChannelSelector="R" yChannelSelector="G"/></filter>''')
    pts = lz.ct.puntos(d, int(lz.ct.largo(d) / paso))
    lenguas = "".join(f'<path {en(p)} d="M-7 0Q-6 {f(-alto * .55)} 0 {f(-alto - (i * 7) % 9)}Q6 {f(-alto * .55)} 7 0Z" fill="{colores[i % 3]}">'
                      f'<animate attributeName="opacity" values=".95;.55;.95" dur="{.9 + (i % 4) * .2:.1f}s" repeatCount="indefinite"/></path>' for i, p in enumerate(pts))
    lz.atras(f'<g filter="url(#llama)">{lenguas}</g>')


def chispas(lz, d0, d1, n, color="#fff", tam=1.0):
    """Destellos de cuatro puntas que aparecen y desaparecen."""
    lz.animado = True
    rnd = random.Random(n * 7 + int(d0))
    out = []
    for i in range(n):
        p = lz.ct.en_angulo(rnd.uniform(0, 360), rnd.uniform(d0, d1))
        t = (1.4 + rnd.random() * 1.6) * tam
        out.append(f'<path transform="translate({f(p[0])} {f(p[1])})" d="M0 -{f(t * 2)}Q.5 -.5 {f(t * 2)} 0Q.5 .5 0 {f(t * 2)}Q-.5 .5 -{f(t * 2)} 0Q-.5 -.5 0 -{f(t * 2)}Z" fill="{color}" opacity="0">'
                   f'<animate attributeName="opacity" values="0;1;0" dur="{2 + rnd.random() * 1.6:.1f}s" begin="{-rnd.random() * 3:.2f}s" repeatCount="indefinite"/></path>')
    lz += "".join(out)


def particulas(lz, n, tipo="nieve", color="#fff", subir=False, zona=None):
    """Partículas que caen (o suben) por todo el lienzo: nieve, pétalos, hojas, brasas, burbujas, estrellas."""
    lz.animado = True
    rnd = random.Random(hash(tipo) % 1000 + n)
    x0, y0, w, h = -25, -25, 290, (370 if lz.ct.tipo == "personaje" else 290)
    out = []
    for i in range(n):
        x = x0 + rnd.random() * w
        dur = 4 + rnd.random() * 5
        beg = -rnd.random() * dur
        s = .6 + rnd.random() * .8
        if tipo == "nieve":
            forma_ = f'<circle r="{f(1.6 * s)}" fill="{color}" opacity=".9"/>'
        elif tipo == "petalo":
            forma_ = f'<ellipse rx="{f(3.2 * s)}" ry="{f(1.8 * s)}" fill="{color}" opacity=".9"/>'
        elif tipo == "hoja":
            forma_ = f'<path d="M0 -4C3 -2 3 2 0 4C-3 2 -3 -2 0 -4Z" fill="{color}" transform="scale({f(s * 1.2)})"/>'
        elif tipo == "brasa":
            forma_ = f'<circle r="{f(1.3 * s)}" fill="{color}"/>'
        elif tipo == "burbuja":
            forma_ = f'<circle r="{f(2.4 * s)}" fill="none" stroke="{color}" stroke-width=".8" opacity=".8"/><circle cx="-.7" cy="-.7" r=".6" fill="#fff"/>'
        else:  # estrella
            forma_ = f'<path d="M0 -3L.8 -.8L3 0L.8 .8L0 3L-.8 .8L-3 0L-.8 -.8Z" fill="{color}" transform="scale({f(s)})"/>'
        ya, yb = (y0 + h, y0) if subir else (y0, y0 + h)
        deriva = rnd.uniform(-20, 20)
        out.append(f'<g opacity="0"><animate attributeName="opacity" values="0;1;1;0" keyTimes="0;.1;.85;1" dur="{dur:.1f}s" begin="{beg:.1f}s" repeatCount="indefinite"/>'
                   f'<animateTransform attributeName="transform" type="translate" values="{f(x)} {f(ya)};{f(x + deriva)} {f(yb)}" dur="{dur:.1f}s" begin="{beg:.1f}s" repeatCount="indefinite"/>'
                   f'<g><animateTransform attributeName="transform" type="rotate" values="0;360" dur="{dur / 2:.1f}s" repeatCount="indefinite"/>{forma_}</g></g>')
    lz += "".join(out)


def orbes(lz, d, n=3, dur=9, colores=("#fff", "#ffd27a", "#ff5a1a"), r=6.5, sentido=1):
    lz.animado = True
    oid = lz.def_(f"orbe{colores[2][1:]}", f'<radialGradient id="orbe{colores[2][1:]}"><stop offset="0" stop-color="{colores[0]}"/><stop offset=".35" stop-color="{colores[1]}"/><stop offset=".7" stop-color="{colores[2]}"/><stop offset="1" stop-color="{colores[2]}" stop-opacity="0"/></radialGradient>')
    pid = lz.def_(f"pistaO{int(d * 10)}", f'<path id="pistaO{int(d * 10)}" d="{lz.ct.camino(d)}"/>')
    kp = "0;1" if sentido > 0 else "1;0"
    lz += "".join(f'<circle r="{r}" fill="url(#{oid})"><animateMotion dur="{dur}s" begin="{-k * dur / n:.2f}s" repeatCount="indefinite" keyPoints="{kp}" keyTimes="0;1" calcMode="linear"><mpath href="#{pid}"/></animateMotion>'
                  f'<animate attributeName="r" values="{r * .85:.1f};{r * 1.3:.1f};{r * .85:.1f}" dur="1.1s" repeatCount="indefinite"/></circle>' for k in range(n))


def reflejo(lz, d0, d1, dur=5):
    lz.animado = True
    lz.def_("reflejoG", '<linearGradient id="reflejoG" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".7"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>')
    mid = lz.id("aro")
    lz.def_(mid, f'<mask id="{mid}" maskUnits="userSpaceOnUse" x="-30" y="-30" width="300" height="380"><path fill-rule="evenodd" fill="#fff" d="{_par(lz, d0, d1)}"/></mask>')
    lz += (f'<g mask="url(#{mid})"><rect x="-140" y="-30" width="70" height="420" fill="url(#reflejoG)" transform="skewX(-22)">'
           f'<animate attributeName="x" values="-140;-140;400" keyTimes="0;.4;1" dur="{dur}s" repeatCount="indefinite"/></rect></g>')


def rayos(lz, d, n=4, color="#bfe8ff", largo=40):
    lz.animado = True
    rnd = random.Random(n)
    out = []
    for k in range(n):
        ang = rnd.uniform(0, 360)
        x, y, a = lz.ct.en_angulo(ang, d)
        pts = [(0, 0)]
        for s in range(1, 6):
            pts.append((rnd.uniform(-8, 8), -largo * s / 5))
        dd = "M" + "L".join(f"{f(px)} {f(py)}" for px, py in pts)
        dur = 2.2 + rnd.random() * 2
        out.append(f'<g transform="translate({f(x)} {f(y)}) rotate({f(a)})" opacity="0"><animate attributeName="opacity" values="0;0;1;.2;1;0;0" keyTimes="0;.6;.64;.68;.72;.8;1" dur="{dur:.1f}s" begin="{-k * .9:.1f}s" repeatCount="indefinite"/>'
                   f'<path d="{dd}" fill="none" stroke="{color}" stroke-width="5" opacity=".4" filter="url(#halo2)"/><path d="{dd}" fill="none" stroke="#fff" stroke-width="1.6" stroke-linejoin="bevel"/></g>')
    lz += "".join(out)


def olas(lz, d, colores=("#e8fbff", "#5ac8e8", "#1a5a9a"), n=None, mover=True):
    ct = lz.ct
    n = n or int(ct.largo(d) / 26)
    out = []
    for i, p in enumerate(ct.puntos(d, n)):
        anim = f'<animateTransform attributeName="transform" type="translate" values="0 0;0 -2.5;0 0" dur="{2.4 + (i % 4) * .3:.1f}s" repeatCount="indefinite"/>' if mover else ""
        out.append(f'<g {en(p)}><g>{anim}<path d="M-13 4C-12 -6 -2 -11 6 -8C1 -7 -1 -3 2 0C5 2 10 -1 12 -4C14 4 6 8 -2 8Z" fill="{colores[1]}" stroke="{colores[2]}" stroke-width=".8"/>'
                   f'<path d="M6 -8C1 -7 -1 -3 2 0C5 2 10 -1 12 -4" fill="none" stroke="{colores[0]}" stroke-width="1.6" stroke-linecap="round"/></g></g>')
    if mover:
        lz.animado = True
    lz += f'<g filter="url(#suave)">{"".join(out)}</g>'


def remolino(lz, d0, d1, colores, dur=14, brazos=3, sentido=1):
    """Vórtice o galaxia: brazos espirales que giran detrás del marco."""
    lz.animado = True
    cx, cy = lz.ct.centro
    out = []
    for b in range(brazos):
        pts = []
        for i in range(60):
            t = i / 59
            base = lz.ct.R if lz.ct.tipo == "perfil" else lz.ct.H / 2
            r = base + d0 + (d1 - d0) * t
            a = math.radians(b * 360 / brazos + t * 160 * sentido)
            pts.append((cx + r * math.cos(a), cy + r * math.sin(a)))
        out.append(f'<path d="{cinta(pts, 14, 1, True)}" fill="{colores[b % len(colores)]}" opacity=".55"/>')
    a, b_ = (0, 360) if sentido > 0 else (360, 0)
    lz.atras(f'<g filter="url(#halo2)"><g><animateTransform attributeName="transform" type="rotate" from="{a} {cx} {cy}" to="{b_} {cx} {cy}" dur="{dur}s" repeatCount="indefinite"/>{"".join(out)}</g></g>')


def aurora(lz, d0, d1, colores=("#5affb0", "#4ab0ff", "#d06aff")):
    lz.animado = True
    cx, cy = lz.ct.centro
    out = []
    for k, c in enumerate(colores):
        w = d1 - d0
        out.append(f'<path d="{lz.ct.camino(d0 + w * (.3 + k * .25))}" fill="none" stroke="{c}" stroke-width="{f(w * .35)}" stroke-dasharray="60 30 25 40" opacity=".55" filter="url(#halo)">'
                   f'<animate attributeName="stroke-dashoffset" values="0;{310 * (1 if k % 2 else -1)}" dur="{9 + k * 3}s" repeatCount="indefinite"/>'
                   f'<animate attributeName="opacity" values=".35;.75;.35" dur="{4 + k}s" repeatCount="indefinite"/></path>')
    lz.atras("".join(out))


def circulo_arcano(lz, d, color, puntas=7, salto=3, girar=60, grosor=1.2):
    """Polígono estrellado y círculos de sigilos alrededor del hueco."""
    ct = lz.ct
    cx, cy = ct.centro
    r = (ct.R + d) if ct.tipo == "perfil" else (ct.H / 2 + d)
    pts = [(cx + r * math.cos(math.radians(-90 + i * 360 / puntas)), cy + r * math.sin(math.radians(-90 + i * 360 / puntas))) for i in range(puntas)]
    orden = [pts[(i * salto) % puntas] for i in range(puntas)]
    anim = f'<animateTransform attributeName="transform" type="rotate" from="0 {cx} {cy}" to="360 {cx} {cy}" dur="{girar}s" repeatCount="indefinite"/>' if girar else ""
    if girar:
        lz.animado = True
    nodos = "".join(f'<circle cx="{f(x)}" cy="{f(y)}" r="3.4" fill="none" stroke="{color}" stroke-width="{grosor}"/><circle cx="{f(x)}" cy="{f(y)}" r="1.2" fill="{color}"/>' for x, y in pts)
    lz.atras(f'<g filter="url(#brillo)" opacity=".85"><g>{anim}<path d="{ruta(orden)}" fill="none" stroke="{color}" stroke-width="{grosor}"/>'
             f'<circle cx="{cx}" cy="{cy}" r="{f(r)}" fill="none" stroke="{color}" stroke-width="{grosor * .7:.1f}" stroke-dasharray="2 4"/>{nodos}</g></g>')


def panal(lz, d0, d1, mat="ambar", lineas="#6a3a06", abejas=0):
    ct = lz.ct
    w = d1 - d0
    s = w / 2.2
    out = []
    for fila in range(2):
        dmid = d0 + s * (.9 + fila * 1.5)
        L = ct.largo(dmid)
        n = int(L / (s * 1.75))
        for x, y, a in ct.puntos(dmid, n, fila * .5):
            hexa = ruta([(s * math.cos(math.radians(60 * k + 30)), s * math.sin(math.radians(60 * k + 30))) for k in range(6)])
            out.append(f'<path transform="translate({f(x)} {f(y)}) rotate({f(a)})" d="{hexa}" fill="{lz.mat(mat, 300)}" stroke="{lineas}" stroke-width="1.2"/>')
    lz += f'<g filter="url(#relieve)">{"".join(out)}</g>'
    if abejas:
        lz.animado = True
        pid = lz.def_(f"pistaA{int(d1)}", f'<path id="pistaA{int(d1)}" d="{ct.camino(d1 + 10)}"/>')
        abeja = ('<g><ellipse rx="4.4" ry="3" fill="#ffc82a" stroke="#2a1a06" stroke-width=".6"/><path d="M-1.2 -2.8V2.8M1.4 -2.6V2.6" stroke="#2a1a06" stroke-width="1.2"/>'
                 '<ellipse cx="-.5" cy="-3.8" rx="2.4" ry="1.6" fill="#e8f6ff" opacity=".8"><animate attributeName="ry" values="1.6;.4;1.6" dur=".18s" repeatCount="indefinite"/></ellipse></g>')
        lz += "".join(f'<g><animateMotion dur="{11 + k * 3}s" begin="{-k * 4}s" repeatCount="indefinite" rotate="auto"><mpath href="#{pid}"/></animateMotion>{abeja}</g>' for k in range(abejas))


def fuego_fatuo(lz, n, colores=("#e8ffe0", "#8aff6a", "#2a9a3a"), d=20):
    lz.animado = True
    oid = lz.def_(f"fatuo{colores[1][1:]}", f'<radialGradient id="fatuo{colores[1][1:]}"><stop offset="0" stop-color="{colores[0]}"/><stop offset=".4" stop-color="{colores[1]}"/><stop offset="1" stop-color="{colores[2]}" stop-opacity="0"/></radialGradient>')
    rnd = random.Random(n * 13)
    out = []
    for k in range(n):
        x, y, _ = lz.ct.en_angulo(rnd.uniform(0, 360), d + rnd.uniform(-6, 18))
        dx, dy = rnd.uniform(-10, 10), rnd.uniform(-14, -4)
        dur = 3 + rnd.random() * 3
        out.append(f'<circle cx="{f(x)}" cy="{f(y)}" r="5" fill="url(#{oid})"><animateTransform attributeName="transform" type="translate" values="0 0;{f(dx)} {f(dy)};0 0" dur="{dur:.1f}s" repeatCount="indefinite"/>'
                   f'<animate attributeName="opacity" values=".3;1;.3" dur="{dur / 2:.1f}s" repeatCount="indefinite"/></circle>')
    lz += "".join(out)


def gotas(lz, d, n, color=("#ff3040", "#8a0010"), largo=16):
    """Gotas que resbalan desde el borde inferior."""
    lz.animado = True
    rnd = random.Random(n * 5)
    out = []
    for k in range(n):
        ang = 120 + rnd.random() * 120
        x, y, _ = lz.ct.en_angulo(ang, d)
        dur = 3 + rnd.random() * 2
        out.append(f'<g transform="translate({f(x)} {f(y)})"><path d="M-2.2 0V{f(largo * .5)}Q0 {f(largo * .7)} 2.2 {f(largo * .5)}V0Z" fill="{color[1]}"/>'
                   f'<path d="M0 0C2.6 4 3.4 7 0 9C-3.4 7 -2.6 4 0 0Z" fill="{color[0]}"><animateTransform attributeName="transform" type="translate" values="0 {f(largo * .4)};0 {f(largo * 2.2)}" dur="{dur:.1f}s" begin="{-k * .8:.1f}s" repeatCount="indefinite"/>'
                   f'<animate attributeName="opacity" values="1;1;0" keyTimes="0;.8;1" dur="{dur:.1f}s" begin="{-k * .8:.1f}s" repeatCount="indefinite"/></path></g>')
    lz += "".join(out)


def fantasmas(lz, d, n=3, color="#a8fff2", dur=12):
    lz.animado = True
    pid = lz.def_(f"pistaF{int(d)}", f'<path id="pistaF{int(d)}" d="{lz.ct.camino(d)}"/>')
    g = (f'<g opacity=".8"><path d="M0 -10C6 -10 8 -4 8 2V10L5 7L2 10L-1 7L-4 10L-7 7V2C-8 -4 -6 -10 0 -10Z" fill="{color}" opacity=".75" filter="url(#halo2)"/>'
         f'<path d="M0 -10C6 -10 8 -4 8 2V10L5 7L2 10L-1 7L-4 10L-7 7V2C-8 -4 -6 -10 0 -10Z" fill="{color}" opacity=".55"/>'
         '<circle cx="-2.5" cy="-3" r="1.4" fill="#06221e"/><circle cx="2.5" cy="-3" r="1.4" fill="#06221e"/><ellipse cy="2" rx="1.4" ry="2" fill="#06221e"/></g>')
    lz += "".join(f'<g><animateMotion dur="{dur}s" begin="{-k * dur / n:.1f}s" repeatCount="indefinite"><mpath href="#{pid}"/></animateMotion>'
                  f'<animate attributeName="opacity" values=".4;1;.4" dur="3s" repeatCount="indefinite"/>{g}</g>' for k in range(n))


def notas(lz, n=5, color="#ffe08a", d=26):
    lz.animado = True
    rnd = random.Random(n * 3)
    out = []
    for k in range(n):
        x, y, _ = lz.ct.en_angulo(rnd.uniform(0, 360), d)
        dur = 4 + rnd.random() * 2
        glifo = rnd.choice(("♪", "♫", "♩", "♬"))
        out.append(f'<text x="{f(x)}" y="{f(y)}" font-size="{rnd.randint(11, 16)}" fill="{color}" text-anchor="middle" opacity="0">{glifo}'
                   f'<animateTransform attributeName="transform" type="translate" values="0 0;{rnd.randint(-8, 8)} -26" dur="{dur:.1f}s" begin="{-k * 1.1:.1f}s" repeatCount="indefinite"/>'
                   f'<animate attributeName="opacity" values="0;1;0" dur="{dur:.1f}s" begin="{-k * 1.1:.1f}s" repeatCount="indefinite"/></text>')
    lz += f'<g filter="url(#suave)">{"".join(out)}</g>'


def estrellas_fijas(lz, d0, d1, n, color="#fff6d0", semilla=1):
    rnd = random.Random(semilla)
    out = []
    for _ in range(n):
        x, y, _ = lz.ct.en_angulo(rnd.uniform(0, 360), rnd.uniform(d0, d1))
        s = rnd.uniform(.5, 1.2)
        out.append(f'<path transform="translate({f(x)} {f(y)}) scale({f(s)})" d="M0 -3.4L.9 -.9L3.4 0L.9 .9L0 3.4L-.9 .9L-3.4 0L-.9 -.9Z" fill="{color}"/>')
    lz += "".join(out)


def cristales(lz, d, n, mat="amatista", largo=(14, 30), semilla=3, desfase=0.0, ancho=5.5):
    """Racimos de cristales que brotan hacia fuera del borde."""
    rnd = random.Random(semilla)
    m = MATERIALES[mat][1]
    out = []
    for x, y, a in lz.ct.puntos(d, n, desfase):
        for k in range(rnd.choice((2, 3))):
            L = rnd.uniform(*largo)
            w = ancho * rnd.uniform(.7, 1.15)
            rot = a + rnd.uniform(-28, 28)
            out.append(f'<g transform="translate({f(x)} {f(y)}) rotate({f(rot)})"><path d="M{f(-w)} 0L{f(-w)} {f(-L * .75)}L0 {f(-L)}L{f(w)} {f(-L * .75)}L{f(w)} 0Z" fill="{lz.mat(mat, 90)}" stroke="{m[3]}" stroke-width=".7"/>'
                       f'<path d="M0 0V{f(-L)}M{f(-w)} {f(-L * .75)}L0 {f(-L * .6)}L{f(w)} {f(-L * .75)}" fill="none" stroke="{m[0]}" stroke-width=".6" opacity=".7"/>'
                       f'<path d="M{f(-w * .6)} {f(-L * .2)}L{f(-w * .6)} {f(-L * .65)}L{f(-w * .15)} {f(-L * .8)}V{f(-L * .25)}Z" fill="#fff" opacity=".35"/></g>')
    lz += f'<g filter="url(#suave)">{"".join(out)}</g>'


def nautilus(lz, d, mat="nacar", rayas="#c46a3a", donde="arriba", escala=1.0):
    x, y, _ = lz.ct.ancla(donde, d + 14)
    pts = []
    for i in range(140):
        t = i / 139 * math.tau * 2.2
        r = 2.2 * math.exp(.19 * t)
        pts.append((r * math.cos(t), r * math.sin(t)))
    casco = "M0 0" + "".join(f"L{f(px)} {f(py)}" for px, py in pts) + "Z"
    tabiques = "".join(f'<path d="M{f(pts[i][0] * .35)} {f(pts[i][1] * .35)}L{f(pts[i][0])} {f(pts[i][1])}" stroke="{rayas}" stroke-width="1.6" opacity=".75"/>' for i in range(40, 140, 9))
    lz += (f'<g transform="translate({f(x)} {f(y)}) scale({f(escala)}) rotate(-20)"><g filter="url(#relieve)"><path d="{casco}" fill="{lz.mat(mat)}"/></g>{tabiques}'
           f'<path d="{casco}" fill="none" stroke="{MATERIALES[mat][1][3]}" stroke-width=".9"/></g>')
