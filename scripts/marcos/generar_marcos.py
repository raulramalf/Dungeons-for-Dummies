"""Genera los 120 marcos de la lotería: 24 por rareza, 12 redondos (perfil) y
12 rectangulares (personaje), y un manifiesto JSON.

Uso: python3 scripts/marcos/generar_marcos.py public/images/marcos
"""
import json
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

import generar_prueba as hecho  # noqa: E402  diseños hechos a mano (puesto 1)
from biblioteca import Lienzo, Rectangular, Redondo  # noqa: E402
from recetas import RECETAS  # noqa: E402

RAREZAS = ("comun", "raro", "epico", "legendario", "ultrararo")
ETIQUETA = {"comun": "común", "raro": "raro", "epico": "épico", "legendario": "legendario", "ultrararo": "ultrararo"}
POR_TIPO = 12


def a_mano():
    """(rareza, tipo) -> lista de (nombre, svg) hechos a mano."""
    v = hecho.a_verde
    return {
        ("comun", "perfil"): [(n, v(fn(), f"Marco común: {n}")) for n, fn in (
            ("Madera y Hiedra", hecho.base_madera), ("Plata Rúnica", hecho.base_plata), ("Espinas", hecho.base_espinas),
            ("Laurel", hecho.base_laurel), ("Brasas", hecho.base_fuego))],
        ("comun", "personaje"): [("Madera y Hiedra", v(hecho.r_madera(), "Marco común de personaje: Madera y Hiedra"))],
        ("raro", "perfil"): [("Corona de Escarcha", hecho.raro())],
        ("raro", "personaje"): [("Corona de Escarcha", hecho.r_escarcha())],
        ("epico", "perfil"): [("Ojo del Abismo", hecho.epico())],
        ("epico", "personaje"): [("Ojo del Abismo", hecho.r_abismo())],
        ("legendario", "perfil"): [("Dragón del Tesoro", hecho.legendario())],
        ("legendario", "personaje"): [("Dragón del Tesoro", hecho.r_dragon())],
        ("ultrararo", "perfil"): [("Fénix Infernal", hecho.ultrararo())],
        ("ultrararo", "personaje"): [("Fénix Infernal", hecho.r_fenix())],
    }


def main(salida):
    manual = a_mano()
    manifiesto = []
    for rareza in RAREZAS:
        carpeta = os.path.join(salida, rareza)
        os.makedirs(carpeta, exist_ok=True)
        for viejo in os.listdir(carpeta):
            if viejo.endswith(".svg"):
                os.remove(os.path.join(carpeta, viejo))
        for contorno in (Redondo(), Rectangular()):
            tipo = contorno.tipo
            lista = list(manual[(rareza, tipo)])
            for nombre, paleta, receta in RECETAS[rareza]:
                if len(lista) == POR_TIPO:
                    break
                lz = Lienzo(contorno, paleta)
                receta(lz)
                que = "de personaje" if tipo == "personaje" else "de perfil"
                titulo = f"Marco {ETIQUETA[rareza]} {que}: {nombre}"
                texto = lz.svg(titulo)
                if rareza == "comun":  # todos los comunes en el mismo verde
                    texto = hecho.a_verde(texto, titulo)
                lista.append((nombre, texto))
            assert len(lista) == POR_TIPO, (rareza, tipo, len(lista))
            for i, (nombre, texto) in enumerate(lista, 1):
                archivo = f"{tipo}-{i:02d}.svg"
                animado = "<animate" in texto
                if rareza == "ultrararo":
                    assert animado, f"{rareza}/{archivo} no está animado"
                with open(os.path.join(carpeta, archivo), "w", encoding="utf-8") as fh:
                    fh.write(texto)
                manifiesto.append({"id": f"{rareza}-{tipo}-{i:02d}", "rareza": rareza, "tipo": tipo, "nombre": nombre,
                                   "archivo": f"images/marcos/{rareza}/{archivo}", "animado": animado})
    with open(os.path.join(salida, "marcos.json"), "w", encoding="utf-8") as fh:
        json.dump(manifiesto, fh, ensure_ascii=False, indent=1)
    print(len(manifiesto), "marcos")


if __name__ == "__main__":
    main(sys.argv[1])
