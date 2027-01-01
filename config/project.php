<?php

// config/project.php
//
// Catálogo de roles de equipo dentro de un ProjectTeam. No es un ENUM de base
// de datos (mismo patrón que config/permissions.php): así se puede editar o
// ampliar sin necesidad de migración si el colegio agrega o cambia roles.

return [

    // Organización de las actividades por tipo de proyecto: 'libre' (una fase por
    // actividad) o 'fases' (las cuatro institucionales). Para quedarse con una sola,
    // basta con dejar un valor en 'options': el selector desaparece y los proyectos
    // ya creados siguen abriendo.
    'structures' => [
        'abp' => ['options' => ['libre', 'fases'], 'default' => 'libre'],
        'taller' => ['options' => ['libre'], 'default' => 'libre'],
        'catedra' => ['options' => ['libre'], 'default' => 'libre'],
    ],

    // Días antes del cierre en que se avisa al docente.
    'closing_notice_days' => [3, 1],

    'team_roles' => [
        'investigador' => 'Investigador',
        'registrador' => 'Registrador',
        'creativo' => 'Creativo',
        'vocero' => 'Vocero',
    ],

];
