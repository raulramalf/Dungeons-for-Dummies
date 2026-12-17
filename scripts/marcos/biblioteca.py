"""Piezas para componer marcos de la lotería, tanto redondos (perfil) como
rectangulares (personaje). Cada pieza dibuja sobre un «contorno», que sabe
recorrer su borde a cualquier distancia del hueco de la imagen.

Lienzos:
- redondo: viewBox -30 -30 300 300, hueco circular de radio 80 centrado en (120, 120)
- rectangular: viewBox -30 -30 300 380, hueco de 160 × 220 en (40, 50), esquinas de radio 10
"""
import math

from generar_prueba import cinta, f, gema, pluma, tentaculo_local

C = 120


# ---------------------------------------------------------------------------
# Contornos
# ---------------------------------------------------------------------------
class Redondo:
    tipo = "perfil"
    vista = "-30 -30 300 300"
    ancho, alto = 300, 300
    R = 80

    def camino(self, d):
        r = self.R + d
        return f"M{f(C)} {f(C - r)}a{f(r)} {f(r)} 0 1 1 0 {f(2 * r)}a{f(r)} {f(r)} 0 1 1 0 {f(-2 * r)}Z"

    def puntos(self, d, n):
        r = self.R + d
        out = []
        for i in range(n):
            a = 360 * i / n
            ra = math.radians(a - 90)
            out.append((C + r * math.cos(ra), C + r * math.sin(ra), a))
        return out

    def ancla(self, nombre, d):
        ang = {"arriba": 0, "sd": 45, "der": 90, "id": 135, "abajo": 180, "ii": 225, "izq": 270, "si": 315}[nombre]
        r = self.R + d
        ra = math.radians(ang - 90)
        return C + r * math.cos(ra), C + r * math.sin(ra), ang

    def caja(self, d):
        r = self.R + d
        return C - r, C - r, 2 * r, 2 * r

    def giro(self, dur, sentido=1):
        """Animación que hace girar algo alrededor del hueco."""
        a, b = (0, 360) if sentido > 0 else (360, 0)
        return f'<animateTransform attributeName="transform" type="rotate" from="{a} {C} {C}" to="{b} {C} {C}" dur="{dur}s" repeatCount="indefinite"/>'


class Rectangular:
    tipo = "personaje"
    vista = "-30 -30 300 380"
    ancho, alto = 300, 380
    X, Y, W, H, RR = 40, 50, 160, 220, 10

    def _dims(self, d):
        return self.X - d, self.Y - d, self.W + 2 * d, self.H + 2 * d, self.RR + d

    def camino(self, d):
        x, y, w, h, r = self._dims(d)
        return (f"M{f(x + w / 2)} {f(y)}H{f(x + w - r)}A{f(r)} {f(r)} 0 0 1 {f(x + w)} {f(y + r)}V{f(y + h - r)}"
                f"A{f(r)} {f(r)} 0 0 1 {f(x + w - r)} {f(y + h)}H{f(x + r)}A{f(r)} {f(r)} 0 0 1 {f(x)} {f(y + h - r)}"
                f"V{f(y + r)}A{f(r)} {f(r)} 0 0 1 {f(x + r)} {f(y)}Z")

    def puntos(self, d, n):
        x, y, w, h, r = self._dims(d)
        tramos = [("l", x + w / 2, y, x + w - r, y), ("a", x + w - r, y + r, -90, 0),
                  ("l", x + w, y + r, x + w, y + h - r), ("a", x + w - r, y + h - r, 0, 90),
                  ("l", x + w - r, y + h, x + r, y + h), ("a", x + r, y + h - r, 90, 180),
                  ("l", x, y + h - r, x, y + r), ("a", x + r, y + r, 180, 270),
                  ("l", x + r, y, x + w / 2, y)]
        largos = [math.hypot(t[3] - t[1], t[4] - t[2]) if t[0] == "l" else math.radians(90) * r for t in tramos]
        total = sum(largos)
        out = []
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
                    out.append((px, py, ang))
                    break
                s -= L
        return out

    def ancla(self, nombre, d):
        x, y, w, h, r = self._dims(d)
        k = (1 - 1 / math.sqrt(2)) * r  # punto medio del arco de la esquina
        return {"arriba": (x + w / 2, y, 0), "abajo": (x + w / 2, y + h, 180),
                "izq": (x, y + h / 2, 270), "der": (x + w, y + h / 2, 90),
                "si": (x + k, y + k, 315), "sd": (x + w - k, y + k, 45),
                "ii": (x + k, y + h - k, 225), "id": (x + w - k, y + h - k, 135)}[nombre]

    def caja(self, d):
        x, y, w, h, _ = self._dims(d)
        return x, y, w, h

    def giro(self, dur, sentido=1):
        return None  # en el rectángulo se usa startOffset / animateMotion


def fuera(p, dist):
    x, y, ang = p
    a = math.radians(ang)
    return x + math.sin(a) * dist, y - math.cos(a) * dist


def en(p, extra=0, escala=None):
    x, y, ang = p
    e = f" scale({escala})" if escala else ""
    return f'transform="translate({f(x)} {f(y)}) rotate({f(ang + extra)}){e}"'


# ---------------------------------------------------------------------------
# Paletas: metal (claro, medio, oscuro, brillo), gema (claro, medio, oscuro),
# hoja, acento y color de luz del relieve
# ---------------------------------------------------------------------------
PALETAS = {
    # común (verde)
    "jade": dict(metal=("#e6fff0", "#6fcf94", "#1d5a34", "#ffffff"), gema=("#eaffea", "#4fb06a", "#14502a"), hoja=("#1f6b2c", "#4fb06a", "#b6f0b0"), acento="#9be8b0", luz="#f0fff4"),
    "bronce": dict(metal=("#ffe2b0", "#b8834a", "#4a2c12", "#fff4dc"), gema=("#eaffea", "#4fb06a", "#14502a"), hoja=("#1f6b2c", "#4fb06a", "#b6f0b0"), acento="#c8955a", luz="#ffeccc"),
    "musgo": dict(metal=("#d6ecc2", "#6e8f4a", "#24361a", "#f4ffe8"), gema=("#eaffea", "#5ac07a", "#14502a"), hoja=("#24501e", "#5f9a3e", "#b9e09a"), acento="#a8d08a", luz="#f4ffe8"),
    "madera": dict(metal=("#a87a4c", "#5a3a22", "#2a180c", "#e8c49a"), gema=("#eaffea", "#4fb06a", "#14502a"), hoja=("#1f6b2c", "#4fb06a", "#b6f0b0"), acento="#c8955a", luz="#ffeccc"),
    "esmeralda": dict(metal=("#f0fff4", "#9ad8b0", "#2e6a48", "#ffffff"), gema=("#f0fff0", "#2fc070", "#0a4a24"), hoja=("#1f6b2c", "#4fb06a", "#b6f0b0"), acento="#7fe0a0", luz="#f0fff4"),
    # raro (azul)
    "plata": dict(metal=("#ffffff", "#9fb8e6", "#2a4478", "#ffffff"), gema=("#e0f2ff", "#3b8be8", "#0b2a6e"), hoja=("#1a3a78", "#4a7ad0", "#bcd6ff"), acento="#cfe0ff", luz="#eef6ff"),
    "zafiro": dict(metal=("#dbe8ff", "#4d78c8", "#0e2550", "#f4f8ff"), gema=("#e0f2ff", "#2a6ae0", "#081e5a"), hoja=("#1a3a78", "#4a7ad0", "#bcd6ff"), acento="#8fc4ff", luz="#e8f2ff"),
    "acero": dict(metal=("#eef2f8", "#8a9ab4", "#2a3448", "#ffffff"), gema=("#e0f2ff", "#3b8be8", "#0b2a6e"), hoja=("#1a3a78", "#4a7ad0", "#bcd6ff"), acento="#a8c8ff", luz="#f4f8ff"),
    "hielo": dict(metal=("#ffffff", "#bfe4ff", "#3a78c8", "#ffffff"), gema=("#f0faff", "#6fc4ff", "#1050a8"), hoja=("#1b4fa8", "#6fb8ff", "#f2fbff"), acento="#e6f6ff", luz="#f4fbff"),
    "cobalto": dict(metal=("#c8d8ff", "#3a5ab0", "#0a1640", "#e8eeff"), gema=("#e0f2ff", "#3b8be8", "#0b2a6e"), hoja=("#1a3a78", "#4a7ad0", "#bcd6ff"), acento="#7fa8ff", luz="#e8eeff"),
    # épico (morado)
    "amatista": dict(metal=("#f3e6ff", "#a070e8", "#3a0f80", "#ffffff"), gema=("#f3e6ff", "#a070e8", "#3a0f80"), hoja=("#3a1060", "#8a4ad0", "#e0c8ff"), acento="#d9a8ff", luz="#f2e2ff"),
    "obsidiana": dict(metal=("#c8a8e8", "#4a2a6a", "#12041f", "#e8d8ff"), gema=("#f0dcff", "#a070e8", "#3a0f80"), hoja=("#2a0a48", "#6a3aa0", "#c8a0f0"), acento="#c79bff", luz="#efe0ff"),
    "arcano": dict(metal=("#d9c2f5", "#7a52b0", "#2a1048", "#ffffff"), gema=("#fff6d8", "#e0a0ff", "#5a1fa0"), hoja=("#3a1060", "#8a4ad0", "#e0c8ff"), acento="#e6c8ff", luz="#f2e2ff"),
    "lavanda": dict(metal=("#ffffff", "#c8b0f0", "#5a3a90", "#ffffff"), gema=("#f3e6ff", "#a070e8", "#3a0f80"), hoja=("#3a1060", "#8a4ad0", "#e0c8ff"), acento="#e6d8ff", luz="#f8f0ff"),
    # legendario (dorado)
    "oro": dict(metal=("#fff4c2", "#e0a92e", "#6b4508", "#ffffff"), gema=("#ffd0d0", "#e0444c", "#6a0010"), hoja=("#7a4e08", "#e2b13e", "#fff0b0"), acento="#ffe08a", luz="#fff6d8"),
    "oro_viejo": dict(metal=("#f6e2a0", "#b8862a", "#4a2c04", "#fff8e0"), gema=("#d8ffe4", "#3ac070", "#0a4a24"), hoja=("#6a4206", "#c8962e", "#f6dc90"), acento="#f1c74e", luz="#fff4d0"),
    "oro_blanco": dict(metal=("#ffffff", "#f0d890", "#8a6a20", "#ffffff"), gema=("#e0f2ff", "#3b8be8", "#0b2a6e"), hoja=("#8a6a20", "#f0d890", "#ffffff"), acento="#fff4c2", luz="#fffaf0"),
    "laton": dict(metal=("#fff0b8", "#c89a3a", "#5a3a08", "#ffffff"), gema=("#f3e6ff", "#a070e8", "#3a0f80"), hoja=("#7a4e08", "#e2b13e", "#fff0b0"), acento="#ffe08a", luz="#fff6d8"),
    # ultrararo (rojo)
    "rubi": dict(metal=("#ffd0c8", "#d0302a", "#3a0606", "#ffffff"), gema=("#ffd0c8", "#e0242c", "#5a0008"), hoja=("#5a0a06", "#d0302a", "#ffb0a0"), acento="#ffb46a", luz="#ffd8c8"),
    "infierno": dict(metal=("#5a1410", "#2a0404", "#0e0202", "#ff9a6a"), gema=("#ffd0c8", "#e0242c", "#5a0008"), hoja=("#7a0a06", "#e0301e", "#ffd27a"), acento="#ffb46a", luz="#ffd8c0"),
    "sangre": dict(metal=("#e8a0a0", "#8a1018", "#2a0206", "#ffe0e0"), gema=("#ffe0e0", "#c0101c", "#400006"), hoja=("#4a0408", "#a0141c", "#ff8a8a"), acento="#ff8a8a", luz="#ffe0e0"),
    "carmesi": dict(metal=("#ffc0b0", "#e0402a", "#5a0a06", "#ffffff"), gema=("#fff0c8", "#ff8a2a", "#8a2a00"), hoja=("#7a0a06", "#e0301e", "#ffd27a"), acento="#ffd27a", luz="#ffe0c8"),
}


# ---------------------------------------------------------------------------
# Lienzo: reúne defs (sin repetir) y capas
# ---------------------------------------------------------------------------
class Lienzo:
    def __init__(self, contorno, paleta):
        self.ct = contorno
        self.pal = PALETAS[paleta]
        self.defs = {}
        self.capas = []
        self.animado = False
        m = self.pal["metal"]
        self.def_("relieve", f'''<filter id="relieve" x="-15%" y="-15%" width="130%" height="130%" color-interpolation-filters="sRGB">
  <feGaussianBlur in="SourceAlpha" stdDeviation="1.4" result="b"/>
  <feSpecularLighting in="b" surfaceScale="3.2" specularConstant="1.05" specularExponent="24" lighting-color="{self.pal["luz"]}" result="s"><feDistantLight azimuth="225" elevation="48"/></feSpecularLighting>
  <feComposite in="s" in2="SourceAlpha" operator="in" result="s2"/>
  <feComposite in="SourceGraphic" in2="s2" operator="arithmetic" k2="1" k3=".75" result="lit"/>
  <feGaussianBlur in="SourceAlpha" stdDeviation="2.2" result="sb"/><feOffset in="sb" dy="2.2" result="so"/>
  <feFlood flood-color="#000" flood-opacity=".65"/><feComposite in2="so" operator="in" result="sombra"/>
  <feMerge><feMergeNode in="sombra"/><feMergeNode in="lit"/></feMerge>
</filter>''')
        self.def_("halo", '<filter id="halo" x="-40%" y="-40%" width="180%" height="180%"><feGaussianBlur stdDeviation="4"/></filter>')
        self.def_("halo2", '<filter id="halo2" x="-40%" y="-40%" width="180%" height="180%"><feGaussianBlur stdDeviation="1.6"/></filter>')
        self.def_("metal", f'<linearGradient id="metal" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{m[3]}"/><stop offset=".22" stop-color="{m[1]}"/><stop offset=".5" stop-color="{m[2]}"/><stop offset=".75" stop-color="{m[0]}"/><stop offset="1" stop-color="{m[2]}"/></linearGradient>')
        self.def_("metalR", f'<radialGradient id="metalR" cx=".35" cy=".3" r=".9"><stop offset="0" stop-color="{m[3]}"/><stop offset=".5" stop-color="{m[1]}"/><stop offset="1" stop-color="{m[2]}"/></radialGradient>')
        g = self.pal["gema"]
        self.def_("gema", f'<radialGradient id="gema" cx=".4" cy=".35" r=".75"><stop offset="0" stop-color="#fff"/><stop offset=".4" stop-color="{g[1]}"/><stop offset="1" stop-color="{g[2]}"/></radialGradient>')
        h = self.pal["hoja"]
        self.def_("hoja", f'<linearGradient id="hoja" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="{h[0]}"/><stop offset=".55" stop-color="{h[1]}"/><stop offset="1" stop-color="{h[2]}"/></linearGradient>')
        x, y, w, hh = contorno.caja(1)
        hueco = (f'<circle cx="{C}" cy="{C}" r="{contorno.R + 1}" fill="#000"/>' if contorno.tipo == "perfil"
                 else f'<path d="{contorno.camino(-1)}" fill="#000"/>')
        self.def_("hueco", f'<mask id="hueco"><rect x="-30" y="-30" width="300" height="400" fill="#fff"/>{hueco}</mask>')

    def def_(self, clave, texto):
        self.defs.setdefault(clave, texto)

    def __iadd__(self, capa):
        self.capas.append(capa)
        return self

    def svg(self, titulo):
        ct = self.ct
        cuerpo = "\n".join(self.capas)
        return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{ct.vista}" width="{ct.ancho}" height="{ct.alto}" role="img" aria-label="{titulo}">\n'
                f'<title>{titulo}</title>\n<defs>{"".join(self.defs.values())}</defs>\n{cuerpo}\n</svg>\n')


def banda(lz, d0, d1, relleno, extra=""):
    ct = lz.ct
    return f'<path fill-rule="evenodd" fill="{relleno}" {extra} d="{ct.camino(d1)}{ct.camino(d0)}"/>'


def linea(lz, d, ancho, color, extra=""):
    return f'<path d="{lz.ct.camino(d)}" fill="none" stroke="{color}" stroke-width="{f(ancho)}" {extra}/>'


# ---------------------------------------------------------------------------
# Bandas
# ---------------------------------------------------------------------------
def metal(lz, d0, d1, estilo="liso"):
    lz += f'<g filter="url(#relieve)">{banda(lz, d0, d1, "url(#metal)")}</g>'
    m = lz.pal["metal"]
    if estilo == "cuentas":
        n = int(len_(lz, (d0 + d1) / 2) / 7.5)
        lz += "".join(f'<circle cx="{f(x)}" cy="{f(y)}" r="{f((d1 - d0) * .2)}" fill="url(#metalR)" stroke="{m[2]}" stroke-width=".4"/>' for x, y, _ in lz.ct.puntos((d0 + d1) / 2, n))
    elif estilo == "estriado":
        n = int(len_(lz, (d0 + d1) / 2) / 4)
        lz += "".join(f'<path {en(p)} d="M0 {f(-(d1 - d0) * .38)}V{f((d1 - d0) * .38)}" stroke="{m[2]}" stroke-opacity=".55" stroke-width=".9"/>' for p in lz.ct.puntos((d0 + d1) / 2, n))
    elif estilo == "martillado":
        lz.def_("martillado", '<filter id="martillado" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".35" numOctaves="2" seed="3"/><feColorMatrix values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 1.6 -.75"/><feComposite in2="SourceGraphic" operator="in"/></filter>')
        lz += f'<g filter="url(#martillado)" opacity=".55">{banda(lz, d0, d1, "#000")}</g>'
    elif estilo == "madera":
        lz.def_("vetas", '<filter id="vetas" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".9 .04" numOctaves="3" seed="7"/><feColorMatrix values="0 0 0 0 .1  0 0 0 0 .06  0 0 0 0 .03  0 0 0 .6 0"/><feComposite in2="SourceGraphic" operator="in"/></filter>')
        lz += f'<g filter="url(#vetas)">{banda(lz, d0 + 1, d1 - 1, "#000")}</g>'
    lz += linea(lz, d0 + .6, 1.2, m[0], 'opacity=".8"') + linea(lz, d1 - .6, 1.2, m[0], 'opacity=".6"')


def len_(lz, d):
    pts = lz.ct.puntos(d, 200)
    return sum(math.hypot(pts[i][0] - pts[i - 1][0], pts[i][1] - pts[i - 1][1]) for i in range(len(pts)))


def canal(lz, d0, d1, color=None):
    lz += banda(lz, d0, d1, color or lz.pal["metal"][2], 'opacity=".95"')
    lz += banda(lz, d0, d1, "#000", 'opacity=".45"')


def trenzado(lz, d, amp=4, vueltas=None):
    n = 420
    L = len_(lz, d)
    vueltas = vueltas or int(L / 16)
    pts = lz.ct.puntos(d, n)
    m = lz.pal["metal"]
    for fase, color in ((0, m[0]), (math.pi, m[1])):
        q = [fuera(p, amp * math.sin(i / n * math.pi * 2 * vueltas + fase)) for i, p in enumerate(pts)]
        dd = "M" + "L".join(f"{f(x)} {f(y)}" for x, y in q) + "Z"
        lz += f'<path d="{dd}" fill="none" stroke="#050210" stroke-width="{f(amp + .6)}"/><path d="{dd}" fill="none" stroke="{color}" stroke-width="{f(amp * .55)}"/>'


RUNAS = "ᚠᚢᚦᚨᚱᚲ ✦ ᚷᚹᚺᚾᛁᛃ ✦ ᛇᛈᛉᛊᛏᛒ ✦ ᛖᛗᛚᛜᛞᛟ ✦ "


def runas(lz, d, animado=False, color=None, tam=8, dur=24, sentido=1, brillo=False):
    pid = f"pista{int(d * 10)}"
    lz.def_(pid, f'<path id="{pid}" d="{lz.ct.camino(d)}"/>')
    texto = RUNAS * (3 if lz.ct.tipo == "perfil" else 4)
    color = color or lz.pal["acento"]
    anim_off = ""
    giro = ""
    if animado:
        lz.animado = True
        g = lz.ct.giro(dur, sentido)
        if g:
            giro = g
        else:
            anim_off = f'<animate attributeName="startOffset" from="0" to="{-200 * sentido}" dur="{dur / 2}s" repeatCount="indefinite"/>'
    pulso = '<animate attributeName="opacity" values="1;.5;1" dur="2.4s" repeatCount="indefinite"/>' if animado else ""
    halo = f' filter="url(#halo2)"' if brillo else ""
    capa = (f'<text font-family="Georgia,serif" font-size="{tam}" font-weight="700" letter-spacing="2.6" fill="{color}" dy="{f(tam * .35)}">'
            f'<textPath href="#{pid}">{texto}{anim_off}</textPath>{pulso}</text>')
    if brillo:
        capa = f'<g opacity=".7"{halo}>{capa}</g>{capa}'
    lz += f"<g>{giro}{capa}</g>"


def grabado(lz, d, color=None):
    glifos = ["M-3 4L0 -4L3 4M-2 1H2", "M-3 -4V4M-3 0L3 -4M-3 0L3 4", "M0 -4V4M-3 -1L3 1", "M-3 4V-4L3 4V-4", "M0 -4L3 0L0 4L-3 0Z"]
    pts = lz.ct.puntos(d, int(len_(lz, d) / 11))
    color = color or lz.pal["acento"]
    lz += "".join(f'<path {en(p)} d="{glifos[i % len(glifos)]}" fill="none" stroke="{color}" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>' for i, p in enumerate(pts))


# ---------------------------------------------------------------------------
# Adornos del borde
# ---------------------------------------------------------------------------
def hoja_en(x, y, ang, largo, ancho, nervio):
    return (f'<g transform="translate({f(x)} {f(y)}) rotate({f(ang)})">'
            f'<path d="M0 0C{f(ancho)} {f(-largo * .25)} {f(ancho * .7)} {f(-largo * .8)} 0 {f(-largo)}C{f(-ancho * .7)} {f(-largo * .8)} {f(-ancho)} {f(-largo * .25)} 0 0Z" fill="url(#hoja)" stroke="#000" stroke-opacity=".45" stroke-width=".7"/>'
            f'<path d="M0 -1Q{f(ancho * .15)} {f(-largo * .5)} 0 {f(-largo * .92)}" fill="none" stroke="{nervio}" stroke-width=".8"/></g>')


def hiedra(lz, d, densidad=1.0):
    n = 420
    pts = lz.ct.puntos(d, n)
    L = len_(lz, d)
    ondas = int(L / 34)
    q = [fuera(p, 5 * math.sin(i / n * math.pi * 2 * ondas)) for i, p in enumerate(pts)]
    dd = "M" + "L".join(f"{f(x)} {f(y)}" for x, y in q) + "Z"
    h = lz.pal["hoja"]
    lz += f'<path d="{dd}" fill="none" stroke="#10260c" stroke-width="4.2"/><path d="{dd}" fill="none" stroke="{h[0]}" stroke-width="2.4"/>'
    paso = max(6, int(n / (L / 15 * densidad)))
    hojas = []
    for k, i in enumerate(range(0, n, paso)):
        x, y = q[i]
        hojas.append(hoja_en(x, y, pts[i][2] + (65 if k % 2 else -65), 14 - (k % 3) * 2, 6, h[0]))
    lz += "".join(hojas)


def laurel(lz, d, tam=18):
    """Dos ramas de laurel que suben desde abajo y se juntan arriba."""
    pts = lz.ct.puntos(d, 360)
    n = len(pts)
    hojas = []
    for lado in (1, -1):
        for k in range(15):
            t = .06 + k * .029
            i = int(n * (.5 + lado * (.5 - t))) % n  # desde abajo (0.5) hacia arriba
            x, y, ang = pts[i]
            if lado < 0:
                ang += 180
            tm = tam - k * .45
            hojas.append(hoja_en(x, y, ang + lado * 55 - 90 * (lado < 0) * 0, tm, 6.5, lz.pal["hoja"][0]))
            x2, y2 = fuera(pts[i], 0)
            hojas.append(hoja_en(x2, y2, ang + lado * 125, tm * .9, 6, lz.pal["hoja"][0]))
    lz += f'<g filter="url(#relieve)">{"".join(hojas)}</g>'


def esquirlas(lz, d, largo=26, zona="arriba", color="hielo", n=None):
    m = lz.pal["metal"]
    pal = {"hielo": ("#1b4fa8", "#6fb8ff", "#f2fbff"), "cristal": lz.pal["gema"][::-1], "metal": (m[2], m[1], m[3])}.get(color, lz.pal["gema"][::-1])
    lz.def_(f"esq{color}", f'<linearGradient id="esq{color}" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="{pal[0]}" stop-opacity=".95"/><stop offset=".5" stop-color="{pal[1]}" stop-opacity=".9"/><stop offset="1" stop-color="{pal[2]}"/></linearGradient>')
    pts = lz.ct.puntos(d, n or int(len_(lz, d) / 9))
    es = []
    for i, p in enumerate(pts):
        x, y, ang = p
        a = math.radians(ang)
        arriba = math.cos(a) if lz.ct.tipo == "perfil" else (1 if abs(((ang + 180) % 360) - 180) < 30 else 0)
        if zona == "arriba" and arriba < .1:
            continue
        if zona == "esquinas" and lz.ct.tipo == "personaje" and all(math.hypot(x - ax, y - ay) > 30 for ax, ay, _ in (lz.ct.ancla(k, d) for k in ("si", "sd", "ii", "id"))):
            continue
        if zona == "esquinas" and lz.ct.tipo == "perfil" and abs(math.sin(2 * a)) < .55:
            continue
        L = largo * (.7 + .5 * max(arriba, 0) ** 2 if zona != "todo" else 1) * (1 + .2 * math.sin(i * 2.3))
        w = 4.5 + (i % 3)
        es.append(f'<g {en(p, math.sin(i * 1.7) * 7)}><path d="M{-w} 2L{f(-w * .45)} {f(-L * .8)}L0 {f(-L)}L{f(w * .4)} {f(-L * .72)}L{w} 2Z" fill="url(#esq{color})"/>'
                  f'<path d="M0 {f(-L)}L{f(-w * .15)} 2" stroke="#fff" stroke-opacity=".55" stroke-width=".7"/></g>')
    lz += f'<g filter="url(#relieve)">{"".join(es)}</g>'


def espinas(lz, d, largo=11, n=None, color=None):
    pts = lz.ct.puntos(d, n or int(len_(lz, d) / 10))
    c = color or lz.pal["metal"][2]
    es = "".join(f'<path {en(p, 22 if i % 2 else -22)} d="M-3 1Q-.6 {f(-largo * .45)} 0 {f(-largo * (1 + (i % 3) * .15))}Q.6 {f(-largo * .45)} 3 1Z" fill="{c}"/>' for i, p in enumerate(pts))
    lz += f'<g filter="url(#relieve)">{es}</g>'


def espinas_trenzadas(lz, d, amp=6):
    pts = lz.ct.puntos(d, 420)
    L = len_(lz, d)
    for fase, g in ((0, 6.5), (2.1, 5.5), (4.2, 5)):
        q = [fuera(p, amp * math.sin(i / 420 * math.pi * 2 * int(L / 40) + fase)) for i, p in enumerate(pts)]
        dd = "M" + "L".join(f"{f(x)} {f(y)}" for x, y in q) + "Z"
        lz += f'<g filter="url(#relieve)"><path d="{dd}" fill="none" stroke="url(#metal)" stroke-width="{g}"/></g>'
    espinas(lz, d + amp, 10)


def llamas(lz, d, alto=18, n=None):
    lz.animado = True
    lz.def_("llama", '''<filter id="llama" x="-25%" y="-25%" width="150%" height="150%">
  <feTurbulence type="fractalNoise" baseFrequency=".03 .1" numOctaves="3" seed="4" result="r"><animate attributeName="seed" values="1;2;3;4;5;6;7;8" dur="1s" repeatCount="indefinite"/></feTurbulence>
  <feDisplacementMap in="SourceGraphic" in2="r" scale="12" xChannelSelector="R" yChannelSelector="G"/></filter>''')
    pts = lz.ct.puntos(d, n or int(len_(lz, d) / 12))
    lenguas = "".join(f'<path {en(p)} d="M-7 0Q-6 {f(-alto * .55)} 0 {f(-alto - (i * 7) % 9)}Q6 {f(-alto * .55)} 7 0Z" fill="{"#ffb02a" if i % 2 else "#ff6a1a"}">'
                      f'<animate attributeName="opacity" values=".95;.5;.95" dur="{.9 + (i % 4) * .2:.1f}s" repeatCount="indefinite"/></path>' for i, p in enumerate(pts))
    lz += f'<g filter="url(#llama)">{lenguas}</g>'


def escamas(lz, d, animado=False):
    lz.def_("escG", f'<linearGradient id="escG" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{lz.pal["metal"][0]}"/><stop offset=".4" stop-color="{lz.pal["metal"][1]}"/><stop offset="1" stop-color="{lz.pal["metal"][2]}"/></linearGradient>')
    pts = lz.ct.puntos(d, int(len_(lz, d) / 9.5))
    n = len(pts)
    out = []
    for i, p in enumerate(pts):
        anim = (f'<animate attributeName="opacity" values="1;.55;1" dur="2.4s" begin="{-i * 2.4 / n:.2f}s" repeatCount="indefinite"/>' if animado else "")
        out.append(f'<path {en(p)} d="M-6 -4Q0 -9 6 -4Q5 3 0 7Q-5 3 -6 -4Z" fill="url(#escG)">{anim}</path>')
    if animado:
        lz.animado = True
    lz += f'<g filter="url(#relieve)">{"".join(out)}</g>'


def remaches(lz, d, n):
    lz += "".join(f'<circle cx="{f(x)}" cy="{f(y)}" r="2.3" fill="url(#metalR)" stroke="#000" stroke-opacity=".6" stroke-width=".5"/>' for x, y, _ in lz.ct.puntos(d, n))


def gemas(lz, d, donde=("izq", "der"), r=6, parpadeo=False):
    for k, nombre in enumerate(donde):
        x, y, ang = lz.ct.ancla(nombre, d)
        g = lz.pal["gema"]
        joya = engaste_(lz, x, y, r, ang) + gema(x, y, r, g[0], g[1], g[2], ang, "gema")
        if parpadeo:
            lz.animado = True
            joya = engaste_(lz, x, y, r, ang) + f'<g><animate attributeName="opacity" values=".55;1;.55" dur="2.4s" begin="{k * .6}s" repeatCount="indefinite"/>' + gema(x, y, r, g[0], g[1], g[2], ang, "gema", False) + "</g>"
        lz += joya


def engaste_(lz, x, y, r, rot=0):
    out = [f'<g transform="translate({f(x)} {f(y)}) rotate({f(rot)})" filter="url(#relieve)"><circle r="{f(r + 3.4)}" fill="url(#metalR)"/>']
    for k in range(4):
        out.append(f'<path transform="rotate({k * 90 + 45})" d="M-2.2 {f(-r - 4)}Q0 {f(-r - 7)} 2.2 {f(-r - 4)}L1.2 {f(-r + 2)}H-1.2Z" fill="url(#metalR)"/>')
    out.append("</g>")
    return "".join(out)


def escuadras(lz, d=0):
    for k in ("si", "sd", "ii", "id"):
        x, y, ang = lz.ct.ancla(k, d)
        lz += f'<g transform="translate({f(x)} {f(y)}) rotate({ang - 45})" filter="url(#relieve)"><path d="M-14 -2H6V18H0V4H-14Z" fill="url(#metalR)"/><circle cx="-8" cy="1" r="1.4" fill="#000" opacity=".6"/><circle cx="3" cy="12" r="1.4" fill="#000" opacity=".6"/></g>'


def volutas(lz, d, donde=("si", "sd", "ii", "id"), escala=.7):
    for k in donde:
        x, y, ang = lz.ct.ancla(k, d)
        lz += (f'<path transform="translate({f(x)} {f(y)}) rotate({ang}) scale({escala})" d="M0 0C4 -7 14 -7 15 0S8 8 5 3S9 -2 10 1M0 0C-4 -7 -14 -7 -15 0S-8 8 -5 3S-9 -2 -10 1" '
               f'fill="none" stroke="{lz.pal["metal"][0]}" stroke-width="{1.6 / escala:.2f}" stroke-linecap="round" filter="url(#relieve)"/>')


# ---------------------------------------------------------------------------
# Remates de arriba
# ---------------------------------------------------------------------------
def r_gema(lz, d, r=9):
    x, y, _ = lz.ct.ancla("arriba", d)
    g = lz.pal["gema"]
    lz += f'<circle cx="{f(x)}" cy="{f(y)}" r="{r * 2}" fill="{g[1]}" opacity=".35" filter="url(#halo)"/>'
    lz += engaste_(lz, x, y, r) + gema(x, y, r, g[0], g[1], g[2], 0, "gema")


def r_copo(lz, d):
    x, y, _ = lz.ct.ancla("arriba", d + 4)
    rama = "M0 0V-24M0 -9L-6 -15M0 -9L6 -15M0 -16L-4.5 -20.5M0 -16L4.5 -20.5"
    copo = "".join(f'<path transform="rotate({k * 60})" d="{rama}" fill="none" stroke="url(#metal)" stroke-width="3" stroke-linecap="round"/>' for k in range(6))
    lz.animado = True
    lz += (f'<g transform="translate({f(x)} {f(y)})"><circle r="26" fill="#9fd4ff" opacity=".35" filter="url(#halo)"/><g filter="url(#relieve)">{copo}</g>'
           '<animateTransform attributeName="transform" type="rotate" additive="sum" values="0;8;0" dur="9s" repeatCount="indefinite"/></g>')
    r_gema(lz, d + 4, 8.5)


def r_cristales(lz, d, alto=1.0):
    x, y, _ = lz.ct.ancla("arriba", d - 2)
    g = lz.pal["gema"]
    lz.def_("cr", f'<linearGradient id="cr" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff"/><stop offset=".35" stop-color="{g[0]}"/><stop offset=".7" stop-color="{g[1]}"/><stop offset="1" stop-color="{g[2]}"/></linearGradient>')
    piezas = [f'<circle cx="0" cy="-18" r="22" fill="{g[1]}" opacity=".35" filter="url(#halo)"/>']
    for dx, h, w, rot in ((-20, 20, 6, -18), (-10, 30, 8, -8), (0, 40, 10, 0), (10, 30, 8, 8), (20, 20, 6, 18), (-5, 22, 5, -4), (6, 24, 5, 5)):
        h *= alto
        piezas.append(f'<g transform="translate({dx} 0) rotate({rot})" filter="url(#relieve)"><path d="M0 {f(-h)}L{w} {f(-h * .62)}L{f(w * .7)} 3H{f(-w * .7)}L{-w} {f(-h * .62)}Z" fill="url(#cr)"/>'
                      f'<path d="M0 {f(-h)}V3" stroke="#fff" stroke-opacity=".5" stroke-width=".7"/></g>')
    lz += f'<g transform="translate({f(x)} {f(y)})">{"".join(piezas)}</g>'


def r_corona(lz, d, gemas_=True):
    x, y, _ = lz.ct.ancla("arriba", d)
    g = lz.pal["gema"]
    lz += (f'<g transform="translate({f(x)} {f(y)})"><g filter="url(#relieve)"><path d="M-30 6L-34 -14L-20 -4L-12 -22L0 -8L12 -22L20 -4L34 -14L30 6Z" fill="url(#metal)"/><path d="M-31 2H31V9H-31Z" fill="url(#metal)"/></g>'
           + ("".join(gema(dx, dy, r, g[0], g[1], g[2], 0, "gema", dx == 0) for dx, dy, r in ((-20, -4, 3.2), (20, -4, 3.2), (0, -1, 4.2))) if gemas_ else "")
           + "</g>")


def r_d20(lz, d):
    x, y, _ = lz.ct.ancla("arriba", d + 2)
    m = lz.pal["metal"]
    lz += (f'<g transform="translate({f(x)} {f(y)})"><circle r="22" fill="{m[1]}" opacity=".4" filter="url(#halo)"/><g filter="url(#relieve)"><path d="M0 -17L15 -8V9L0 17L-15 9V-8Z" fill="url(#metal)"/></g>'
           f'<path d="M0 -17V-5M0 -5L15 -8M0 -5L-15 -8M0 -5L9 9M0 -5L-9 9M-9 9H9M-9 9L-15 9M9 9L15 9M-9 9L0 17M9 9L0 17" fill="none" stroke="{m[2]}" stroke-width="1" stroke-linejoin="round"/>'
           f'<text y="5" text-anchor="middle" font-family="Georgia,serif" font-weight="700" font-size="8" fill="{m[2]}">20</text></g>')


def r_ojo(lz, d):
    lz.animado = True
    x, y, _ = lz.ct.ancla("arriba", d + 4)
    lz.def_("iris", '<radialGradient id="iris" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#fff6a0"/><stop offset=".35" stop-color="#f0a020"/><stop offset=".7" stop-color="#a02aa0"/><stop offset="1" stop-color="#2a0640"/></radialGradient>')
    mirar = '<animateTransform attributeName="transform" type="translate" values="0 0;-5 1;0 0;5 -1;0 0" dur="7s" repeatCount="indefinite"/>'
    lz += (f'<g transform="translate({f(x)} {f(y)})"><circle r="30" fill="{lz.pal["gema"][1]}" opacity=".4" filter="url(#halo)"/>'
           '<g filter="url(#relieve)"><path d="M-30 0Q-15 -21 0 -22Q15 -21 30 0Q15 21 0 22Q-15 21 -30 0Z" fill="url(#metal)"/></g>'
           '<path d="M-24 0Q-12 -15 0 -15Q12 -15 24 0Q12 15 0 15Q-12 15 -24 0Z" fill="#f3e8ff"/>'
           f'<circle r="11" fill="url(#iris)">{mirar}</circle><ellipse rx="2.4" ry="9" fill="#0a0012">{mirar}</ellipse>'
           f'<path d="M-24 0Q-12 -15 0 -15Q12 -15 24 0Q12 15 0 15Q-12 15 -24 0Z" fill="{lz.pal["metal"][2]}" transform="scale(1 0)">'
           '<animateTransform attributeName="transform" type="scale" values="1 0;1 0;1 1;1 0;1 0" keyTimes="0;.86;.9;.94;1" dur="5s" repeatCount="indefinite"/></path></g>')


def r_calavera(lz, d):
    x, y, _ = lz.ct.ancla("arriba", d + 6)
    m = lz.pal["metal"]
    lz += (f'<g transform="translate({f(x)} {f(y)})"><g filter="url(#relieve)"><path d="M-14 2C-16 -10 -10 -20 0 -20S16 -10 14 2C14 6 10 7 9 9V14H-9V9C-10 7 -14 6 -14 2Z" fill="#efe6d8"/>'
           f'<path d="M-26 10L-10 2M26 10L10 2M-26 -2L-12 4M26 -2L12 4" stroke="#efe6d8" stroke-width="3.4" stroke-linecap="round"/></g>'
           f'<path d="M-9 -6a4 4 0 1 0 8 0a4 4 0 1 0 -8 0M1 -6a4 4 0 1 0 8 0a4 4 0 1 0 -8 0" fill="#1a0a08"/><path d="M0 0L-2 4H2Z" fill="#1a0a08"/>'
           f'<path d="M-6 9V14M-2 9V14M2 9V14M6 9V14" stroke="#3a2a20" stroke-width=".8"/>'
           f'<circle cx="-5" cy="-6" r="1.6" fill="{lz.pal["gema"][1]}"><animate attributeName="opacity" values="1;.3;1" dur="2s" repeatCount="indefinite"/></circle>'
           f'<circle cx="5" cy="-6" r="1.6" fill="{lz.pal["gema"][1]}"><animate attributeName="opacity" values="1;.3;1" dur="2s" repeatCount="indefinite"/></circle></g>')
    lz.animado = True


def r_luna(lz, d):
    x, y, _ = lz.ct.ancla("arriba", d + 6)
    m = lz.pal["metal"]
    lz += (f'<g transform="translate({f(x)} {f(y)})"><circle r="24" fill="{m[0]}" opacity=".3" filter="url(#halo)"/><g filter="url(#relieve)"><path d="M2 -18A18 18 0 1 0 2 18A12 18 0 1 1 2 -18Z" fill="url(#metal)"/></g>'
           + "".join(f'<path transform="translate({dx} {dy})" d="M0 -4L1 -1L4 0L1 1L0 4L-1 1L-4 0L-1 -1Z" fill="{lz.pal["acento"]}"/>' for dx, dy in ((12, -10), (16, 4), (8, 12))) + "</g>")


def r_sol(lz, d):
    x, y, _ = lz.ct.ancla("arriba", d + 4)
    rayos = "".join(f'<path transform="rotate({a})" d="M-2.6 -11L0 {-24 if i % 2 else -18}L2.6 -11Z" fill="url(#metal)"/>' for i, a in enumerate(range(0, 360, 22)))
    lz += f'<g transform="translate({f(x)} {f(y)})"><circle r="26" fill="{lz.pal["metal"][1]}" opacity=".35" filter="url(#halo)"/><g filter="url(#relieve)">{rayos}<circle r="11" fill="url(#metalR)"/></g></g>'
    r_gema(lz, d + 4, 6)


def r_cuernos(lz, d):
    for lado in (1, -1):
        x, y, _ = lz.ct.ancla("arriba", d - 4)
        lz += (f'<g transform="translate({f(x + lado * 22)} {f(y)}) scale({lado} 1)"><g filter="url(#relieve)"><path d="M-5 2Q0 -16 16 -32Q11 -14 6 3Z" fill="url(#metal)">'
               '<animateTransform attributeName="transform" type="rotate" values="0;-4;0" dur="3s" repeatCount="indefinite"/></path></g></g>')
    lz.animado = True


def r_llama_corona(lz, d):
    llamas_defs(lz)
    x, y, _ = lz.ct.ancla("arriba", d)
    lz += (f'<g transform="translate({f(x)} {f(y)})"><g filter="url(#llama)">'
           + "".join(f'<path transform="rotate({a})" d="{pluma(L, 6)}" fill="url(#plumaG)"/>' for a, L in ((-34, 22), (-17, 30), (0, 38), (17, 30), (34, 22)))
           + '</g><g filter="url(#relieve)"><path d="M-20 4L-16 -8L-8 -2L0 -12L8 -2L16 -8L20 4Z" fill="url(#metal)"/></g></g>')
    g = lz.pal["gema"]
    lz += (f'<circle cx="{f(x)}" cy="{f(y)}" r="18" fill="{g[1]}" filter="url(#halo)"><animate attributeName="opacity" values=".85;.25;.85" dur="1.6s" repeatCount="indefinite"/>'
           '<animate attributeName="r" values="15;21;15" dur="1.6s" repeatCount="indefinite"/></circle>')
    lz += engaste_(lz, x, y, 9.5) + gema(x, y, 9.5, g[0], g[1], g[2], 0, "gema")


def llamas_defs(lz):
    lz.animado = True
    lz.def_("plumaG", '<linearGradient id="plumaG" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#7a0a06"/><stop offset=".35" stop-color="#e0301e"/><stop offset=".7" stop-color="#ff9a2a"/><stop offset="1" stop-color="#fff0a0"/></linearGradient>')
    lz.def_("plumaG2", '<linearGradient id="plumaG2" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#4a0404"/><stop offset=".5" stop-color="#b81a14"/><stop offset="1" stop-color="#ff7a2a"/></linearGradient>')
    lz.def_("llama", '''<filter id="llama" x="-25%" y="-25%" width="150%" height="150%">
  <feTurbulence type="fractalNoise" baseFrequency=".03 .1" numOctaves="3" seed="4" result="r"><animate attributeName="seed" values="1;2;3;4;5;6;7;8" dur="1s" repeatCount="indefinite"/></feTurbulence>
  <feDisplacementMap in="SourceGraphic" in2="r" scale="12" xChannelSelector="R" yChannelSelector="G"/></filter>''')


# ---------------------------------------------------------------------------
# Remates de abajo
# ---------------------------------------------------------------------------
def a_cinta(lz, d, texto=""):
    x, y, _ = lz.ct.ancla("abajo", d + 6)
    m = lz.pal["metal"]
    g = lz.pal["gema"]
    lz.def_("cintaG", f'<linearGradient id="cintaG" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{g[1]}"/><stop offset="1" stop-color="{g[2]}"/></linearGradient>')
    lz += (f'<g transform="translate({f(x)} {f(y)})"><g filter="url(#relieve)"><path d="M-44 -4H-26V12H-44L-38 4Z" fill="url(#cintaG)"/><path d="M44 -4H26V12H44L38 4Z" fill="url(#cintaG)"/>'
           f'<path d="M-32 -9Q0 -3 32 -9V8Q0 14 -32 8Z" fill="url(#cintaG)"/></g><path d="M-32 -9Q0 -3 32 -9M-32 8Q0 14 32 8" fill="none" stroke="{m[0]}" stroke-width="1"/>'
           + (f'<text y="4.5" text-anchor="middle" font-family="Georgia,serif" font-weight="700" font-size="7.2" letter-spacing="1.3" fill="{m[0]}">{texto}</text>' if texto else
              f'<path d="M-14 2H14" stroke="{m[0]}" stroke-width="1.2" stroke-dasharray="2 3"/>') + "</g>")


def a_monedas(lz, d):
    x0, y0, _ = lz.ct.ancla("abajo", d + 8)
    lz.def_("moneda", '<radialGradient id="moneda" cx=".38" cy=".32" r=".8"><stop offset="0" stop-color="#fff6c8"/><stop offset=".45" stop-color="#e8b83e"/><stop offset="1" stop-color="#7a4e08"/></radialGradient>')
    m = "".join(f'<ellipse cx="{f(x0 + dx)}" cy="{f(y0 + dy)}" rx="{r}" ry="{f(r * .45)}" fill="url(#moneda)" stroke="#5a3a06" stroke-width=".7"/>'
                for dx, dy, r in ((-30, 6, 7), (-18, 10, 7.5), (-6, 13, 8), (6, 13, 8), (18, 10, 7.5), (30, 6, 7), (-24, -2, 6.5), (-11, 2, 7), (2, 4, 7.5), (14, 2, 7), (26, -2, 6.5), (-6, -6, 6.5), (8, -6, 6.5)))
    lz += f'<g filter="url(#relieve)">{m}</g>'
    g = lz.pal["gema"]
    lz += gema(x0, y0 - 9, 6.5, g[0], g[1], g[2], 0, "gema")


def a_lagrimas(lz, d, color="hielo"):
    x0, y0, _ = lz.ct.ancla("abajo", d)
    lz.def_(f"esq{color}", '<linearGradient id="esqhielo" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#1b4fa8" stop-opacity=".95"/><stop offset=".5" stop-color="#6fb8ff" stop-opacity=".9"/><stop offset="1" stop-color="#f2fbff"/></linearGradient>')
    out = []
    for dx in (-36, -18, 0, 18, 36):
        L = 18 if dx == 0 else 13 - abs(dx) / 9
        out.append(f'<path transform="translate({f(x0 + dx * (.8 if lz.ct.tipo == "perfil" else 1))} {f(y0 - (abs(dx) ** 2 / 250 if lz.ct.tipo == "perfil" else 0))})" d="M-3.5 0Q-3 {f(L * .6)} 0 {f(L)}Q3 {f(L * .6)} 3.5 0Z" fill="url(#esq{color})" stroke="#e6f6ff" stroke-width=".6"/>')
    lz += "".join(out)


def a_colgante(lz, d):
    x, y, _ = lz.ct.ancla("abajo", d)
    m = lz.pal["metal"]
    g = lz.pal["gema"]
    cadena = "".join(f'<ellipse cx="{f(x)}" cy="{f(y + 3 + k * 4.2)}" rx="1.6" ry="2.4" fill="none" stroke="{m[0]}" stroke-width="1.1"/>' for k in range(3))
    lz += cadena + f'<g transform="translate({f(x)} {f(y + 22)})"><animateTransform attributeName="transform" type="rotate" additive="sum" values="-6;6;-6" dur="3.4s" repeatCount="indefinite"/>' + engaste_(lz, 0, 0, 7) + gema(0, 0, 7, g[0], g[1], g[2], 0, "gema") + "</g>"
    lz.animado = True


def a_cola(lz, d):
    llamas_defs(lz)
    x, y, _ = lz.ct.ancla("abajo", d)
    cola = "".join(f'<path transform="rotate({180 + a})" d="{pluma(L, 9)}" fill="url(#plumaG)" stroke="#3a0404" stroke-width=".7"/>' for a, L in ((-26, 46), (-13, 58), (0, 66), (13, 58), (26, 46)))
    lz += f'<g transform="translate({f(x)} {f(y)})"><animateTransform attributeName="transform" type="rotate" additive="sum" values="-4;4;-4" dur="3s" repeatCount="indefinite"/><g filter="url(#llama)">{cola}</g></g>'


# ---------------------------------------------------------------------------
# Laterales
# ---------------------------------------------------------------------------
def alas_murcielago(lz, d, membrana=("#5a1408", "#b8341a", "#f08a3a"), escala=1.0):
    lz.animado = True
    lz.def_("membrana", f'<linearGradient id="membrana" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="{membrana[0]}"/><stop offset=".55" stop-color="{membrana[1]}"/><stop offset="1" stop-color="{membrana[2]}"/></linearGradient>')
    ala = "M0 0C8 -30 30 -58 64 -70C58 -56 60 -46 70 -40C58 -36 54 -26 60 -16C48 -16 42 -8 44 2C34 -2 24 0 18 8Z"
    nervios = "M0 0C14 -26 36 -52 64 -70M4 -2C22 -20 46 -36 70 -40M8 0C28 -10 46 -14 60 -16M12 4C24 0 34 0 44 2"
    capas = []
    for lado, k in ((1, "sd"), (-1, "si")):
        x, y, _ = lz.ct.ancla(k, d - 6)
        capas.append(f'<g transform="translate({f(x - lado * 8)} {f(y + 4)}) scale({lado * .78 * escala} {.78 * escala})">'
                     '<animateTransform attributeName="transform" type="rotate" additive="sum" values="0;-6;0" dur="4s" repeatCount="indefinite"/>'
                     f'<g filter="url(#relieve)"><path d="{ala}" fill="url(#membrana)"/></g><path d="{nervios}" fill="none" stroke="url(#metal)" stroke-width="2.4" stroke-linecap="round"/></g>')
    lz.capas.insert(0, "".join(capas))


def alas_fenix(lz, d, escala=1.0):
    llamas_defs(lz)
    capas = []
    for lado, k in ((1, "sd"), (-1, "si")):
        x, y, _ = lz.ct.ancla(k, d - 8)
        filas = []
        for n, L0, ancho, grad, r0 in ((9, 74, 10, "plumaG2", 0), (8, 56, 9, "plumaG", 4), (7, 36, 8, "plumaG", 8)):
            for j in range(n):
                ang = -8 + j * (98 / (n - 1))
                L = L0 * (1 - .25 * abs(j - n * .35) / n)
                filas.append(f'<path transform="rotate({f(ang)}) translate(0 {-r0})" d="{pluma(L, ancho)}" fill="url(#{grad})" stroke="#3a0404" stroke-width=".7"/>')
        capas.append(f'<g transform="translate({f(x)} {f(y)}) scale({lado * .78 * escala} {.78 * escala}) rotate(-12)">'
                     '<animateTransform attributeName="transform" type="rotate" additive="sum" values="0;-11;0" keyTimes="0;.45;1" dur="2.2s" repeatCount="indefinite"/>'
                     f'<g filter="url(#llama)">{"".join(filas)}</g></g>')
    lz.capas.insert(0, "".join(capas))


def alas_plumas(lz, d, escala=1.0, animado=False):
    """Alas de ángel/grifo de plumas de metal."""
    capas = []
    for lado, k in ((1, "sd"), (-1, "si")):
        x, y, _ = lz.ct.ancla(k, d - 8)
        filas = []
        for n, L0, ancho, r0 in ((9, 66, 9, 0), (8, 48, 8, 5), (7, 30, 7, 9)):
            for j in range(n):
                ang = -6 + j * (96 / (n - 1))
                L = L0 * (1 - .25 * abs(j - n * .35) / n)
                filas.append(f'<path transform="rotate({f(ang)}) translate(0 {-r0})" d="{pluma(L, ancho)}" fill="url(#metal)" stroke="#000" stroke-opacity=".45" stroke-width=".6"/>')
        anim = '<animateTransform attributeName="transform" type="rotate" additive="sum" values="0;-6;0" dur="3.6s" repeatCount="indefinite"/>' if animado else ""
        capas.append(f'<g transform="translate({f(x)} {f(y)}) scale({lado * .74 * escala} {.74 * escala}) rotate(-12)">{anim}<g filter="url(#relieve)">{"".join(filas)}</g></g>')
    if animado:
        lz.animado = True
    lz.capas.insert(0, "".join(capas))


def tentaculos(lz, d, donde=("arriba", "der", "abajo", "izq", "si", "id"), escala=1.15):
    lz.animado = True
    lz.def_("tent", f'<linearGradient id="tent" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{lz.pal["metal"][0]}"/><stop offset=".5" stop-color="{lz.pal["metal"][1]}"/><stop offset="1" stop-color="{lz.pal["metal"][2]}"/></linearGradient>')
    capas = []
    for k, nombre in enumerate(donde):
        x, y, ang = lz.ct.ancla(nombre, d)
        lado = 1 if k % 2 else -1
        local = tentaculo_local(lado)
        dd = cinta(local, 13, 1)
        ventosas = "".join(f'<circle cx="{f(local[i][0] + 3.2 * (1 - i / 70))}" cy="{f(local[i][1])}" r="{f(2 * (1 - i / 75))}" fill="{lz.pal["acento"]}" stroke="#000" stroke-opacity=".5" stroke-width=".5"/>' for i in range(2, 40, 3))
        capas.append(f'<g transform="translate({f(x)} {f(y)}) rotate({ang + (25 if nombre in ("izq", "der") else 0)}) scale({escala})">'
                     f'<animateTransform attributeName="transform" type="rotate" additive="sum" values="0;{7 * lado};0" dur="{4.5 + k * .6:.1f}s" repeatCount="indefinite"/>'
                     f'<g filter="url(#relieve)"><path d="{dd}" fill="url(#tent)"/></g>{ventosas}</g>')
    lz.capas.insert(0, "".join(capas))


# ---------------------------------------------------------------------------
# Efectos
# ---------------------------------------------------------------------------
def aura(lz, d0, d1, color, opacidad=.3, animada=False):
    anim = f'<animate attributeName="opacity" values="{opacidad};{opacidad / 2:.2f};{opacidad}" dur="2.4s" repeatCount="indefinite"/>' if animada else ""
    if animada:
        lz.animado = True
    lz.capas.insert(0, f'<g mask="url(#hueco)"><path d="{lz.ct.camino((d0 + d1) / 2)}" fill="none" stroke="{color}" stroke-width="{d1 - d0}" opacity="{opacidad}" filter="url(#halo)">{anim}</path></g>')


def niebla(lz, d0, d1, color):
    lz.animado = True
    lz.def_("humo", '<filter id="humo" x="-20%" y="-20%" width="140%" height="140%"><feTurbulence type="fractalNoise" baseFrequency=".022" numOctaves="3" seed="11"><animate attributeName="baseFrequency" values=".022;.03;.022" dur="8s" repeatCount="indefinite"/></feTurbulence><feDisplacementMap in="SourceGraphic" scale="22"/></filter>')
    lz.capas.insert(0, f'<g mask="url(#hueco)"><g filter="url(#humo)"><path d="{lz.ct.camino((d0 + d1) / 2)}" fill="none" stroke="{color}" stroke-width="{d1 - d0}" opacity=".5"/></g></g>')


def lava(lz, d0, d1):
    lz.animado = True
    lz.def_("grietas", '''<filter id="grietas" x="0" y="0" width="100%" height="100%">
  <feTurbulence type="turbulence" baseFrequency=".09" numOctaves="2" seed="5" result="t"><animate attributeName="baseFrequency" values=".09;.1;.09" dur="4s" repeatCount="indefinite"/></feTurbulence>
  <feColorMatrix in="t" values="0 0 0 0 1  0 0 0 0 .55  0 0 0 0 .1  -9 0 0 0 1.6"/><feComposite in2="SourceGraphic" operator="in"/></filter>''')
    lz += f'<g filter="url(#grietas)">{banda(lz, d0 + .5, d1 - .5, "#fff")}</g>'


def centelleos(lz, d0, d1, n, color="#fff"):
    lz.animado = True
    out = []
    for i in range(n):
        p = lz.ct.puntos(d0 + (i % 3) * (d1 - d0) / 3, n)[i]
        x, y = p[0], p[1]
        t = 1.6 + (i % 3) * .7
        out.append(f'<path transform="translate({f(x)} {f(y)})" d="M0 -{f(t * 2)}Q.5 -.5 {f(t * 2)} 0Q.5 .5 0 {f(t * 2)}Q-.5 .5 -{f(t * 2)} 0Q-.5 -.5 0 -{f(t * 2)}Z" fill="{color}" opacity="0">'
                   f'<animate attributeName="opacity" values="0;1;0" dur="{2.2 + (i % 4) * .4:.1f}s" begin="{-i * .37:.2f}s" repeatCount="indefinite"/></path>')
    lz += "".join(out)


def brasas(lz, d, n, color="#ffd27a"):
    lz.animado = True
    out = []
    for i, p in enumerate(lz.ct.puntos(d, n)):
        x, y = p[0], p[1]
        dur = 1.6 + (i % 5) * .35
        out.append(f'<circle cx="{f(x)}" cy="{f(y)}" r="{1 + (i % 3) * .55:.1f}" fill="{color}">'
                   f'<animate attributeName="cy" values="{f(y)};{f(y - 32)}" dur="{dur:.2f}s" begin="{-i * .27:.2f}s" repeatCount="indefinite"/>'
                   f'<animate attributeName="opacity" values="0;1;0" dur="{dur:.2f}s" begin="{-i * .27:.2f}s" repeatCount="indefinite"/></circle>')
    lz += "".join(out)


def orbes(lz, d, n=3, dur=9, color=("#fff", "#ffd27a", "#ff5a1a")):
    lz.animado = True
    oid = f"orbe{color[2][1:]}"
    lz.def_(oid, f'<radialGradient id="{oid}" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="{color[0]}"/><stop offset=".35" stop-color="{color[1]}"/><stop offset=".7" stop-color="{color[2]}"/><stop offset="1" stop-color="{color[2]}" stop-opacity="0"/></radialGradient>')
    pid = f"pistaO{int(d * 10)}"
    lz.def_(pid, f'<path id="{pid}" d="{lz.ct.camino(d)}"/>')
    lz += "".join(f'<circle r="7" fill="url(#{oid})"><animateMotion dur="{dur}s" begin="{-k * dur / n:.2f}s" repeatCount="indefinite"><mpath href="#{pid}"/></animateMotion>'
                  '<animate attributeName="r" values="6;8.5;6" dur="1s" repeatCount="indefinite"/></circle>' for k in range(n))


def reflejo(lz, d0, d1, dur=5):
    lz.animado = True
    lz.def_("reflejoG", '<linearGradient id="reflejoG" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".75"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>')
    lz.def_(f"aro{d0}", f'<mask id="aro{d0}"><rect x="-30" y="-30" width="300" height="400" fill="#000"/>{banda(lz, d0, d1, "#fff")}</mask>')
    lz += (f'<g mask="url(#aro{d0})"><rect x="-140" y="-30" width="70" height="400" fill="url(#reflejoG)" transform="skewX(-22)">'
           f'<animate attributeName="x" values="-140;380" dur="{dur}s" repeatCount="indefinite"/></rect></g>')


def dragon(lz, d, cabeza=True):
    """Cuerpo de serpiente/dragón que da la vuelta al marco, cabeza arriba."""
    m = lz.pal["metal"]
    lz.def_("cuerpo", f'<linearGradient id="cuerpo" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{m[3]}"/><stop offset=".35" stop-color="{m[1]}"/><stop offset=".75" stop-color="{m[2]}"/><stop offset="1" stop-color="#000"/></linearGradient>')
    pts = lz.ct.puntos(d, 480)
    ini = 470
    esp = [fuera(pts[(ini - i) % 480], 4 + 5 * math.sin(i / 400 * math.pi * 10)) for i in range(400)]
    lz += f'<g filter="url(#relieve)"><path d="{cinta(esp, 16, 2.4)}" fill="url(#cuerpo)"/></g>'
    esc = []
    for i in range(4, 380, 5):
        x, y = esp[i]
        xa, ya = esp[i - 1]
        rot = math.degrees(math.atan2(y - ya, x - xa))
        w = 7 * (1 - i / 440)
        esc.append(f'<path transform="translate({f(x)} {f(y)}) rotate({f(rot)})" d="M{f(-w * .6)} {f(-w)}Q{f(w * .5)} 0 {f(-w * .6)} {f(w)}" fill="none" stroke="{m[2]}" stroke-width=".9" opacity=".75"/>')
        if i % 10 == 4:
            h = 7 * (1 - i / 420)
            esc.append(f'<path transform="translate({f(x)} {f(y)}) rotate({f(rot)})" d="M-3 {f(-w * .85)}L0 {f(-w * .85 - h)}L3 {f(-w * .85)}Z" fill="{lz.pal["gema"][1]}" stroke="#000" stroke-opacity=".6" stroke-width=".6"/>')
    lz += "".join(esc)
    if cabeza:
        hx, hy = esp[0]
        g = lz.pal["gema"]
        lz.animado = True
        lz += (f'<g transform="translate({f(hx)} {f(hy - 2)})"><g filter="url(#relieve)">'
               '<path d="M-8 -9C4 -16 18 -14 30 -8L40 -4L41 1L30 3C24 8 16 12 4 12C-4 11 -10 6 -10 0Z" fill="url(#cuerpo)"/>'
               '<path d="M2 -12Q-6 -28 -20 -36Q-6 -30 8 -14Z" fill="url(#metal)"/><path d="M10 -13Q6 -26 -2 -36Q10 -28 16 -13Z" fill="url(#metal)"/>'
               f'<path d="M28 3L39 2L36 9Q30 10 22 7Z" fill="{m[2]}"/></g><path d="M24 3L26 7L28 3M30 3L32 6L33 2.5" fill="#fff6e0"/>'
               f'<circle cx="16" cy="-5" r="6" fill="{g[0]}" opacity=".55" filter="url(#halo2)"><animate attributeName="opacity" values=".55;.15;.55" dur="2.2s" repeatCount="indefinite"/></circle>'
               f'<ellipse cx="16" cy="-5" rx="4.2" ry="3" fill="{g[1]}"/><ellipse cx="16.5" cy="-5" rx=".9" ry="2.6" fill="#05030a"/></g>')
