<?php

// Solo cambia el límite de la subida temporal (Livewire corta en 12 MB y los PDF
// oficiales llegan a 20 MB). La fusión con el paquete no es profunda, así que el
// bloque repite los valores por defecto. Cada formulario mantiene su propio límite.
return [
    'temporary_file_upload' => [
        'disk' => null,
        'rules' => ['required', 'file', 'max:20480'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],
];
