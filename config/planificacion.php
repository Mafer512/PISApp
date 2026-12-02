<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Duraciones de demostración
    |--------------------------------------------------------------------------
    |
    | Se utilizan únicamente cuando:
    |
    | 1. PISAPP_HORAS_DEMO=true en el archivo .env.
    | 2. No existe duración oficial en el plan.
    | 3. No existe duración registrada en el curso.
    |
    | Estas horas son exclusivamente para pruebas.
    | No representan duraciones oficiales del AIFA.
    |
    */

    'horas_demo' => env('PISAPP_HORAS_DEMO', false)
        ? [
            1 => 24, // Tronco Común
            2 => 24, // Guardia de Seguridad
            3 => 16, // Inspector peatonal y vehicular
            4 => 16, // Inspección de pasajeros y equipaje de mano
            5 => 8,  // Inspección de equipaje documentado
            6 => 8,  // CCTV
            7 => 16, // Supervisor de Seguridad
            8 => 16, // Coordinador de Seguridad
            9 => 8,  // Auditor de Calidad
        ]
        : [],
];
