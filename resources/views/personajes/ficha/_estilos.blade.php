{{--
    Estilos comunes de las fichas PDF (Dompdf: tablas, sin flex/grid). Cada plantilla pasa su paleta en $p:
    fondo, caja, borde, titulo, texto, suave, linea, cabbg, cabfg, alt, acento
--}}
@page { margin: 0; }
* { box-sizing: border-box; }
body { font-family: Georgia, "Times New Roman", serif; color: {{ $p['texto'] }}; font-size: 9.2px; line-height: 1.35; background: {{ $p['fondo'] }}; padding: 24px 28px; }
b { font-weight: bold; }

.f-caja { border: 1.4px solid {{ $p['borde'] }}; border-radius: 6px; background: {{ $p['caja'] }}; padding: 7px 10px 8px; margin-bottom: 8px; page-break-inside: avoid; }
.f-caja.f-libre { page-break-inside: auto; }
.f-titulo { font-size: 8.4px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.09em; color: {{ $p['titulo'] }}; border-bottom: 1px solid {{ $p['linea'] }}; padding-bottom: 3px; margin-bottom: 6px; }
.f-grupo { font-size: 7.8px; text-transform: uppercase; letter-spacing: 0.08em; color: {{ $p['acento'] }}; font-weight: bold; margin: 6px 0 3px; }

.f-vacio div { border-bottom: 1px solid {{ $p['linea'] }}; height: 12px; margin-bottom: 2px; }
.f-nota { font-size: 8.4px; margin-bottom: 3px; }
.f-apar span { margin-right: 12px; }
.f-apar b { color: {{ $p['titulo'] }}; }

.f-chips { line-height: 1.9; }
.f-chip { display: inline-block; border: 1px solid {{ $p['borde'] }}; border-radius: 9px; padding: 0 7px; margin: 0 3px 3px 0; font-size: 8.2px; background: {{ $p['alt'] }}; }
.f-chip i { color: {{ $p['suave'] }}; font-size: 7px; }

.f-tabla { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
.f-tabla th { background: {{ $p['cabbg'] }}; color: {{ $p['cabfg'] }}; font-size: 7.2px; text-transform: uppercase; letter-spacing: 0.04em; text-align: left; padding: 3px 5px; font-weight: normal; }
.f-tabla td { font-size: 8.2px; padding: 3px 5px; border-bottom: 1px solid {{ $p['linea'] }}; vertical-align: top; }
.f-tabla tr:nth-child(even) td { background: {{ $p['alt'] }}; }

.f-item { border-left: 2.4px solid {{ $p['acento'] }}; padding: 2px 0 2px 8px; margin: 0 0 6px; page-break-inside: avoid; }
.f-item-t { font-size: 9px; font-weight: bold; color: {{ $p['titulo'] }}; }
.f-item-m { font-weight: normal; font-style: italic; color: {{ $p['suave'] }}; font-size: 7.4px; margin-left: 6px; }
.f-item-x { font-size: 8.2px; line-height: 1.4; text-align: justify; margin-top: 1px; }

.f-monedas { width: 100%; border-collapse: separate; border-spacing: 4px 0; margin-top: 2px; }
.f-monedas td { border: 1px solid {{ $p['linea'] }}; border-radius: 4px; text-align: center; padding: 3px 0; background: {{ $p['alt'] }}; width: 20%; }
.f-mon-l { display: block; font-size: 6.6px; color: {{ $p['suave'] }}; letter-spacing: 0.08em; }
.f-mon-v { display: block; font-size: 11px; font-weight: bold; color: {{ $p['titulo'] }}; }

.f-pie { text-align: center; font-size: 7px; color: {{ $p['suave'] }}; margin-top: 6px; padding-top: 4px; border-top: 1px solid {{ $p['linea'] }}; }
.f-pagina-2 { page-break-before: always; }
.f-muerte { display: inline-block; width: 8px; height: 8px; border: 1.2px solid {{ $p['borde'] }}; border-radius: 50%; margin-left: 2px; }
.f-muerte.lleno { background: {{ $p['borde'] }}; }
.f-punto { display: inline-block; width: 6px; height: 6px; border: 1px solid {{ $p['borde'] }}; border-radius: 50%; margin-right: 3px; }
.f-punto.lleno { background: {{ $p['borde'] }}; }
