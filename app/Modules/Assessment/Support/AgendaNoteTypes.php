<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Support;

final class AgendaNoteTypes
{
    public const CALL = 'llamado';

    /** La etiqueta siempre lleva texto: el color no basta. */
    public const ALL = [
        'felicitacion' => ['label' => 'Felicitación', 'chip' => 'bg-innov-green-soft'],
        'recomendacion' => ['label' => 'Recomendación', 'chip' => 'bg-innov-blue-soft'],
        'recordatorio' => ['label' => 'Recordatorio', 'chip' => 'bg-innov-orange-soft'],
        self::CALL => ['label' => 'Llamado de atención', 'chip' => 'bg-innov-red-soft'],
    ];
}
