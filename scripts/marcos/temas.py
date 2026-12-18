"""Los 60 temas de marco (12 por rareza). Cada uno se dibuja igual en el
contorno redondo (perfil) y en el rectangular (personaje).

La rareza no es un color: se nota en la complejidad, el brillo y el
movimiento. Los ultrararos van todos animados."""
from nucleo import f, fuera, gema, joya
from piezas import (alas, astas, aura, aurora, aro, brujula, cadena, calavera, calaveras, cartas, chispas, cinta_titulo, circulo_arcano,
                    conchas, coral, corona, cristales, cuernos, dado, engranajes, enredadera, escarabajo, escudo_heraldico, espadas,
                    estrellas_fijas, fantasmas, flores, fuego_fatuo, gemas, gotas, halo_crest, hoja, huesos, laud, libro, llamas, luna,
                    matraces, monedas, nautilus, niebla, notas, ojo, olas, orbes, panal, particulas, perlas, placa, plumas, raices,
                    rama_laurel, rayos, reflejo, reloj_arena, reloj_crest, remaches, remate_gema, remolino, runas, sello_lacre, serpiente,
                    setas, sol, telarana, velas, teselas, tentaculos, vidriera, ESQUINAS, grad_hoja)

TEMAS = {r: [] for r in ("comun", "raro", "epico", "legendario", "ultrararo")}


def tema(rareza, nombre):
    def reg(fn):
        TEMAS[rareza].append((nombre, fn))
        return fn
    return reg


# ===========================================================================
# COMÚN — un material, una idea, sin movimiento
# ===========================================================================
@tema("comun", "Aro del Herrero")
def _(lz):
    placa(lz, "hierro", 17, "poligono", n=10)
    remaches(lz, 9, 10, "hierro", 2.6)
    aro(lz, 0, 3.5, "acero_azul")


@tema("comun", "Corteza de Abedul")
def _(lz):
    placa(lz, "abedul", 15, "roca", amp=2.5, semilla=8)
    import random
    rnd = random.Random(4)
    lz += "".join(f'<path transform="translate({f(x)} {f(y)}) rotate({f(a)})" d="M{-rnd.randint(3, 7)} 0H{rnd.randint(3, 7)}" stroke="#2a221a" stroke-width="{rnd.choice((1.2, 1.8, 2.4))}" stroke-linecap="round" opacity=".8"/>'
                  for x, y, a in lz.ct.puntos(7.5, 34))
    rel = grad_hoja(lz, ("#fff4a0", "#e8c23a", "#9a7a10"))
    x, y, a = lz.ct.ancla("si", 12)
    lz += f'<g filter="url(#suave)">{hoja(x, y, -30, 16, 7, rel, "#fff6c0", "corazon")}{hoja(x + 6, y + 2, 20, 13, 6, rel, "#fff6c0", "corazon")}</g>'


@tema("comun", "Terracota del Alfarero")
def _(lz):
    aro(lz, 0, 16, "terracota", "greca", color="#2a1206")
    aro(lz, 16, 20, "arenisca")
    aro(lz, -1, 2, "arenisca")


@tema("comun", "Cuerda de Marinero")
def _(lz):
    aro(lz, 0, 11, "mimbre", "cordon")
    x, y, _ = lz.ct.ancla("abajo", 6)
    lz += (f'<g transform="translate({f(x)} {f(y)})" filter="url(#suave)" fill="none" stroke="#c8a868" stroke-width="4" stroke-linecap="round">'
           '<path d="M-14 0C-22 -12 -6 -14 0 0C6 -14 22 -12 14 0"/><path d="M0 0L-6 16M0 0L6 16"/></g>'
           f'<g transform="translate({f(x)} {f(y)})" fill="none" stroke="#7a5a20" stroke-width="1" opacity=".6"><path d="M-14 0C-22 -12 -6 -14 0 0C6 -14 22 -12 14 0"/></g>')


@tema("comun", "Cobre Batido")
def _(lz):
    placa(lz, "cobre", 19, "festón", amp=4, paso=17)
    aro(lz, 0, 5, "cobre", "cuentas")


@tema("comun", "Piedra del Camino")
def _(lz):
    placa(lz, "granito", 19, "roca", amp=5, semilla=2)
    import random
    rnd = random.Random(9)
    lz += "".join(f'<circle cx="{f(x)}" cy="{f(y)}" r="{rnd.uniform(1.4, 3.4):.1f}" fill="{rnd.choice(("#5a8a3a", "#4a7a2a", "#7aa04a"))}" opacity=".9"/>'
                  for x, y, _ in lz.ct.puntos(14, 18) if rnd.random() < .6)


@tema("comun", "Cuero Curtido")
def _(lz):
    aro(lz, 0, 15, "cuero")
    lz += "".join(f'<path d="{lz.ct.camino(d)}" fill="none" stroke="#f0d8b0" stroke-width="1.1" stroke-dasharray="4 3" opacity=".85"/>' for d in (3, 12))
    x, y, _ = lz.ct.ancla("abajo", 7.5)
    lz += (f'<g transform="translate({f(x)} {f(y)})" filter="url(#relieve)"><rect x="-9" y="-9" width="18" height="18" rx="2.5" fill="none" stroke="{lz.mat("bronce")}" stroke-width="3.4"/>'
           f'<path d="M0 -8V8" stroke="{lz.mat("bronce")}" stroke-width="2.4"/></g>')


@tema("comun", "Pizarra Rúnica")
def _(lz):
    placa(lz, "pizarra", 19, "poligono", n=6, rot=30)
    runas(lz, 9.5, "#cfe0ee", 8)


@tema("comun", "Hueso Tallado")
def _(lz):
    aro(lz, 0, 12, "hueso", "ovas")
    x, y, _ = lz.ct.ancla("abajo", 14)
    lz += f'<g filter="url(#suave)">{calavera(x, y, .9)}</g>'


@tema("comun", "Mimbre Trenzado")
def _(lz):
    teselas(lz, 0, 15, ["#e0c080", "#c8a060", "#a88040", "#d8b470"], filas=2, lineas="#5a4420")
    aro(lz, 15, 18, "mimbre")
    flores(lz, 18, [0], 9, ["#ffffff", "#f2ecd8"], "#f0b020", "margarita")


@tema("comun", "Hojalata del Calderero")
def _(lz):
    placa(lz, "estano", 17, "poligono", n=12)
    aro(lz, 0, 5, "estano", "puntos")
    remaches(lz, 12, 12, "estano", 2)


@tema("comun", "Arcilla Azul")
def _(lz):
    aro(lz, 0, 15, "ceramica_azul")
    flores(lz, 7.5, [i * 45 for i in range(8)], 8, ["#f6faff", "#dce8ff"], "#f0c040", "margarita")
    lz += f'<path d="{lz.ct.camino(15)}" fill="none" stroke="#f6faff" stroke-width="1.4"/>'


# ===========================================================================
# RARO — dos materiales, varios adornos, algún brillo
# ===========================================================================
@tema("raro", "Ojo de Buey del Corsario")
def _(lz):
    espadas(lz, 24, "acero_azul", "laton")
    aro(lz, 0, 15, "laton")
    remaches(lz, 7.5, 12, "laton", 2.6)
    aro(lz, 15, 22, "roble", "estriado")
    x, y, _ = lz.ct.ancla("arriba", 22)
    lz += f'<g filter="url(#suave)">{calavera(x, y, 1.2)}</g>'


@tema("raro", "Vidriera de la Abadía")
def _(lz):
    placa(lz, "hierro", 28, "ojiva", d0=19)
    vidriera(lz, 0, 19, ["#d01a2a", "#1a4ad0", "#f0b020", "#1a9a4a", "#8a2ad0", "#e8f0ff"])


@tema("raro", "Telar de la Viuda")
def _(lz):
    aro(lz, 0, 7, "plata", "cuentas")
    telarana(lz, ESQUINAS, 5, "#e6ecf2", 48)
    gemas(lz, 7, ["abajo"], "onix", 5, "plata")


@tema("raro", "Jardín de Rosas")
def _(lz):
    aro(lz, 0, 4, "oro_rosa")
    enredadera(lz, 9, ("#a8e07a", "#3a8a2a", "#14400a"), "#2a3a12", 1.2)
    flores(lz, 10, [0, 60, 120, 180, 240, 300], 11, ["#ff5a6a", "#d81a34", "#8a0a1e"], "#5a0010")


@tema("raro", "Mosaico de Teselas")
def _(lz):
    teselas(lz, 0, 18, ["#2ec6b4", "#1a6ab0", "#f0c040", "#f6f0e0", "#0a3a6a"], filas=2)
    aro(lz, 18, 22, "oro")
    gemas(lz, 22, ["arriba", "abajo", "izq", "der"], "turquesa", 5, "oro", "cabujon")


@tema("raro", "Engranajes del Gnomo")
def _(lz):
    engranajes(lz, [("arriba", 22, 22, 14), ("sd", 18, 17, 11), ("si", 18, 17, 11), ("id", 16, 14, 9), ("ii", 16, 14, 9), ("abajo", 20, 18, 12)], "laton")
    aro(lz, 0, 10, "cobre", "estriado")
    remaches(lz, 5, 16, "laton", 1.6)


@tema("raro", "Bosque de Setas")
def _(lz):
    aro(lz, 0, 11, "roble")
    enredadera(lz, 6, ("#c8f0a0", "#5aa03a", "#1a4a10"), "#3a2a12", .8, "corazon", 9)
    setas(lz, [lz.ct.ancla(k, 9) for k in ("abajo", "ii", "id")])


@tema("raro", "Corona de Astas")
def _(lz):
    astas(lz, 8, tam=1.05)
    aro(lz, 0, 10, "cuero", "cordon")
    enredadera(lz, 12, ("#ffd27a", "#e06a1a", "#7a2a06"), "#4a2a10", .9, "roble", 13)
    gemas(lz, 6, ["abajo"], "granate", 5, "bronce")


@tema("raro", "Concha del Arrecife")
def _(lz):
    coral(lz, 14, [160, 180, 200])
    aro(lz, 0, 11, "nacar")
    perlas(lz, 13.5, 2.6)
    conchas(lz, 16, ["arriba", "ii", "id"], 1.0)


@tema("raro", "Escudo del Paladín")
def _(lz):
    espadas(lz, 20, "plata", "oro")
    placa(lz, "acero_azul", 21, "escudo")
    aro(lz, 0, 6, "oro", "cuentas")
    remate_gema(lz, 14, 8, "zafiro", "oro", "brillante", True, False)


@tema("raro", "Panal de la Reina")
def _(lz):
    panal(lz, 0, 22, "ambar", "#6a3a06", abejas=2)
    aro(lz, -1, 2.5, "oro")


@tema("raro", "Brújula del Cartógrafo")
def _(lz):
    aro(lz, 0, 15, "pergamino")
    runas(lz, 7.5, "#5a3a18", 7, texto="N · NE · E · SE · S · SO · O · NO · ")
    aro(lz, 15, 19, "laton")
    brujula(lz, 16)


# ===========================================================================
# ÉPICO — capas, resplandor y algo de movimiento
# ===========================================================================
@tema("epico", "Círculo del Invocador")
def _(lz):
    aura(lz, 8, 34, "#9a5aff", .35, True)
    circulo_arcano(lz, 30, "#c8a0ff", 7, 3, 70)
    aro(lz, 0, 14, "obsidiana")
    runas(lz, 7, "#d8b8ff", 8, True, 40, 1, True)
    gemas(lz, 14, [0, 120, 240], "amatista", 5, "plata", destello=True)


@tema("epico", "Reloj del Alquimista")
def _(lz):
    engranajes(lz, [("si", 18, 12, 9), ("sd", 18, 12, 9)], "cobre", animado=True)
    aro(lz, 0, 14, "laton", "estriado")
    runas(lz, 7, "#3a2a10", 7, texto="XII · I · II · III · IIII · V · VI · VII · VIII · IX · X · XI · ")
    reloj_crest(lz, 16, "laton")
    matraces(lz, 14, ("izq", "der"))


@tema("epico", "Plumas del Chamán")
def _(lz):
    plumas(lz, 12, [145, 162, 180, 198, 215], [("#ffffff", "#c84a2a", "#3a1206"), ("#f6f0e0", "#2a6ab0", "#0a1a3a"), ("#fff6d0", "#e0a020", "#5a3a06")], 40, 8.5, True)
    aro(lz, 0, 11, "cuero", "cordon")
    perlas(lz, 13, 2.4, "turquesa")
    remate_gema(lz, 14, 7, "turquesa", "plata", "cabujon", False)


@tema("epico", "Tormenta en Botella")
def _(lz):
    niebla(lz, 4, 34, "#9ab0d0", .5)
    aura(lz, 6, 30, "#5aa0ff", .3, True)
    aro(lz, 0, 11, "acero_azul")
    rayos(lz, 10, 4, "#bfe8ff", 34)
    gemas(lz, 11, ["arriba", "abajo"], "aguamarina", 5, "plata", destello=True)


@tema("epico", "Mariposas Lunares")
def _(lz):
    alas(lz, 8, "mariposa", ("#d8f0ff", "#7a9aff", "#1a1a6a"), 1.45, True)
    aro(lz, 0, 8, "plata", "cuentas")
    enredadera(lz, 11, ("#e8f6ff", "#a8c8e8", "#4a6a8a"), "#5a6a80", .8, "lanza", 10)
    estrellas_fijas(lz, 22, 40, 10, "#e8f0ff", 4)
    particulas(lz, 10, "estrella", "#e8f0ff")


@tema("epico", "Geoda de Amatista")
def _(lz):
    aura(lz, 8, 30, "#b060ff", .3)
    cristales(lz, 10, 14, "amatista", (14, 30))
    placa(lz, "granito", 12, "roca", amp=2, semilla=5)
    aro(lz, 0, 5, "amatista")
    chispas(lz, 14, 34, 7, "#f4e0ff")


@tema("epico", "Velas del Réquiem")
def _(lz):
    aro(lz, 0, 14, "marmol_negro")
    calaveras(lz, 7, 10, .52)
    velas(lz, 14, ["arriba", "si", "sd", "ii", "id"])
    gotas(lz, 14, 4, ("#f3ead6", "#b8a888"), 12)


@tema("epico", "Marea de Medianoche")
def _(lz):
    aro(lz, 0, 10, "lapislazuli")
    perlas(lz, 5, 2.2)
    olas(lz, 13, ("#e8fbff", "#3a8ad0", "#0a2a5a"))
    particulas(lz, 12, "burbuja", "#bfe8ff", subir=True)
    luna(lz, 22, "plata")


@tema("epico", "Bestiario del Bardo")
def _(lz):
    rama_laurel(lz, 12, ("#d8f0a0", "#6aa03a", "#1a4a10"), 14, "#a0202a")
    aro(lz, 0, 9, "cerezo")
    laud(lz, 14)
    notas(lz, 6, "#ffe08a", 28)
    cinta_titulo(lz, 10, ("#2a5ab0", "#0a2a6a"))


@tema("epico", "Huerto de las Hadas")
def _(lz):
    aro(lz, 0, 6, "oro_rosa")
    enredadera(lz, 9, ("#e0ffb0", "#7ac04a", "#2a5a10"), "#3a5a1a", 1.0, "corazon", 10)
    flores(lz, 10, [30, 100, 160, 220, 290], 9, ["#ffd0f0", "#ff8ad0", "#c03a8a"], "#fff0a0", "margarita")
    setas(lz, [lz.ct.ancla("abajo", 8)], ("#c8a0ff", "#8a4ad0", "#3a1070"), tam=.75)
    fuego_fatuo(lz, 6, ("#fff0ff", "#ff9ae8", "#c040a0"), 20)
    particulas(lz, 8, "petalo", "#ffc0e8")


@tema("epico", "Sello del Archivero")
def _(lz):
    aro(lz, 0, 15, "pergamino")
    runas(lz, 7.5, "#5a3018", 7, True, 60, 1, texto="SCRIPTA MANENT · VERBA VOLANT · ")
    aro(lz, 15, 18, "cuero")
    libro(lz, 15)
    sello_lacre(lz, 16)


@tema("epico", "Fuego Fatuo del Pantano")
def _(lz):
    niebla(lz, 4, 30, "#3a6a4a", .55)
    raices(lz, 10, "#3a2a18", 7, 30)
    aro(lz, 0, 10, "verdin")
    enredadera(lz, 6, ("#a0d070", "#3a7a2a", "#0a3010"), "#2a3a1a", .7, "lanza", 9)
    fuego_fatuo(lz, 7, ("#e8ffe0", "#8aff6a", "#2a9a3a"), 20)


# ===========================================================================
# LEGENDARIO — piezas maestras con brillo que recorre el metal
# ===========================================================================
@tema("legendario", "Dragón de Jade")
def _(lz):
    aura(lz, 6, 30, "#3aff9a", .25)
    aro(lz, 0, 9, "oro", "cuentas")
    serpiente(lz, 15, "jade", "#ffd23a", 9, 16)
    perlas(lz, 4.5, 2)
    remate_gema(lz, 34, 6, "perla", "oro", "cabujon", True, False)
    reflejo(lz, 0, 9)
    chispas(lz, 10, 36, 8, "#f0fff4")


@tema("legendario", "Halo del Serafín")
def _(lz):
    alas(lz, 12, "plumas", ("#ffffff", "#f2ecd8", "#b8a878"), 1.3, True)
    aura(lz, 4, 28, "#fff2b0", .4, True)
    aro(lz, 0, 11, "oro_blanco", "cuentas")
    halo_crest(lz, 22)
    gemas(lz, 11, ["abajo", "izq", "der"], "diamante", 5, "oro_blanco", destello=True)
    reflejo(lz, 0, 11)


@tema("legendario", "Corona del Rey Enano")
def _(lz):
    aro(lz, 0, 13, "oro", "ovas")
    aro(lz, 13, 21, "bronce")
    runas(lz, 17, "#2a1606", 7, texto="ᛞᚹᚨᚱᚠ ᛖᚾᛞᚢᚱ ᚦᚢᚱᛁᚾ ")
    corona(lz, 20, "oro", "rubi", 5, 1.15)
    gemas(lz, 17, ["si", "sd", "ii", "id"], "rubi", 5, "oro", destello=True)
    gemas(lz, 17, ["abajo"], "esmeralda", 6, "oro", "baguette")
    reflejo(lz, 0, 13)


@tema("legendario", "Trono de Escarcha")
def _(lz):
    aura(lz, 6, 30, "#9ad8ff", .35, True)
    cristales(lz, 12, 18, "hielo", (12, 32), 7)
    aro(lz, 0, 12, "hielo")
    aro(lz, 12, 15, "plata")
    remate_gema(lz, 24, 8, "diamante", "plata", "brillante", True)
    particulas(lz, 14, "nieve", "#ffffff")
    reflejo(lz, 0, 12)


@tema("legendario", "Sol Invicto")
def _(lz):
    aura(lz, 10, 34, "#ffc040", .35, True)
    placa(lz, "oro", 25, "estrella", n=24, amp=11)
    aro(lz, 0, 9, "oro_rosa", "cuentas")
    sol(lz, 24, "oro", 18, 40, True)
    gemas(lz, 14, [90, 180, 270], "topacio", 5, "oro", destello=True)
    reflejo(lz, 0, 18)


@tema("legendario", "Nautilus Abisal")
def _(lz):
    tentaculos(lz, 10, ["ii", "id", "abajo"], ("#3ab0b0", "#0a4a5a", "#a0fff0"), .8, "#c8fff6")
    aro(lz, 0, 11, "nacar")
    perlas(lz, 13.5, 2.6, "perla")
    conchas(lz, 15, ["izq", "der", "ii", "id"], .85, ("#f0fffa", "#8ae0d0", "#2a7a70"))
    chispas(lz, 12, 34, 8, "#c8fff6")
    nautilus(lz, 14, "nacar", "#c46a3a", "arriba", 1.25)
    reflejo(lz, 0, 11)


@tema("legendario", "Bóveda Celeste")
def _(lz):
    aura(lz, 6, 32, "#3a4ab0", .45)
    aro(lz, 0, 13, "lapislazuli")
    estrellas_fijas(lz, 2, 12, 16, "#f3cb52", 6)
    aro(lz, 13, 16, "oro")
    circulo_arcano(lz, 24, "#f3cb52", 8, 3, 140, .9)
    orbes(lz, 28, 3, 22, ("#ffffff", "#9ac8ff", "#3a5ad0"), 5)
    luna(lz, 22, "oro")
    chispas(lz, 18, 40, 10, "#fff6d0")


@tema("legendario", "Árbol del Mundo")
def _(lz):
    raices(lz, 12, "#5a3a1a", 9, 36)
    aro(lz, 0, 12, "roble", "estriado")
    rama_laurel(lz, 15, ("#e0ffb0", "#4aa03a", "#0a4a10"), 17, "#ffd23a")
    remate_gema(lz, 16, 9, "esmeralda", "oro", "brillante", True)
    chispas(lz, 14, 36, 8, "#e8ffb0")
    reflejo(lz, 0, 12)


@tema("legendario", "Grifo Imperial")
def _(lz):
    alas(lz, 14, "plumas", ("#fff6d0", "#e0a828", "#6a4006"), 1.3, True)
    aro(lz, 0, 12, "oro", "ovas")
    escudo_heraldico(lz, 18, ("#a0101e", "#1a3a8a"), "#f3cb52", "oro", "leon")
    cinta_titulo(lz, 10, ("#a0101e", "#500008"))
    reflejo(lz, 0, 12)
    chispas(lz, 12, 34, 6)


@tema("legendario", "Escarabajo del Desierto")
def _(lz):
    teselas(lz, 0, 14, ["#1a3aa0", "#f3cb52", "#2ec6b4", "#1a3aa0", "#c84a2a"], filas=1, lineas="#5c3b07")
    aro(lz, 14, 18, "oro")
    aro(lz, -1, 1.5, "oro")
    escarabajo(lz, 16, "oro", ("#1a4ab0", "#2ec6b4"), True)
    gemas(lz, 16, ["abajo", "ii", "id"], "turquesa", 5, "oro", "cabujon")
    reflejo(lz, 14, 18)


@tema("legendario", "Mesa del Tahúr")
def _(lz):
    aro(lz, 0, 13, "fieltro")
    aro(lz, 13, 17, "oro", "cuentas")
    cartas(lz, 14)
    monedas(lz, 14)
    for k, (nombre, rot) in enumerate((("izq", -18), ("der", 18))):
        x, y, _ = lz.ct.ancla(nombre, 18)
        lz += f'<g filter="url(#relieve)">{dado(lz, x, y, 1.0, rot=rot, numero=("20", "1")[k])}</g>'
    chispas(lz, 14, 34, 7, "#fff6c0")
    reflejo(lz, 13, 17)


@tema("legendario", "Jardín de Cerezos")
def _(lz):
    aro(lz, 0, 11, "ebano")
    aro(lz, 11, 14, "oro")
    enredadera(lz, 16, ("#c8f0a0", "#6aa03a", "#2a5010"), "#8a5a3a", .45, "lanza", 8, 5)
    flores(lz, 16, [i * 30 + 10 for i in range(12)], 10, ["#fff0f6", "#ffc0d8", "#e07aa0"], "#c0306a", "margarita")
    particulas(lz, 12, "petalo", "#ffc8dc")
    reflejo(lz, 11, 14)


# ===========================================================================
# ULTRARARO — todo animado
# ===========================================================================
@tema("ultrararo", "Fénix Renacido")
def _(lz):
    alas(lz, 12, "plumas", ("#fff6a0", "#ff8a1a", "#a01a06"), 1.05, True)
    llamas(lz, 12, 20)
    aro(lz, 0, 12, "lava")
    orbes(lz, 22, 3, 8)
    remate_gema(lz, 16, 8, "topacio", "oro", "brillante", True)
    particulas(lz, 14, "brasa", "#ffb040", subir=True)


@tema("ultrararo", "Señor de la Tormenta")
def _(lz):
    niebla(lz, 6, 38, "#4a5a7a", .65)
    aura(lz, 4, 30, "#4ac0ff", .4, True)
    aro(lz, 0, 12, "acero_azul", "estriado")
    runas(lz, 22, "#bfe8ff", 8, True, 18, -1, True)
    rayos(lz, 12, 6, "#bfe8ff", 40)
    orbes(lz, 8, 2, 5, ("#ffffff", "#bfe8ff", "#2a7ad0"), 4.5, -1)
    gemas(lz, 12, ["arriba"], "aguamarina", 7, "plata", destello=True)


@tema("ultrararo", "Ojo del Vacío")
def _(lz):
    remolino(lz, 4, 50, ("#6a1aa0", "#1a0a40", "#c04aff"), 16)
    tentaculos(lz, 8, ["si", "sd", "ii", "id"], ("#6a2a8a", "#200a30", "#d0a0ff"), .9)
    aro(lz, 0, 12, "obsidiana")
    runas(lz, 6, "#d8a0ff", 7, True, 24, 1, True)
    ojo(lz, 16, mat="obsidiana")


@tema("ultrararo", "Corazón de Volcán")
def _(lz):
    llamas(lz, 18, 22, paso=10)
    placa(lz, "lava", 20, "roca", amp=4, semilla=7)
    aro(lz, 0, 5, "obsidiana")
    gotas(lz, 18, 5, ("#ffb040", "#c42c0a"), 14)
    particulas(lz, 16, "brasa", "#ffa030", subir=True)
    remate_gema(lz, 20, 8, "rubi", "hierro", "brillante", True)


@tema("ultrararo", "Aurora Boreal")
def _(lz):
    aurora(lz, 8, 46)
    aro(lz, 0, 11, "hielo")
    aro(lz, 11, 14, "plata", "cuentas")
    cristales(lz, 14, 10, "hielo", (8, 18), 2)
    estrellas_fijas(lz, 26, 48, 14, "#ffffff", 3)
    particulas(lz, 14, "nieve", "#ffffff")
    chispas(lz, 14, 40, 8, "#bfffe8")


@tema("ultrararo", "Liche Eterno")
def _(lz):
    niebla(lz, 4, 36, "#2a6a5a", .6)
    aro(lz, 0, 13, "hueso", "ovas")
    calaveras(lz, 20, 8, .62, "#5affc8")
    fantasmas(lz, 34, 3, "#a8fff2", 14)
    runas(lz, 6.5, "#2a4a3a", 7, True, 30, -1)
    x, y, _ = lz.ct.ancla("arriba", 22)
    lz += f'<g filter="url(#suave)">{calavera(x, y, 1.5, brillo="#5affc8")}</g>'


@tema("ultrararo", "Leviatán de las Profundidades")
def _(lz):
    aura(lz, 4, 32, "#1ab0c0", .35, True)
    olas(lz, 24, ("#e8fbff", "#1a7aa0", "#04283a"))
    serpiente(lz, 14, "verdin", "#ff4a3a", 10, 17)
    aro(lz, 0, 6, "nacar")
    particulas(lz, 14, "burbuja", "#bfefff", subir=True)


@tema("ultrararo", "Nebulosa Estelar")
def _(lz):
    remolino(lz, 0, 56, ("#ff5ac8", "#5a4aff", "#3ae0ff"), 26, 4)
    aro(lz, 0, 9, "titanio")
    estrellas_fijas(lz, 12, 46, 18, "#ffffff", 9)
    orbes(lz, 22, 3, 14, ("#ffffff", "#ffd0f0", "#a040ff"), 5)
    chispas(lz, 10, 48, 12, "#ffffff")


@tema("ultrararo", "Espíritu del Bosque")
def _(lz):
    aura(lz, 4, 32, "#6aff7a", .3, True)
    astas(lz, 10, ("#f0ffe0", "#a0c880", "#3a5a2a"), 1.0)
    aro(lz, 0, 10, "roble")
    enredadera(lz, 12, ("#d0ff9a", "#4aa03a", "#0a4a10"), "#3a2a12", 1.1, "roble", 12)
    fuego_fatuo(lz, 7, ("#f0fff0", "#9aff8a", "#2a8a3a"), 22)
    particulas(lz, 12, "hoja", "#8ad04a")


@tema("ultrararo", "Reloj del Fin de los Tiempos")
def _(lz):
    engranajes(lz, [("si", 16, 14, 10), ("sd", 16, 14, 10), ("ii", 12, 11, 8), ("id", 12, 11, 8), ("abajo", 16, 13, 9)], "laton", animado=True)
    aro(lz, 0, 13, "ebano")
    runas(lz, 6.5, "#f3cb52", 7, True, 40, -1, True, "XII · XI · X · IX · VIII · VII · VI · V · IIII · III · II · I · ")
    aro(lz, 13, 16, "oro")
    reloj_arena(lz, 18, "oro")
    chispas(lz, 14, 36, 8, "#fff2c0")


@tema("ultrararo", "Prisma Arcoíris")
def _(lz):
    remolino(lz, 0, 40, ("#ff4a4a", "#ffd23a", "#3aff6a", "#3aa0ff", "#c04aff"), 20, 5)
    vidriera(lz, 0, 15, ["#ff3a4a", "#ff9a2a", "#ffe03a", "#3ad05a", "#2a8aff", "#8a3aff"], "#f2f2f8", animado=True)
    aro(lz, 15, 18, "oro_blanco")
    remate_gema(lz, 16, 9, "diamante", "oro_blanco", "brillante", True)
    chispas(lz, 14, 40, 12, "#ffffff")


@tema("ultrararo", "Sangre de Vampiro")
def _(lz):
    niebla(lz, 4, 34, "#6a0a1a", .55)
    alas(lz, 12, "murcielago", ("#7a2030", "#3a0612", "#100204", "#5a1020"), 1.0, True)
    aro(lz, 0, 11, "terciopelo")
    aro(lz, 11, 14, "plata")
    flores(lz, 13, [150, 180, 210], 10, ["#5a0010", "#2a0008", "#14000a"], "#000")
    gotas(lz, 14, 6, ("#ff2a3a", "#6a0010"), 16)
    remate_gema(lz, 16, 8, "granate", "plata", "lagrima", True)
