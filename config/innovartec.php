<?php

// Enlaces públicos del colegio, usados por las pantallas de bienvenida y login.
// Una red sin 'url' (null) no se muestra: agregar el enlace la activa.
return [
    // Zona del colegio para "hoy" en el calendario; la app corre en UTC.
    'timezone' => 'America/Bogota',

    // Video de Misión y visión, relativo a public/. Con null solo se ve la portada.
    'mission_video' => 'videos/mision.mp4',

    // Videos de los escritorios, relativos a public/. Sin 'poster' no se muestra
    // el bloque; sin 'src' solo se ve la portada. Para publicar uno: copiar el mp4
    // a public/videos/ y llenar 'src' y 'poster'.
    'desktop_videos' => [
        'teacher' => ['src' => null, 'poster' => 'images/innovartec/portal/portada-docentes.webp'],
        'director' => ['src' => null, 'poster' => null],
        'parent' => ['src' => null, 'poster' => null],
    ],

    'socials' => [
        ['label' => 'Instagram', 'icon' => 'social-instagram.svg', 'url' => 'https://www.instagram.com/liceoinnovarte'],
        ['label' => 'Facebook', 'icon' => 'social-facebook.svg', 'url' => 'https://www.facebook.com/share/15u4LMbgsN/'],
        ['label' => 'TikTok', 'icon' => 'social-tiktok.svg', 'url' => null],
        ['label' => 'Sitio web', 'icon' => 'social-web.svg', 'url' => 'https://liceoinnovarte.edu.co'],
    ],
    // Chats de grupo activos: 'cycle' (por ciclo) y 'grade' (por grado). Quitar uno no borra sus mensajes.
    'chat_groups' => ['cycle', 'grade'],

    // Lo escrito antes de esta fecha (UTC) cuenta como leído.
    'chat_unread_since' => '2027-01-02 00:00:00',

];
