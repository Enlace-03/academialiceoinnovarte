<?php


/*
 * Menú lateral y mensajes de escritorio por rol (Figma, fase 1).
 *
 * Un ítem lleva 'route' (ruta del portal) o 'resource' (pantalla de /academia
 * mientras no exista la nueva). Si la ruta no existe o la Policy no lo permite,
 * no aparece: cada módulo nuevo se activa al crear su ruta, sin "Próximamente".
 */
$library = ['title' => null, 'loose' => true, 'items' => [
    ['label' => 'Biblioteca digital', 'icon' => 'book', 'route' => 'portal.library', 'active' => ['portal.library*']],
]];

$document = fn (string $label, string $icon, string $section): array => ['label' => $label, 'icon' => $icon, 'route' => 'portal.documents', 'params' => ['seccion' => $section]];
// 'project_type': el ítem queda activo también en las pantallas de proyectos de su tipo.
$resourceItem = fn (string $label, string $icon, string $section, string $type): array => ['label' => $label, 'icon' => $icon, 'route' => 'portal.resources', 'params' => ['seccion' => $section], 'project_type' => $type];

$community = fn (array $evaluation): array => ['title' => 'Comunidad', 'items' => [
    ['label' => 'Calendario escolar', 'icon' => 'calendar', 'route' => 'portal.calendar'],
    ['label' => 'Metas de aprendizaje', 'icon' => 'trophy', 'route' => 'portal.goals', 'active' => ['portal.goals*']],
    $evaluation,
]];
$agenda = ['label' => 'Agenda estudiantil', 'icon' => 'agenda', 'route' => 'portal.agenda', 'active' => ['portal.agenda*']];
$institution = ['title' => 'Institución', 'items' => [
    ['label' => 'Docentes', 'icon' => 'teacher', 'route' => 'portal.teachers', 'active' => ['portal.teachers*']],
    ['label' => 'Grupos', 'icon' => 'groups', 'route' => 'portal.groups', 'active' => ['portal.groups*', 'portal.students*']],
    $agenda,
]];
$forums = ['label' => 'Foros', 'icon' => 'forum', 'route' => 'portal.forums', 'active' => ['portal.forums*', 'portal.staff-posts*']];
$tables = ['label' => 'Mesas interactivas', 'icon' => 'groups', 'route' => 'portal.tables', 'active' => ['portal.tables*']];
$chat = ['label' => 'Chat', 'icon' => 'chat', 'route' => 'portal.chat', 'active' => ['portal.chat*']];
$chats = fn (array $before): array => ['title' => 'Aula Cocreativa', 'items' => [...$before, $chat]];
$documents = ['title' => 'Documentos', 'items' => [
    $document('Institucionales', 'file', 'institucionales'),
    $document('Pedagógicos', 'book', 'pedagogicos'),
]];
$resources = ['title' => 'Recursos pedagógicos', 'items' => [
    $resourceItem('ABP', 'flask', 'abp', 'abp'),
    $resourceItem('Talleres de tiempo libre', 'wrench', 'talleres', 'taller'),
    $resourceItem('Cátedra de desarrollo', 'sprout', 'catedra', 'catedra'),
]];
$gallery = ['label' => 'Galería', 'icon' => 'image', 'route' => 'portal.gallery'];

return [
    'menus' => [
        'student' => [
            ['title' => 'Proyectos', 'items' => [
                ['label' => 'Calendario', 'icon' => 'calendar', 'route' => 'portal.calendar'],
                ['label' => 'Mis proyectos', 'icon' => 'trophy', 'route' => 'student.projects.index', 'active' => ['student.projects.*', 'student.evidence.*']],
                $agenda,
            ]],
            ['title' => 'Aula Cocreativa', 'items' => [
                $forums,
                $chat,
                $tables,
                $gallery,
            ]],
            $library,
        ],
        'parent' => [
            ['title' => null, 'items' => [
                ['label' => 'Calendario', 'icon' => 'calendar', 'route' => 'portal.calendar'],
                ['label' => 'Mensajes', 'icon' => 'chat', 'route' => 'portal.chat', 'active' => ['portal.chat*']],
                $agenda,
                $forums,
                ['label' => 'Perfil del estudiante', 'icon' => 'user', 'route' => 'parent.profile'],
                ['label' => 'Proyectos', 'icon' => 'trophy', 'route' => 'parent.projects.index', 'active' => ['parent.projects.*', 'parent.child.*']],
                $gallery,
            ]],
            $library,
        ],
        'teacher' => [
            $community(['label' => 'Sistema de evaluación', 'icon' => 'file', 'route' => 'portal.assessment', 'active' => ['portal.assessment', 'portal.rubrics*', 'portal.evaluate*']]),
            $institution,
            $chats([$forums, $tables]),
            $documents,
            $resources,
            $library,
        ],
        // Los directivos llevan la biblioteca dentro de "Atelier" (Figma).
        'director' => [
            $community(['label' => 'Sistema de evaluación', 'icon' => 'file', 'route' => 'portal.evaluation']),
            $institution,
            $chats([$forums]),
            $documents,
            $resources,
            ['title' => 'Atelier', 'items' => [
                ['label' => 'Biblioteca digital', 'icon' => 'book', 'route' => 'portal.library', 'active' => ['portal.library*']],
            ]],
        ],
    ],

    // Los párrafos admiten <strong>: es texto fijo de este archivo, nunca de usuarios.
    'messages' => [
        'student' => [
            'eyebrow' => 'Mensaje para',
            'title' => 'ESTUDIANTES',
            'paragraphs' => [
                'En nuestro colegio aprendimos que el arte no solo sirve para pintar, cantar, bailar o hacer teatro, sino también para transformar lo que pasa a nuestro alrededor. <strong>Aquí podemos imaginar, preguntar, crear y expresar lo que sentimos y pensamos de muchas maneras.</strong>',
                'Cada día exploramos, experimentamos y aprendemos de nuestros errores. Confiamos en nuestras capacidades y valoramos lo que nos hace diferentes, <strong>porque cada uno tiene una historia y algo especial para aportar.</strong>',
                'Aprendemos a escuchar, trabajar juntos y participar con respeto y empatía. Por eso <strong>no somos solo estudiantes, sino protagonistas de nuestro aprendizaje,</strong> capaces de imaginar un mundo mejor y usar el arte, nuestras experiencias y saberes para ayudar a construirlo.',
            ],
        ],
        'parent' => [
            'eyebrow' => 'Mensaje para',
            'title' => 'FAMILIAS',
            'paragraphs' => [
                'Nuestra familia es como el primer cuento que aprendimos a escuchar. Con sus abrazos, sus palabras y el tiempo que nos regala, <strong>nos enseñan que crecer es una aventura que se vive juntos.</strong>',
                'Ellos nos acompañan con amor, entrega y compromiso; <strong>celebran nuestros logros, nos animan cuando algo no sale bien y siempre nos recuerdan que podemos volver a intentarlo.</strong>',
                'También nos comparten las historias de nuestros abuelos, <strong>las costumbres de nuestra comunidad y los sueños que guardan para nosotros.</strong>',
                'Por eso sentimos que, cuando vamos de la mano de nuestra familia, <strong>no solo aprendemos en el colegio, sino también en casa,</strong> donde cada conversación, cada juego y cada gesto de cariño nos ayudan a descubrir quiénes somos y quiénes podemos llegar a ser.',
            ],
        ],
        'teacher' => [
            'eyebrow' => 'Mensaje para',
            'title' => 'DOCENTES',
            'paragraphs' => [
                'Nuestro maestro no es como esos maestros que solo se paran adelante y nos dicen qué hacer. <strong>Él camina con nosotros, nos escucha, aprende de lo que sabemos y nos ayuda a descubrir cosas nuevas.</strong> Sabe que cada niño aprende de una manera diferente y por eso también escucha las historias que traemos de nuestras familias, nuestros abuelos y nuestras comunidades.',
                'Con él, <strong>el salón se convierte en un lugar para imaginar, crear y experimentar: a veces aprendemos cantando, otras veces actuando, bailando, dibujando o inventando historias.</strong> Nuestro maestro es creativo, sensible y también aprende con nosotros; nos deja preguntar, equivocarnos, probar de nuevo y pensar de maneras diferentes.',
                'Por eso sentimos que no solo venimos a estudiar, sino <strong>a aprender juntos, a expresarnos y a descubrir que nuestras ideas,</strong> nuestras historias y nuestra imaginación también hacen parte de lo que significa aprender.',
            ],
        ],
        'director' => [
            'eyebrow' => 'Mensaje para el',
            'title' => 'EQUIPO DIRECTIVO',
            'paragraphs' => [
                'En el Liceo Innovarte creemos que <strong>educar es crear oportunidades para que cada estudiante descubra su capacidad de transformar su entorno.</strong>',
                'Por eso, nuestro <strong>modelo pedagógico COCREARTE propone una estrategia educativa flexible</strong> que convierte el aula en un espacio donde niñas, niños, jóvenes y adolescentes identifican desafíos de su realidad y <strong>construyen soluciones a través del aprendizaje activo y las artes como eje articulador.</strong>',
                'Este enfoque <strong>fortalece la empatía, las habilidades sociales y emocionales, el pensamiento crítico y la creatividad,</strong> mientras promueve el bienestar de docentes y estudiantes, consolidando una comunidad educativa que aprende, crea y crece de manera conjunta.',
            ],
        ],
    ],
];
