<?php

/*
 * Plantillas para partir de un monstruo base en el bestiario.
 * Estadísticas orientadas al SRD 5.1 de D&D (Wizards of the Coast, licencia CC-BY-4.0).
 * Orden: nombre, tipo, tamaño, CR, PX, CA, PG, velocidad, FUE, DES, CON, INT, SAB, CAR, acciones.
 */
$filas = [
    ['Bandido', 'Humanoide', 'Mediano', 0.125, 25, 12, '11 (2d8 + 2)', '9 m', 11, 12, 12, 10, 10, 10, "Cimitarra: +3 al ataque, 1d6 + 1 cortante.\nBallesta ligera: +3 al ataque, 1d8 + 1 perforante."],
    ['Guardia', 'Humanoide', 'Mediano', 0.125, 25, 16, '11 (2d8 + 2)', '9 m', 13, 12, 12, 10, 11, 10, "Lanza: +3 al ataque, 1d6 + 1 perforante."],
    ['Goblin', 'Humanoide', 'Pequeño', 0.25, 50, 15, '7 (2d6)', '9 m', 8, 14, 10, 10, 8, 8, "Cimitarra: +4 al ataque, 1d6 + 2 cortante.\nArco corto: +4 al ataque, 1d6 + 2 perforante."],
    ['Esqueleto', 'No muerto', 'Mediano', 0.25, 50, 13, '13 (2d8 + 4)', '9 m', 10, 14, 15, 6, 8, 5, "Espada corta: +4 al ataque, 1d6 + 2 perforante.\nArco corto: +4 al ataque, 1d6 + 2 perforante."],
    ['Zombi', 'No muerto', 'Mediano', 0.25, 50, 8, '22 (3d8 + 9)', '6 m', 13, 6, 16, 3, 6, 5, "Golpe: +3 al ataque, 1d6 + 1 contundente."],
    ['Lobo', 'Bestia', 'Mediano', 0.25, 50, 13, '11 (2d8 + 2)', '12 m', 12, 15, 12, 3, 12, 6, "Mordisco: +4 al ataque, 2d4 + 2 perforante. CD 11 de Fuerza o cae derribado."],
    ['Orco', 'Humanoide', 'Mediano', 0.5, 100, 13, '15 (2d8 + 6)', '9 m', 16, 12, 16, 7, 11, 10, "Hacha a dos manos: +5 al ataque, 1d12 + 3 cortante."],
    ['Ogro', 'Gigante', 'Grande', 2, 450, 11, '59 (7d10 + 21)', '12 m', 19, 8, 16, 5, 7, 7, "Gran clava: +6 al ataque, 2d8 + 4 contundente."],
];

$claves = ['nombre', 'tipo', 'tamaño', 'clase_de_desafio', 'puntos_de_experiencia', 'clase_de_armadura', 'puntos_de_golpe', 'velocidad', 'fuerza', 'destreza', 'constitucion', 'inteligencia', 'sabiduria', 'carisma', 'acciones'];

return array_map(fn (array $fila) => array_combine($claves, $fila), $filas);
