<?php

/*
 * Datos legales (LSSI-CE art. 10 y RGPD arts. 13-14). Se rellenan con variables de entorno en Vercel; mientras
 * falten, las páginas muestran «[COMPLETAR]» para que se vea qué hay que poner. No se inventan datos del titular.
 */
return [
    'titular' => env('LEGAL_TITULAR'),          // Nombre y apellidos o razón social
    'nif' => env('LEGAL_NIF'),                  // NIF/NIE (obligatorio en el aviso legal si hay actividad económica)
    'domicilio' => env('LEGAL_DOMICILIO'),
    'email' => env('LEGAL_EMAIL'),              // Contacto para ejercer derechos
    'dominio' => env('LEGAL_DOMINIO', 'dungeons-for-dummies.vercel.app'),
    'edad_minima' => 14,                        // LOPDGDD art. 7: por debajo hace falta el consentimiento de los tutores
    // Cambia la versión cuando cambie la política: el registro guarda cuál se aceptó y cuándo.
    'version_privacidad' => '2026-12-17',
];
