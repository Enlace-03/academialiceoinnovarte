<?php

// Biblioteca digital: espacios fijos de los PDF oficiales y límites de subida.
return [
    // Título y descripción de los documentos con nombre propio (textos de Figma).
    'slots' => [
        'pei' => ['section' => 'institucional', 'title' => 'PEI', 'description' => 'Proyecto Educativo Institucional'],
        'manual' => ['section' => 'institucional', 'title' => 'Manual de convivencia', 'description' => 'Acuerdos para vivir en comunidad'],
        'sie' => ['section' => 'institucional', 'title' => 'Sistema institucional de evaluación', 'description' => 'Cómo se valoran los aprendizajes'],
        'pmi' => ['section' => 'institucional', 'title' => 'PMI', 'description' => 'Proyecto de Mejoramiento Institucional'],
        'ciclos' => ['section' => 'pedagogico', 'title' => 'Ciclos', 'description' => 'Proyectivo, Contextual, Conceptual y Exploratorio'],
        'campos' => ['section' => 'pedagogico', 'title' => 'Campos de pensamiento', 'description' => 'Los campos que trabaja la institución'],
    ],

    'counts' => ['abp' => 3, 'taller' => 2, 'catedra' => 4],

    // Temas de metas y cátedra (Figma). NO son los thinking_fields. El módulo N usa el tema N.
    'topics' => [
        'personal' => ['name' => 'Desarrollo personal y social', 'color' => 'orange'],
        'ambiente' => ['name' => 'Relación con el ambiente', 'color' => 'green'],
        'ciudadania' => ['name' => 'Participación y ciudadanía', 'color' => 'blue'],
        'cultura' => ['name' => 'Diversidad y cultura', 'color' => 'teal'],
    ],

    'limits' => [
        'total_mb' => 1024,
        'official_kb' => 20 * 1024,
        'image_kb' => 8 * 1024,
        'audio_kb' => 10 * 1024,
        'document_kb' => ['staff' => 10 * 1024, 'student' => 5 * 1024],
    ],
];
