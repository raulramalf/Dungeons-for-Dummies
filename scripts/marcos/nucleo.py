"""Base de los marcos de la lotería: contornos (redondo y rectangular),
materiales, gemas y el lienzo que reúne las capas de un SVG.

Lienzos:
- redondo (perfil): viewBox -30 -30 300 300, hueco circular de radio 80 en (120, 120)
- rectangular (personaje): viewBox -30 -30 300 380, hueco de 160 × 220 en (40, 50)
Las distancias «d» se miden hacia fuera desde el borde del hueco.
"""
import math
import random

C = 120


def f(x):
    return f"{x:.2f}".rstrip("0").rstrip(".")


def ruta(pts, cerrar=True):
    return "M" + "L".join(f"{f(x)} {f(y)}" for x, y in pts) + ("Z" if cerrar else "")


def suave(pts, cerrar=True):
    """Curva Catmull-Rom que pasa por los puntos."""
    n = len(pts)
    if n < 3:
        return ruta(pts, cerrar)
    out = [f"M{f(pts[0][0])} {f(pts[0][1])}"]
    rango = range(n) if cerrar else range(n - 1)
    for i in rango:
        p0 = pts[(i - 1) % n] if cerrar or i > 0 else pts[0]
        p1 = pts[i]
        p2 = pts[(i + 1) % n]
        p3 = pts[(i + 2) % n] if cerrar or i + 2 < n else pts[-1]
        c1 = (p1[0] + (p2[0] - p0[0]) / 6, p1[1] + (p2[1] - p0[1]) / 6)
        c2 = (p2[0] - (p3[0] - p1[0]) / 6, p2[1] - (p3[1] - p1[1]) / 6)
        out.append(f"C{f(c1[0])} {f(c1[1])} {f(c2[0])} {f(c2[1])} {f(p2[0])} {f(p2[1])}")
    return "".join(out) + ("Z" if cerrar else "")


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
        w = (w0 + (w1 - w0) * i / max(n - 1, 1)) / 2
        izq.append((x + nx * w, y + ny * w))
        der.append((x - nx * w, y - ny * w))
    return ruta(izq + der[::-1], cierre)


def pluma(largo, ancho):
    return (f"M0 0C{f(ancho)} {f(-largo * .2)} {f(ancho * .8)} {f(-largo * .75)} 0 {f(-largo)}"
            f"C{f(-ancho * .8)} {f(-largo * .75)} {f(-ancho)} {f(-largo * .2)} 0 0Z")


def fuera(p, dist):
    x, y, ang = p
    a = math.radians(ang)
    return x + math.sin(a) * dist, y - math.cos(a) * dist


def en(p, extra=0, escala=None):
    x, y, ang = p
    e = f" scale({escala})" if escala else ""
    return f'transform="translate({f(x)} {f(y)}) rotate({f(ang + extra)}){e}"'


# ---------------------------------------------------------------------------
# Contornos
# ---------------------------------------------------------------------------
class Redondo:
    tipo = "perfil"
    vista = "-30 -30 300 300"
    ancho, alto = 300, 300
    R = 80
    centro = (C, C)

    def camino(self, d):
        r = self.R + d
        return f"M{f(C)} {f(C - r)}a{f(r)} {f(r)} 0 1 1 0 {f(2 * r)}a{f(r)} {f(r)} 0 1 1 0 {f(-2 * r)}Z"

    def puntos(self, d, n, desfase=0.0):
        r = self.R + d
        out = []
        for i in range(n):
            a = 360 * (i + desfase) / n
            ra = math.radians(a - 90)
            out.append((C + r * math.cos(ra), C + r * math.sin(ra), a))
        return out

    def ancla(self, nombre, d):
        ang = {"arriba": 0, "sd": 45, "der": 90, "id": 135, "abajo": 180, "ii": 225, "izq": 270, "si": 315}[nombre]
        return self.en_angulo(ang, d)

    def en_angulo(self, ang, d):
        r = self.R + d
        ra = math.radians(ang - 90)
        return C + r * math.cos(ra), C + r * math.sin(ra), ang

    def caja(self, d):
        r = self.R + d
        return C - r, C - r, 2 * r, 2 * r

    def largo(self, d):
        return 2 * math.pi * (self.R + d)

    def poligono(self, d, n, rot=0, redondeo=0):
        """Polígono regular que envuelve el círculo de radio R+d."""
        r = (self.R + d) / math.cos(math.pi / n)
        pts = []
        for i in range(n):
            a = math.radians(rot - 90 + 360 * i / n)
            pts.append((C + r * math.cos(a), C + r * math.sin(a)))
        return ruta(pts)

    def escudo(self, d):
        r = self.R + d
        return (f"M{f(C - r)} {f(C - r * .7)}Q{f(C - r * .5)} {f(C - r * .95)} {f(C)} {f(C - r * 1.05)}"
                f"Q{f(C + r * .5)} {f(C - r * .95)} {f(C + r)} {f(C - r * .7)}"
                f"C{f(C + r * 1.08)} {f(C + r * .3)} {f(C + r * .55)} {f(C + r * .9)} {f(C)} {f(C + r * 1.18)}"
                f"C{f(C - r * .55)} {f(C + r * .9)} {f(C - r * 1.08)} {f(C + r * .3)} {f(C - r)} {f(C - r * .7)}Z")

    def ojiva(self, d):
        r = self.R + d
        return (f"M{f(C - r)} {f(C + r * .95)}V{f(C)}C{f(C - r)} {f(C - r * .7)} {f(C - r * .3)} {f(C - r * 1.05)} {f(C)} {f(C - r * 1.25)}"
                f"C{f(C + r * .3)} {f(C - r * 1.05)} {f(C + r)} {f(C - r * .7)} {f(C + r)} {f(C)}V{f(C + r * .95)}Z")


class Rectangular:
    tipo = "personaje"
    vista = "-30 -30 300 380"
    ancho, alto = 300, 380
    X, Y, W, H, RR = 40, 50, 160, 220, 10
    centro = (120, 160)

    def _dims(self, d):
        return self.X - d, self.Y - d, self.W + 2 * d, self.H + 2 * d, max(self.RR + d, 0.1)

    def camino(self, d):
        x, y, w, h, r = self._dims(d)
        return (f"M{f(x + w / 2)} {f(y)}H{f(x + w - r)}A{f(r)} {f(r)} 0 0 1 {f(x + w)} {f(y + r)}V{f(y + h - r)}"
                f"A{f(r)} {f(r)} 0 0 1 {f(x + w - r)} {f(y + h)}H{f(x + r)}A{f(r)} {f(r)} 0 0 1 {f(x)} {f(y + h - r)}"
                f"V{f(y + r)}A{f(r)} {f(r)} 0 0 1 {f(x + r)} {f(y)}Z")

    def puntos(self, d, n, desfase=0.0):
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
            s = total * ((i + desfase) % n) / n
            for t, L in zip(tramos, largos):
                if s <= L or t is tramos[-1]:
                    u = min(s / L, 1) if L else 0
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
        k = (1 - 1 / math.sqrt(2)) * r
        return {"arriba": (x + w / 2, y, 0), "abajo": (x + w / 2, y + h, 180),
                "izq": (x, y + h / 2, 270), "der": (x + w, y + h / 2, 90),
                "si": (x + k, y + k, 315), "sd": (x + w - k, y + k, 45),
                "ii": (x + k, y + h - k, 225), "id": (x + w - k, y + h - k, 135)}[nombre]

    def en_angulo(self, ang, d):
        """Punto del borde en la dirección de ese ángulo (0 = arriba), para repartir adornos."""
        cx, cy = self.centro
        a = math.radians(ang - 90)
        dx, dy = math.cos(a), math.sin(a)
        x, y, w, h, _ = self._dims(d)
        tx = (w / 2) / abs(dx) if abs(dx) > 1e-9 else 1e9
        ty = (h / 2) / abs(dy) if abs(dy) > 1e-9 else 1e9
        t = min(tx, ty)
        return cx + dx * t, cy + dy * t, ang

    def caja(self, d):
        x, y, w, h, _ = self._dims(d)
        return x, y, w, h

    def largo(self, d):
        x, y, w, h, r = self._dims(d)
        return 2 * (w + h) - (8 - 2 * math.pi) * r

    def poligono(self, d, n=8, rot=0, redondeo=0):
        """Rectángulo con las esquinas cortadas (octógono alargado)."""
        x, y, w, h, _ = self._dims(d)
        k = min(w, h) * .18
        return ruta([(x + k, y), (x + w - k, y), (x + w, y + k), (x + w, y + h - k), (x + w - k, y + h),
                     (x + k, y + h), (x, y + h - k), (x, y + k)])

    def escudo(self, d):
        x, y, w, h, _ = self._dims(d)
        return (f"M{f(x)} {f(y + 8)}Q{f(x + w / 2)} {f(y - 14)} {f(x + w)} {f(y + 8)}V{f(y + h * .72)}"
                f"C{f(x + w)} {f(y + h * .9)} {f(x + w * .7)} {f(y + h)} {f(x + w / 2)} {f(y + h + 22)}"
                f"C{f(x + w * .3)} {f(y + h)} {f(x)} {f(y + h * .9)} {f(x)} {f(y + h * .72)}Z")

    def ojiva(self, d):
        x, y, w, h, _ = self._dims(d)
        return (f"M{f(x)} {f(y + h)}V{f(y + w * .55)}C{f(x)} {f(y + w * .12)} {f(x + w * .3)} {f(y - 4)} {f(x + w / 2)} {f(y - 30)}"
                f"C{f(x + w * .7)} {f(y - 4)} {f(x + w)} {f(y + w * .12)} {f(x + w)} {f(y + w * .55)}V{f(y + h)}Z")


def modulado(ct, d, fn, n=400):
    """Contorno a distancia d con una ondulación fn(t) (t de 0 a 1 a lo largo del borde)."""
    pts = [fuera(p, fn(i / n)) for i, p in enumerate(ct.puntos(d, n))]
    return ruta(pts)


def forma(ct, tipo, d, **k):
    """Silueta exterior de una placa."""
    if tipo == "liso":
        return ct.camino(d)
    if tipo == "poligono":
        return ct.poligono(d, k.get("n", 8), k.get("rot", 0))
    if tipo == "escudo":
        return ct.escudo(d)
    if tipo == "ojiva":
        return ct.ojiva(d)
    L = ct.largo(d)
    n = k.get("n") or max(8, int(L / k.get("paso", 22)))
    amp = k.get("amp", 6)
    if tipo == "ondas":
        return modulado(ct, d, lambda t: amp * math.sin(t * math.tau * n))
    if tipo == "festón":
        return modulado(ct, d, lambda t: amp * abs(math.sin(t * math.pi * n)) - amp)
    if tipo == "estrella":
        return modulado(ct, d, lambda t: amp * (1 - 2 * abs((t * n) % 1 - .5) * 2) / 2 - amp / 2, n * 20)
    if tipo == "engranaje":
        return modulado(ct, d, lambda t: amp if (t * n) % 1 < .5 else 0, n * 16)
    if tipo == "roca":
        rnd = random.Random(k.get("semilla", 3))
        fases = [(rnd.uniform(0, math.tau), rnd.choice((3, 5, 7, 9, 13))) for _ in range(5)]
        return modulado(ct, d, lambda t: amp * sum(math.sin(t * math.tau * m + ph) for ph, m in fases) / 3)
    raise ValueError(tipo)


# ---------------------------------------------------------------------------
# Materiales: (clase, colores) — colores de claro a oscuro + reflejo
# ---------------------------------------------------------------------------
MATERIALES = {
    # metales
    "oro": ("metal", ("#fff8d6", "#f3cb52", "#c08a1e", "#5c3b07", "#e6b445")),
    "oro_rosa": ("metal", ("#fff0ea", "#efb29c", "#bd6f55", "#5e2b1d", "#dc9579")),
    "oro_blanco": ("metal", ("#ffffff", "#f3ead2", "#c7b98c", "#6b5d34", "#e2d6b0")),
    "plata": ("metal", ("#ffffff", "#dde3ea", "#8e9aab", "#363e4b", "#c2cbd7")),
    "bronce": ("metal", ("#ffe4b8", "#cf8f45", "#7d4c1b", "#341a05", "#b97c3c")),
    "cobre": ("metal", ("#ffd8c2", "#de7d4e", "#8c3c1b", "#381105", "#c96c41")),
    "verdin": ("metal", ("#dbfff2", "#77cbb0", "#2c7c68", "#0d3a2f", "#5aa892")),
    "hierro": ("metal", ("#c3c7cf", "#666c75", "#2d3137", "#0b0d10", "#4e535b")),
    "acero_azul": ("metal", ("#e5efff", "#80a2d6", "#2c4c82", "#0a1a3b", "#5c7db4")),
    "estano": ("metal", ("#f2f4f6", "#b7bec6", "#727b86", "#30363d", "#9ba3ad")),
    "laton": ("metal", ("#fffbd8", "#e2cc6a", "#9c8424", "#433806", "#c8b04a")),
    "titanio": ("metal", ("#f0e8ff", "#a890d8", "#4a5aa0", "#142040", "#7a9ad0")),
    # piedras
    "obsidiana": ("piedra", ("#9b8ab8", "#3a3050", "#16101f", "#050208", "#4a3d63")),
    "marmol": ("marmol", ("#ffffff", "#efebe4", "#cbc3b7", "#8c8478", "#dfd8cc")),
    "marmol_negro": ("marmol", ("#7b7b84", "#33333a", "#17171b", "#050507", "#45454e")),
    "jade": ("marmol", ("#e3fff1", "#5fc48d", "#1f7149", "#083820", "#3ea56d")),
    "granito": ("piedra", ("#d2cec6", "#8e8a82", "#5c5850", "#2a2824", "#7c786f")),
    "arenisca": ("piedra", ("#fff2d4", "#dcb584", "#a37c4a", "#5c401f", "#c79d6a")),
    "terracota": ("piedra", ("#ffd5b6", "#cb6d42", "#8c3c1f", "#3b1508", "#b25c36")),
    "pizarra": ("piedra", ("#a9b3be", "#56616e", "#2b333c", "#0f1418", "#434d58")),
    "turquesa": ("piedra", ("#e6fffb", "#5cd9c9", "#1c9a8b", "#0a4a44", "#3cb9a9")),
    "lapislazuli": ("piedra", ("#b2c6ff", "#2f4fb6", "#152b72", "#060e30", "#203d94")),
    "malaquita": ("marmol", ("#c8ffe0", "#2fb06a", "#0c6a3a", "#033018", "#1a8a50")),
    "amatista": ("cristal", ("#f6e9ff", "#b67df0", "#6a2ab0", "#2a0a55", "#9150d8")),
    "rubi": ("cristal", ("#ffe3e3", "#ff4d5e", "#b0101f", "#4a0008", "#e02a3a")),
    "hielo": ("cristal", ("#ffffff", "#cfeeff", "#6cb6ea", "#1b5c9c", "#a5d8fa")),
    "ambar": ("cristal", ("#fff5c8", "#ffb43a", "#c06a08", "#4a2402", "#e08f1e")),
    "coral": ("piedra", ("#fff2ea", "#ff9d8b", "#d1525c", "#6b1b2b", "#f07b7b")),
    "nacar": ("nacar", ("#ffffff", "#f2eaff", "#cdeaf2", "#a8b4d8", "#e8d4ea")),
    "hueso": ("piedra", ("#fffbf1", "#eee2ca", "#c6b292", "#6b5b41", "#d9c9a9")),
    "lava": ("lava", ("#fff2a6", "#ff8c2c", "#c42c0a", "#3a0602", "#e3521b")),
    # orgánicos
    "roble": ("madera", ("#ddae76", "#9c6c3c", "#5c3b1a", "#2a1806", "#7d522a")),
    "ebano": ("madera", ("#7a6252", "#3c2c22", "#1b130d", "#080402", "#2c2018")),
    "abedul": ("madera", ("#fffaec", "#ebdfc4", "#bba98a", "#6b5a40", "#d6c8a8")),
    "cerezo": ("madera", ("#f0b090", "#b0583c", "#6a2a1a", "#2a0e06", "#904430")),
    "cuero": ("cuero", ("#cf9f6e", "#8d5c33", "#5c3518", "#2a1608", "#7c4b27")),
    "mimbre": ("madera", ("#fff0c8", "#e0c080", "#a88848", "#5a4420", "#c8a868")),
    "fieltro": ("cuero", ("#5ab07a", "#2a7a4a", "#145030", "#06240e", "#1e6a3c")),
    "terciopelo": ("cuero", ("#ff8aa0", "#c0203c", "#701024", "#2a020a", "#9a1830")),
    "pergamino": ("piedra", ("#fffaea", "#f0e0bc", "#cdb486", "#7a6440", "#e2cc9e")),
    "ceramica_azul": ("ceramica", ("#e8f2ff", "#3a6ad0", "#1a3a8a", "#081a44", "#2a54b0")),
}

GEMAS = {
    "rubi": ("#ffd0d4", "#e5243b", "#5a0010"),
    "zafiro": ("#dcecff", "#2f6fe0", "#0a1f5a"),
    "esmeralda": ("#ddffe8", "#1fb35c", "#05401e"),
    "amatista": ("#f3e6ff", "#a065e8", "#3a0f80"),
    "topacio": ("#fff6cc", "#ffb11f", "#7a4400"),
    "diamante": ("#ffffff", "#dceeff", "#7a96b8"),
    "onix": ("#8a8a99", "#22222a", "#050507"),
    "turquesa": ("#e6fffa", "#2ec6b4", "#0a5048"),
    "granate": ("#ffd6dc", "#a3122e", "#3a0010"),
    "aguamarina": ("#effffd", "#6fe0f0", "#13708a"),
    "citrino": ("#fffbd0", "#ffd84a", "#8a6400"),
    "rosa": ("#fff0f6", "#ff7ab8", "#8a1a50"),
    "opalo": ("#ffffff", "#c8f0ff", "#c88aff"),
    "perla": ("#ffffff", "#f2ece6", "#b8aca0"),
    "jade": ("#e8ffef", "#3cbf78", "#0a5030"),
}


class Lienzo:
    def __init__(self, contorno, luz="#fff6e8"):
        self.ct = contorno
        self.defs = {}
        self.fondo = []   # capas detrás de todo (alas, auras)
        self.capas = []
        self.animado = False
        self._n = 0
        self.def_("relieve", f'''<filter id="relieve" x="-20%" y="-20%" width="140%" height="140%" color-interpolation-filters="sRGB">
  <feGaussianBlur in="SourceAlpha" stdDeviation="1.3" result="b"/>
  <feSpecularLighting in="b" surfaceScale="3" specularConstant="1.1" specularExponent="26" lighting-color="{luz}" result="s"><feDistantLight azimuth="235" elevation="50"/></feSpecularLighting>
  <feComposite in="s" in2="SourceAlpha" operator="in" result="s2"/>
  <feComposite in="SourceGraphic" in2="s2" operator="arithmetic" k2="1" k3=".7" result="lit"/>
  <feGaussianBlur in="SourceAlpha" stdDeviation="2" result="sb"/><feOffset in="sb" dy="2" result="so"/>
  <feFlood flood-color="#000" flood-opacity=".6"/><feComposite in2="so" operator="in" result="sombra"/>
  <feMerge><feMergeNode in="sombra"/><feMergeNode in="lit"/></feMerge>
</filter>''')
        self.def_("suave", '<filter id="suave" x="-20%" y="-20%" width="140%" height="140%"><feGaussianBlur in="SourceAlpha" stdDeviation="1.6"/><feOffset dy="1.6"/><feComponentTransfer><feFuncA type="linear" slope=".55"/></feComponentTransfer><feMerge><feMergeNode/><feMergeNode in="SourceGraphic"/></feMerge></filter>')
        self.def_("halo", '<filter id="halo" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="4"/></filter>')
        self.def_("halo2", '<filter id="halo2" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="1.6"/></filter>')
        self.def_("brillo", '<filter id="brillo" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="2.4" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>')
        hueco = (f'<circle cx="{C}" cy="{C}" r="{contorno.R}" fill="#000"/>' if contorno.tipo == "perfil"
                 else f'<path d="{contorno.camino(0)}" fill="#000"/>')
        self.def_("hueco", f'<mask id="hueco" maskUnits="userSpaceOnUse" x="-30" y="-30" width="300" height="380"><rect x="-30" y="-30" width="300" height="380" fill="#fff"/>{hueco}</mask>')

    def id(self, prefijo):
        self._n += 1
        return f"{prefijo}{self._n}"

    def def_(self, clave, texto):
        self.defs.setdefault(clave, texto)
        return clave

    def __iadd__(self, capa):
        self.capas.append(capa)
        return self

    def atras(self, capa):
        self.fondo.append(capa)

    # ---- materiales ----
    def mat(self, nombre, rot=35):
        """Id del degradado de un material (lo crea la primera vez)."""
        clase, c = MATERIALES[nombre]
        gid = f"m-{nombre}-{rot}"
        if clase == "metal":
            stops = [(0, c[1]), (.16, c[0]), (.32, c[1]), (.52, c[2]), (.68, c[3]), (.82, c[4]), (1, c[2])]
            self.def_(gid, f'<linearGradient id="{gid}" gradientTransform="rotate({rot} .5 .5)">' + "".join(
                f'<stop offset="{o}" stop-color="{col}"/>' for o, col in stops) + "</linearGradient>")
        elif clase == "cristal":
            self.def_(gid, f'<linearGradient id="{gid}" gradientTransform="rotate({rot} .5 .5)"><stop offset="0" stop-color="{c[0]}"/><stop offset=".3" stop-color="{c[1]}"/>'
                           f'<stop offset=".7" stop-color="{c[2]}"/><stop offset="1" stop-color="{c[3]}"/></linearGradient>')
        elif clase == "madera":
            self.def_(gid, f'<linearGradient id="{gid}" gradientTransform="rotate({rot} .5 .5)"><stop offset="0" stop-color="{c[1]}"/><stop offset=".35" stop-color="{c[4]}"/>'
                           f'<stop offset=".6" stop-color="{c[2]}"/><stop offset=".85" stop-color="{c[1]}"/><stop offset="1" stop-color="{c[3]}"/></linearGradient>')
        else:  # piedra, marmol, cuero, lava, nacar, ceramica
            self.def_(gid, f'<radialGradient id="{gid}" cx=".35" cy=".3" r=".95"><stop offset="0" stop-color="{c[0]}"/><stop offset=".35" stop-color="{c[1]}"/>'
                           f'<stop offset=".75" stop-color="{c[2]}"/><stop offset="1" stop-color="{c[3]}"/></radialGradient>')
        return f"url(#{gid})"

    def color(self, nombre, i=1):
        return MATERIALES[nombre][1][i]

    def textura(self, nombre):
        """Filtro de textura del material (o None)."""
        clase, c = MATERIALES[nombre]
        t = {"metal": "grano", "madera": "vetas", "piedra": "piedra", "marmol": "marmol", "cuero": "piel",
             "lava": "grietas", "nacar": "iris", "cristal": None, "ceramica": "esmalte"}[clase]
        if nombre in ("bronce", "cobre", "hierro", "estano"):
            t = "martillado"
        if t is None:
            return None
        tid = f"t-{t}-{nombre}"
        oscuro = c[3]
        r, g, b = (int(oscuro[i:i + 2], 16) / 255 for i in (1, 3, 5))
        defs = {
            "grano": f'<feTurbulence type="fractalNoise" baseFrequency=".95" numOctaves="2" seed="2"/><feColorMatrix values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  0 0 0 -1.2 .62"/>',
            "martillado": f'<feTurbulence type="fractalNoise" baseFrequency=".28" numOctaves="2" seed="4"/><feColorMatrix values="0 0 0 0 {r:.2f}  0 0 0 0 {g:.2f}  0 0 0 0 {b:.2f}  0 0 0 2.2 -1.05"/>',
            "piedra": f'<feTurbulence type="fractalNoise" baseFrequency=".09" numOctaves="4" seed="9"/><feColorMatrix values="0 0 0 0 {r:.2f}  0 0 0 0 {g:.2f}  0 0 0 0 {b:.2f}  0 0 0 2.4 -1.1"/>',
            "marmol": f'<feTurbulence type="turbulence" baseFrequency=".018 .045" numOctaves="4" seed="6"/><feColorMatrix values="0 0 0 0 {r:.2f}  0 0 0 0 {g:.2f}  0 0 0 0 {b:.2f}  -3.2 0 0 0 1.1"/>',
            "vetas": f'<feTurbulence type="fractalNoise" baseFrequency=".85 .035" numOctaves="3" seed="7"/><feColorMatrix values="0 0 0 0 {r:.2f}  0 0 0 0 {g:.2f}  0 0 0 0 {b:.2f}  0 0 0 2.6 -1.05"/>',
            "piel": f'<feTurbulence type="fractalNoise" baseFrequency=".6" numOctaves="3" seed="12"/><feColorMatrix values="0 0 0 0 {r:.2f}  0 0 0 0 {g:.2f}  0 0 0 0 {b:.2f}  0 0 0 1.8 -.8"/>',
            "grietas": '<feTurbulence type="turbulence" baseFrequency=".08" numOctaves="2" seed="5"><animate attributeName="baseFrequency" values=".08;.092;.08" dur="5s" repeatCount="indefinite"/></feTurbulence><feColorMatrix values="0 0 0 0 1  0 0 0 0 .62  0 0 0 0 .12  -9 0 0 0 1.5"/>',
            "iris": '<feTurbulence type="fractalNoise" baseFrequency=".03" numOctaves="2" seed="8"/><feColorMatrix type="hueRotate" values="0"><animate attributeName="values" values="0;360" dur="9s" repeatCount="indefinite"/></feColorMatrix><feColorMatrix values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 0 .5"/>',
            "esmalte": '<feTurbulence type="fractalNoise" baseFrequency=".5" numOctaves="1" seed="3"/><feColorMatrix values="0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  0 0 0 -2 1.05"/>',
        }[t]
        if t in ("grietas", "iris"):
            self.animado = True
        self.def_(tid, f'<filter id="{tid}" x="0" y="0" width="100%" height="100%" filterUnits="objectBoundingBox">{defs}<feComposite in2="SourceAlpha" operator="in"/></filter>')
        return tid

    def svg(self, titulo):
        ct = self.ct
        par = ' preserveAspectRatio="none"' if ct.tipo == "personaje" else ""
        cuerpo = "\n".join(self.fondo + self.capas)
        return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{ct.vista}" width="{ct.ancho}" height="{ct.alto}"{par} role="img" aria-label="{titulo}">\n'
                f'<title>{titulo}</title>\n<defs>{"".join(self.defs.values())}</defs>\n<g mask="url(#hueco)">\n{cuerpo}\n</g>\n</svg>\n')


# ---------------------------------------------------------------------------
# Gemas
# ---------------------------------------------------------------------------
def gema(lz, x, y, r, tipo="rubi", rot=0, talla="brillante", destello=False):
    claro, medio, oscuro = GEMAS[tipo]
    gid = lz.def_(f"gr-{tipo}", f'<radialGradient id="gr-{tipo}" cx=".4" cy=".35" r=".7"><stop offset="0" stop-color="#fff"/><stop offset=".35" stop-color="{claro}"/><stop offset=".7" stop-color="{medio}"/><stop offset="1" stop-color="{oscuro}"/></radialGradient>')
    pts = lambda ps: " ".join(f"{f(a)},{f(b)}" for a, b in ps)
    out = [f'<g transform="translate({f(x)} {f(y)}) rotate({f(rot)})">']
    if talla == "cabujon":
        out.append(f'<ellipse rx="{f(r)}" ry="{f(r * .82)}" fill="url(#{gid})" stroke="{oscuro}" stroke-width=".8"/>'
                   f'<ellipse cx="{f(-r * .3)}" cy="{f(-r * .32)}" rx="{f(r * .32)}" ry="{f(r * .18)}" fill="#fff" opacity=".8" transform="rotate(-30 {f(-r * .3)} {f(-r * .32)})"/>')
    elif talla == "lagrima":
        out.append(f'<path d="M0 {f(-r * 1.4)}C{f(r * .9)} {f(-r * .4)} {f(r)} {f(r * .6)} 0 {f(r)}C{f(-r)} {f(r * .6)} {f(-r * .9)} {f(-r * .4)} 0 {f(-r * 1.4)}Z" fill="url(#{gid})" stroke="{oscuro}" stroke-width=".8"/>'
                   f'<path d="M0 {f(-r * 1.4)}L0 {f(r)}M{f(-r * .8)} 0L{f(r * .8)} 0" stroke="#fff" stroke-opacity=".35" stroke-width=".6"/>'
                   f'<ellipse cx="{f(-r * .3)}" cy="{f(-r * .2)}" rx="{f(r * .18)}" ry="{f(r * .35)}" fill="#fff" opacity=".75"/>')
    elif talla == "baguette":
        w, h = r * 1.5, r * .8
        out.append(f'<rect x="{f(-w)}" y="{f(-h)}" width="{f(2 * w)}" height="{f(2 * h)}" fill="{oscuro}"/>'
                   f'<rect x="{f(-w * .7)}" y="{f(-h * .5)}" width="{f(w * 1.4)}" height="{f(h)}" fill="url(#{gid})"/>'
                   f'<path d="M{f(-w)} {f(-h)}L{f(-w * .7)} {f(-h * .5)}M{f(w)} {f(-h)}L{f(w * .7)} {f(-h * .5)}M{f(-w)} {f(h)}L{f(-w * .7)} {f(h * .5)}M{f(w)} {f(h)}L{f(w * .7)} {f(h * .5)}" stroke="{claro}" stroke-width=".6" opacity=".8"/>')
    else:
        n = 8
        ext = [(r * math.cos(math.radians(i * 45 + 22.5)), r * math.sin(math.radians(i * 45 + 22.5))) for i in range(n)]
        mesa = [(r * .5 * math.cos(math.radians(i * 45 + 22.5)), r * .5 * math.sin(math.radians(i * 45 + 22.5))) for i in range(n)]
        out.append(f'<polygon points="{pts(ext)}" fill="{oscuro}" stroke="#000" stroke-opacity=".55" stroke-width=".7"/>')
        for i in range(n):
            j = (i + 1) % n
            out.append(f'<polygon points="{pts([ext[i], ext[j], mesa[j], mesa[i]])}" fill="{[claro, medio, oscuro, medio][i % 4]}" opacity=".92"/>')
        out.append(f'<polygon points="{pts(mesa)}" fill="url(#{gid})"/>'
                   f'<path d="M{f(-r * .25)} {f(-r * .32)}L{f(r * .05)} {f(-r * .42)}L{f(-r * .05)} {f(-r * .1)}Z" fill="#fff" opacity=".85"/>')
    if destello:
        lz.animado = True
        out.append(f'<path d="M0 {f(-r * 1.1)}Q{f(r * .1)} {f(-r * .1)} {f(r * 1.1)} 0Q{f(r * .1)} {f(r * .1)} 0 {f(r * 1.1)}Q{f(-r * .1)} {f(r * .1)} {f(-r * 1.1)} 0Q{f(-r * .1)} {f(-r * .1)} 0 {f(-r * 1.1)}Z" fill="#fff" opacity="0">'
                   f'<animate attributeName="opacity" values="0;0;1;0;0" keyTimes="0;.7;.8;.9;1" dur="{3.5 + (x * 7 % 3):.1f}s" repeatCount="indefinite"/></path>')
    out.append("</g>")
    return "".join(out)


def engaste(lz, x, y, r, metal="oro", rot=0, garras=4):
    m = lz.mat(metal)
    out = [f'<g transform="translate({f(x)} {f(y)}) rotate({f(rot)})" filter="url(#relieve)"><circle r="{f(r + 3)}" fill="{m}"/>']
    for k in range(garras):
        out.append(f'<path transform="rotate({k * 360 / garras + 45})" d="M-2 {f(-r - 3.5)}Q0 {f(-r - 6.5)} 2 {f(-r - 3.5)}L1.1 {f(-r + 2)}H-1.1Z" fill="{m}"/>')
    out.append("</g>")
    return "".join(out)


def joya(lz, x, y, r, tipo="rubi", metal="oro", rot=0, talla="brillante", destello=False):
    return engaste(lz, x, y, r, metal, rot) + gema(lz, x, y, r, tipo, rot, talla, destello)
