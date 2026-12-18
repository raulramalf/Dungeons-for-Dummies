"""Genera los 120 marcos de la lotería a partir de temas.py: 12 temas por
rareza, cada uno en versión redonda (perfil) y rectangular (personaje).

Uso: python3 generar.py public/images/marcos
"""
import json
import os
import sys
import xml.dom.minidom

from nucleo import Lienzo, Rectangular, Redondo
from temas import TEMAS

ETIQUETA = {"comun": "común", "raro": "raro", "epico": "épico", "legendario": "legendario", "ultrararo": "ultrararo"}


def main(salida):
    manifiesto = []
    for rareza, temas in TEMAS.items():
        assert len(temas) == 12, (rareza, len(temas))
        carpeta = os.path.join(salida, rareza)
        os.makedirs(carpeta, exist_ok=True)
        for viejo in os.listdir(carpeta):
            if viejo.endswith(".svg"):
                os.remove(os.path.join(carpeta, viejo))
        for contorno in (Redondo(), Rectangular()):
            tipo = contorno.tipo
            for i, (nombre, dibujar) in enumerate(temas, 1):
                lz = Lienzo(contorno)
                dibujar(lz)
                que = "de personaje" if tipo == "personaje" else "de perfil"
                texto = lz.svg(f"Marco {ETIQUETA[rareza]} {que}: {nombre}")
                xml.dom.minidom.parseString(texto)
                animado = "<animate" in texto
                if rareza == "ultrararo":
                    assert animado, f"{nombre} ({tipo}) no está animado"
                archivo = f"{tipo}-{i:02d}.svg"
                with open(os.path.join(carpeta, archivo), "w", encoding="utf-8") as fh:
                    fh.write(texto)
                manifiesto.append({"id": f"{rareza}-{tipo}-{i:02d}", "rareza": rareza, "tipo": tipo, "nombre": nombre,
                                   "archivo": f"images/marcos/{rareza}/{archivo}", "animado": animado})
    with open(os.path.join(salida, "marcos.json"), "w", encoding="utf-8") as fh:
        json.dump(manifiesto, fh, ensure_ascii=False, indent=1)
    print(len(manifiesto), "marcos")


if __name__ == "__main__":
    main(sys.argv[1])
