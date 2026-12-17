"""Recetas de marcos: cada una compone piezas de la biblioteca y sirve igual
para el marco redondo (perfil) y el rectangular (personaje).

Cada receta es (nombre, paleta, función). Las 11 de cada rareza se suman al
diseño hecho a mano que ocupa el puesto 1.
"""
from biblioteca import (a_cinta, a_cola, a_colgante, a_lagrimas, a_monedas, alas_fenix, alas_murcielago, alas_plumas, aura,
                        brasas, canal, centelleos, dragon, escamas, escuadras, espinas, espinas_trenzadas, esquirlas, gemas,
                        grabado, hiedra, laurel, lava, llamas, metal, niebla, orbes, r_calavera, r_corona, r_copo, r_cristales,
                        r_cuernos, r_d20, r_gema, r_llama_corona, r_luna, r_ojo, r_sol, reflejo, remaches, runas, tentaculos,
                        trenzado, volutas)

DIAG = ("si", "sd", "ii", "id")
CRUZ = ("arriba", "der", "abajo", "izq")
LADOS = ("izq", "der")


# ---------------------------------------------------------------------------
# Común (verde): estáticos, nivel de los marcos v2
# ---------------------------------------------------------------------------
def c_jade(lz):
    metal(lz, 0, 10, "cuentas"); grabado(lz, 14); metal(lz, 18, 22); r_gema(lz, 22); gemas(lz, 20, LADOS, 5)


def c_hiedra(lz):
    metal(lz, 0, 12, "madera"); remaches(lz, 6, 14); hiedra(lz, 17); r_gema(lz, 14, 8); gemas(lz, 12, LADOS, 5)


def c_bronce(lz):
    metal(lz, 0, 8, "estriado"); canal(lz, 8, 11); metal(lz, 11, 17, "cuentas"); volutas(lz, 20); r_d20(lz, 18)


def c_musgo(lz):
    metal(lz, 0, 10, "martillado"); espinas(lz, 10, 9); remaches(lz, 5, 10); r_luna(lz, 14)


def c_guardabosques(lz):
    metal(lz, 0, 13, "madera"); escuadras(lz, 3); remaches(lz, 6.5, 16); a_cinta(lz, 14); r_gema(lz, 14, 8)


def c_runas(lz):
    metal(lz, 0, 7); canal(lz, 7, 15); runas(lz, 11); metal(lz, 15, 20, "cuentas"); r_gema(lz, 20); gemas(lz, 18, DIAG, 4.5)


def c_trenza(lz):
    metal(lz, 0, 5); trenzado(lz, 10, 4); metal(lz, 15, 19); gemas(lz, 17, DIAG, 5); r_sol(lz, 19)


def c_explorador(lz):
    metal(lz, 0, 14, "martillado"); remaches(lz, 7, 18); grabado(lz, 17.5); a_cinta(lz, 16); r_gema(lz, 16, 8.5)


def c_raices(lz):
    metal(lz, 0, 6, "madera"); espinas_trenzadas(lz, 11, 5); r_gema(lz, 18, 8); gemas(lz, 11, LADOS, 5)


def c_laurel(lz):
    metal(lz, 0, 7, "cuentas"); laurel(lz, 13); a_cinta(lz, 12); r_gema(lz, 14, 7)


def c_druida(lz):
    metal(lz, 0, 9, "cuentas"); hiedra(lz, 14); r_luna(lz, 16); gemas(lz, 9, DIAG, 4.5)


COMUN = [
    ("Anillo de Jade", "jade", c_jade), ("Hiedra del Bosque", "madera", c_hiedra), ("Bronce Estriado", "bronce", c_bronce),
    ("Corona de Musgo", "musgo", c_musgo), ("Escudo del Guardabosques", "madera", c_guardabosques),
    ("Runas Verdes", "jade", c_runas), ("Trenza Élfica", "esmeralda", c_trenza), ("Explorador", "bronce", c_explorador),
    ("Raíces Antiguas", "musgo", c_raices), ("Laurel de Jade", "jade", c_laurel), ("Luna del Druida", "esmeralda", c_druida),
]


# ---------------------------------------------------------------------------
# Raro (azul)
# ---------------------------------------------------------------------------
def r_escarcha(lz):
    metal(lz, 0, 8, "cuentas"); canal(lz, 8, 10); esquirlas(lz, 10, 15, "todo"); metal(lz, 10, 14, "estriado")
    a_lagrimas(lz, 14); r_copo(lz, 20); centelleos(lz, 4, 26, 14)


def r_zafiro(lz):
    aura(lz, 0, 28, "#3b8be8", .3)
    metal(lz, 0, 7); canal(lz, 7, 13); runas(lz, 10, True, brillo=True); metal(lz, 13, 19, "estriado")
    gemas(lz, 16, DIAG, 5, True); r_gema(lz, 20, 9)


def r_acero(lz):
    metal(lz, 0, 10, "martillado"); remaches(lz, 5, 16); metal(lz, 12, 18, "cuentas"); escuadras(lz, 4)
    reflejo(lz, 0, 10); r_corona(lz, 20); a_cinta(lz, 18)


def r_cobalto(lz):
    aura(lz, 0, 26, "#7fa8ff", .28, True)
    metal(lz, 0, 8); trenzado(lz, 13, 4.5); metal(lz, 18, 22, "cuentas"); r_luna(lz, 22); centelleos(lz, 2, 24, 12, "#cfe0ff")


def r_grifo(lz):
    alas_plumas(lz, 20)
    metal(lz, 0, 9, "cuentas"); canal(lz, 9, 17); runas(lz, 13); metal(lz, 17, 21); r_gema(lz, 21); a_colgante(lz, 21)


def r_tormenta(lz):
    aura(lz, 0, 30, "#8fc4ff", .35, True)
    metal(lz, 0, 10, "estriado"); espinas(lz, 10, 12, color="#cfe0ff"); remaches(lz, 5, 12); r_sol(lz, 16)
    centelleos(lz, 6, 28, 16, "#e8f2ff")


def r_glaciar(lz):
    metal(lz, 0, 10, "martillado"); esquirlas(lz, 10, 22, "esquinas"); metal(lz, 8, 12, "cuentas")
    r_cristales(lz, 14); a_lagrimas(lz, 12); centelleos(lz, 4, 24, 10)


def r_marina(lz):
    metal(lz, 0, 7); hiedra(lz, 12, .9); metal(lz, 17, 20); volutas(lz, 22, DIAG, .8); gemas(lz, 18, LADOS, 5.5)
    r_gema(lz, 20, 9); reflejo(lz, 0, 7)


def r_dado_azul(lz):
    metal(lz, 0, 8, "cuentas"); canal(lz, 8, 12); metal(lz, 12, 18, "estriado"); gemas(lz, 15, DIAG, 5)
    reflejo(lz, 12, 18); r_d20(lz, 20); a_cinta(lz, 18)


def r_boreal(lz):
    aura(lz, 0, 28, "#6fc4ff", .3, True)
    metal(lz, 0, 9); canal(lz, 9, 17); runas(lz, 13, True, color="#e6f6ff"); metal(lz, 17, 22, "cuentas")
    r_corona(lz, 22); a_cinta(lz, 20)


def r_leviatan(lz):
    escamas(lz, 5); metal(lz, 11, 17, "estriado"); gemas(lz, 14, DIAG, 5, True); r_cuernos(lz, 18); r_gema(lz, 18, 8)
    a_colgante(lz, 17)


RARO = [
    ("Escarcha Profunda", "hielo", r_escarcha), ("Zafiro Rúnico", "zafiro", r_zafiro), ("Guardián de Acero", "acero", r_acero),
    ("Cobalto Celeste", "cobalto", r_cobalto), ("Alas de Grifo", "plata", r_grifo), ("Ojo de la Tormenta", "zafiro", r_tormenta),
    ("Cristal Glaciar", "hielo", r_glaciar), ("Filigrana Marina", "plata", r_marina), ("Dado Celeste", "cobalto", r_dado_azul),
    ("Corona Boreal", "acero", r_boreal), ("Escamas de Leviatán", "zafiro", r_leviatan),
]


# ---------------------------------------------------------------------------
# Épico (morado)
# ---------------------------------------------------------------------------
def e_estelar(lz):
    niebla(lz, 0, 34, "#7a3fd0")
    metal(lz, 0, 8); canal(lz, 8, 16); runas(lz, 12, True, brillo=True); metal(lz, 16, 21, "cuentas")
    r_ojo(lz, 22); centelleos(lz, 2, 30, 18, "#f0dcff")


def e_amatista(lz):
    aura(lz, 0, 30, "#a070e8", .35, True)
    metal(lz, 0, 10, "cuentas"); espinas_trenzadas(lz, 15, 5); gemas(lz, 12, DIAG, 6, True); r_cristales(lz, 20)


def e_murcielago(lz):
    alas_murcielago(lz, 20, ("#1a0430", "#5a1fa0", "#c79bff"))
    metal(lz, 0, 9, "martillado"); escamas(lz, 13, True); r_calavera(lz, 20); a_colgante(lz, 18)


def e_grimorio(lz):
    metal(lz, 0, 7); canal(lz, 7, 13); runas(lz, 10, True); metal(lz, 13, 18, "estriado")
    runas(lz, 22, True, tam=7, dur=30, sentido=-1, brillo=True); orbes(lz, 22, 3, 11, ("#fff", "#e0c8ff", "#8a4ad0"))
    r_luna(lz, 24); a_cinta(lz, 22)


def e_kraken(lz):
    niebla(lz, 0, 30, "#5a1fa0")
    tentaculos(lz, 8); metal(lz, 0, 10, "cuentas"); canal(lz, 10, 13); metal(lz, 13, 16); r_gema(lz, 16, 10)
    gemas(lz, 14, ("izq", "der", "abajo"), 5, True)


def e_vacio(lz):
    aura(lz, 0, 26, "#6a3aa0", .4, True)
    metal(lz, 0, 10, "martillado"); espinas(lz, 10, 16); trenzado(lz, 5, 3); gemas(lz, 5, DIAG, 4.5, True)
    r_cuernos(lz, 16); r_gema(lz, 16, 8.5); centelleos(lz, 10, 30, 12, "#c79bff")


def e_luna(lz):
    aura(lz, 0, 30, "#c79bff", .3)
    metal(lz, 0, 8, "estriado"); laurel(lz, 14); orbes(lz, 6, 2, 12, ("#fff", "#e0c8ff", "#8a4ad0")); r_luna(lz, 18)
    a_cinta(lz, 14)


def e_vigilante(lz):
    metal(lz, 0, 6); escamas(lz, 10, True); metal(lz, 15, 20, "cuentas"); esquirlas(lz, 20, 16, "esquinas", "cristal")
    r_ojo(lz, 20); a_colgante(lz, 20)


def e_nigromante(lz):
    niebla(lz, 0, 34, "#3a1060")
    metal(lz, 0, 10, "martillado"); espinas(lz, 10, 11); remaches(lz, 5, 14); r_calavera(lz, 16); a_cinta(lz, 14)
    brasas(lz, 14, 16, "#d9a8ff")


def e_prisma(lz):
    metal(lz, 0, 8, "cuentas"); esquirlas(lz, 8, 14, "todo", "cristal"); metal(lz, 8, 12, "estriado")
    r_cristales(lz, 14, 1.2); reflejo(lz, 0, 8); centelleos(lz, 4, 28, 16, "#fff")


def e_serpiente(lz):
    aura(lz, 0, 30, "#a070e8", .3, True)
    metal(lz, 0, 8); canal(lz, 8, 10); dragon(lz, 14); gemas(lz, 9, ("izq", "der", "abajo"), 5, True)


EPICO = [
    ("Abismo Estelar", "obsidiana", e_estelar), ("Corona de Amatista", "amatista", e_amatista),
    ("Alas de la Noche", "obsidiana", e_murcielago), ("Grimorio Arcano", "arcano", e_grimorio), ("Kraken del Vacío", "obsidiana", e_kraken),
    ("Espinas del Vacío", "obsidiana", e_vacio), ("Luna Arcana", "arcano", e_luna), ("Ojo Vigilante", "amatista", e_vigilante),
    ("Nigromante", "obsidiana", e_nigromante), ("Prisma Arcano", "lavanda", e_prisma), ("Serpiente del Vacío", "obsidiana", e_serpiente),
]


# ---------------------------------------------------------------------------
# Legendario (dorado)
# ---------------------------------------------------------------------------
def l_sol(lz):
    aura(lz, 0, 32, "#ffd27a", .35, True)
    metal(lz, 0, 9, "cuentas"); canal(lz, 9, 12); metal(lz, 12, 18, "estriado"); laurel(lz, 23); reflejo(lz, 12, 18)
    r_sol(lz, 22); a_cinta(lz, 20); centelleos(lz, 4, 30, 14, "#fff6d8")


def l_dragon_esmeralda(lz):
    aura(lz, 0, 30, "#f1c74e", .3)
    metal(lz, 0, 9, "cuentas"); canal(lz, 9, 11); dragon(lz, 15); a_monedas(lz, 22); gemas(lz, 10, LADOS, 5.5, True)
    reflejo(lz, 0, 9)


def l_grifo(lz):
    alas_plumas(lz, 22, 1.05, True)
    metal(lz, 0, 10, "cuentas"); canal(lz, 10, 18); runas(lz, 14, True, brillo=True); metal(lz, 18, 22)
    reflejo(lz, 0, 10); r_corona(lz, 24); a_colgante(lz, 22)


def l_tesoro(lz):
    metal(lz, 0, 12, "martillado"); remaches(lz, 6, 18); gemas(lz, 12, ("izq", "der") + DIAG, 5.5, True)
    reflejo(lz, 0, 12); r_corona(lz, 18); a_monedas(lz, 18); centelleos(lz, 4, 28, 14, "#fff6d8")


def l_olimpico(lz):
    aura(lz, 0, 28, "#fff4c2", .3)
    metal(lz, 0, 8, "cuentas"); laurel(lz, 14); reflejo(lz, 0, 8); r_d20(lz, 20); a_cinta(lz, 16)
    centelleos(lz, 2, 26, 12)


def l_celeste(lz):
    aura(lz, 0, 30, "#fff4c2", .35, True)
    metal(lz, 0, 8); canal(lz, 8, 16); runas(lz, 12, True, brillo=True); metal(lz, 16, 20, "cuentas")
    esquirlas(lz, 20, 18, "arriba", "metal"); r_corona(lz, 22)


def l_wyrm(lz):
    escamas(lz, 5, True); metal(lz, 11, 17, "estriado"); reflejo(lz, 11, 17); r_cuernos(lz, 18); r_gema(lz, 18, 9)
    a_monedas(lz, 18); gemas(lz, 14, DIAG, 5)


def l_santuario(lz):
    metal(lz, 0, 8); trenzado(lz, 12, 4); metal(lz, 17, 21, "cuentas"); volutas(lz, 24, DIAG, .85)
    volutas(lz, 24, ("izq", "der"), .7); gemas(lz, 19, ("abajo",), 6, True); r_luna(lz, 22); centelleos(lz, 4, 28, 14, "#fff6d8")


def l_paladin(lz):
    alas_plumas(lz, 20, 1.0, True)
    aura(lz, 0, 26, "#fff4c2", .3)
    metal(lz, 0, 9, "cuentas"); canal(lz, 9, 12); metal(lz, 12, 17, "estriado"); r_sol(lz, 18); a_cinta(lz, 16)
    reflejo(lz, 12, 17)


def l_caliz(lz):
    aura(lz, 0, 30, "#f1c74e", .35, True)
    metal(lz, 0, 10, "cuentas"); laurel(lz, 15); orbes(lz, 5, 3, 10, ("#fff", "#fff0b0", "#e0a92e")); r_gema(lz, 20, 11)
    a_colgante(lz, 16)


def l_dados(lz):
    metal(lz, 0, 8); canal(lz, 8, 14); runas(lz, 11, True); metal(lz, 14, 20, "estriado"); reflejo(lz, 14, 20)
    gemas(lz, 17, DIAG, 5, True); r_d20(lz, 22); a_monedas(lz, 20); centelleos(lz, 4, 28, 12, "#fff6d8")


LEGENDARIO = [
    ("Sol Imperial", "oro", l_sol), ("Dragón Esmeralda", "oro_viejo", l_dragon_esmeralda), ("Grifo Real", "oro", l_grifo),
    ("Tesoro del Rey", "laton", l_tesoro), ("Laurel Olímpico", "oro_blanco", l_olimpico), ("Corona Celeste", "oro_blanco", l_celeste),
    ("Escamas del Wyrm", "oro", l_wyrm), ("Santuario Dorado", "laton", l_santuario), ("Alas del Paladín", "oro_blanco", l_paladin),
    ("Cáliz Sagrado", "oro_viejo", l_caliz), ("Dados del Destino", "oro", l_dados),
]


# ---------------------------------------------------------------------------
# Ultrararo (rojo): todos animados
# ---------------------------------------------------------------------------
def u_runico(lz):
    llamas(lz, 18, 20)
    metal(lz, 0, 10); lava(lz, 0, 10); canal(lz, 10, 18); runas(lz, 14, True, "#ffd27a", brillo=True); metal(lz, 18, 21)
    orbes(lz, 5, 3, 8); r_llama_corona(lz, 22); brasas(lz, 22, 22)


def u_dragon(lz):
    alas_murcielago(lz, 22)
    aura(lz, 0, 30, "#ff3a1a", .4, True)
    metal(lz, 0, 9, "cuentas"); lava(lz, 2, 7); dragon(lz, 15); a_monedas(lz, 22); brasas(lz, 20, 18)


def u_demonio(lz):
    alas_murcielago(lz, 22, ("#2a0204", "#8a1018", "#ff5a3a"))
    aura(lz, 0, 28, "#c0101c", .45, True)
    metal(lz, 0, 9, "martillado"); escamas(lz, 13, True); r_cuernos(lz, 18); r_calavera(lz, 20); brasas(lz, 18, 18)


def u_fenix(lz):
    alas_fenix(lz, 22)
    metal(lz, 0, 8); lava(lz, 0, 8); llamas(lz, 9, 14); a_cola(lz, 14); r_llama_corona(lz, 20); brasas(lz, 16, 22)


def u_vampiro(lz):
    niebla(lz, 0, 34, "#8a1018")
    aura(lz, 0, 26, "#c0101c", .35, True)
    metal(lz, 0, 10, "martillado"); espinas_trenzadas(lz, 15, 5); r_gema(lz, 22, 10); a_colgante(lz, 20)
    gemas(lz, 14, LADOS, 5.5, True); centelleos(lz, 4, 30, 12, "#ffb0a0")


def u_ojo(lz):
    llamas(lz, 18, 18)
    metal(lz, 0, 9); lava(lz, 0, 9); canal(lz, 9, 17); runas(lz, 13, True, "#ffb46a", sentido=-1, brillo=True)
    metal(lz, 17, 20); orbes(lz, 13, 3, 9); r_ojo(lz, 22); brasas(lz, 20, 16)


def u_magma(lz):
    aura(lz, 0, 30, "#ff5a1a", .4, True)
    tentaculos(lz, 8); metal(lz, 0, 10); lava(lz, 0, 10); r_gema(lz, 16, 10); brasas(lz, 14, 20)
    gemas(lz, 12, ("izq", "der", "abajo"), 5, True)


def u_rey(lz):
    llamas(lz, 18, 16)
    metal(lz, 0, 9, "cuentas"); canal(lz, 9, 17); runas(lz, 13, True, "#ffd27a", brillo=True); metal(lz, 17, 21)
    reflejo(lz, 0, 9); r_cuernos(lz, 20); r_corona(lz, 22); a_cinta(lz, 20); centelleos(lz, 4, 30, 14, "#ffd8c8")


def u_estrella(lz):
    aura(lz, 0, 32, "#ff8a2a", .45, True)
    metal(lz, 0, 8, "cuentas"); esquirlas(lz, 8, 16, "todo", "cristal"); metal(lz, 8, 12); lava(lz, 8, 12)
    orbes(lz, 4, 3, 7, ("#fff", "#ffd27a", "#ff3a1a")); r_sol(lz, 20); reflejo(lz, 0, 8); centelleos(lz, 6, 30, 16)


def u_calavera(lz):
    alas_murcielago(lz, 22, ("#1a0202", "#6a0a06", "#ff7a2a"), .95)
    llamas(lz, 10, 16)
    metal(lz, 0, 10, "martillado"); lava(lz, 1, 9); r_calavera(lz, 18); brasas(lz, 16, 24)


def u_dados(lz):
    aura(lz, 0, 28, "#e0242c", .4, True)
    metal(lz, 0, 8); canal(lz, 8, 14); lava(lz, 8, 14); runas(lz, 11, True, "#ffd27a"); metal(lz, 14, 20, "estriado")
    gemas(lz, 17, ("izq", "der") + DIAG, 5, True); orbes(lz, 22, 2, 10); r_d20(lz, 22); brasas(lz, 20, 16)


ULTRARARO = [
    ("Infierno Rúnico", "infierno", u_runico), ("Dragón Carmesí", "rubi", u_dragon), ("Señor Demonio", "sangre", u_demonio),
    ("Fénix Renacido", "carmesi", u_fenix), ("Sangre de Vampiro", "sangre", u_vampiro), ("Ojo Infernal", "infierno", u_ojo),
    ("Kraken de Magma", "infierno", u_magma), ("Rey de las Llamas", "rubi", u_rey), ("Estrella Roja", "carmesi", u_estrella),
    ("Calavera Ardiente", "infierno", u_calavera), ("Dados Malditos", "rubi", u_dados),
]

RECETAS = {"comun": COMUN, "raro": RARO, "epico": EPICO, "legendario": LEGENDARIO, "ultrararo": ULTRARARO}
