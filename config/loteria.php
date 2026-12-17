<?php

return [
    // Tiradas por usuario y día (se reinicia a medianoche). Vacío = ilimitadas (modo pruebas).
    // Para producción: LOTERIA_TIRADAS_DIARIAS=5
    'tiradas_diarias' => env('LOTERIA_TIRADAS_DIARIAS') !== null && env('LOTERIA_TIRADAS_DIARIAS') !== ''
        ? (int) env('LOTERIA_TIRADAS_DIARIAS')
        : null,

    // Probabilidad de cada rareza sobre 10 000. Vacío = las de App\Support\Loteria::PROBABILIDADES.
    'probabilidades' => [],
];
