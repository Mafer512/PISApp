<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Duraciones de capacitación
    |--------------------------------------------------------------------------
    |
    | Valores proporcionados para los cursos de capacitación.
    | Todos están expresados en MINUTOS.
    |
    | Modalidad 1: Inicial
    | Modalidad 2: Recurrente
    |
    | Deben verificarse contra el programa vigente antes
    | de emitir documentación institucional definitiva.
    |
    */

    'modalidades' => [

        1 => [
            1 => 985,  // Tronco Común: 16:25
            2 => 1080, // Guardia de Seguridad: 18:00
            3 => 630,  // Inspector Peatonal y Vehicular: 10:30
            4 => 655,  // Inspector de Pasajeros: 10:55
            5 => 375,  // Equipaje Documentado: 06:15
            6 => 380,  // CCTV: 06:20
            7 => 510,  // Supervisor: 08:30
        ],

        2 => [
            1 => 480,  // Tronco Común: 08:00
            2 => 620,  // Guardia de Seguridad: 10:20
            3 => 450,  // Inspector Peatonal y Vehicular: 07:30
            4 => 520,  // Inspector de Pasajeros: 08:40
            5 => 270,  // Equipaje Documentado: 04:30
            6 => 295,  // CCTV: 04:55
            7 => 235,  // Supervisor: 03:55
        ],
    ],

];
