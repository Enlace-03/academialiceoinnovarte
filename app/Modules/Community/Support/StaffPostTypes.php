<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

final class StaffPostTypes
{
    public const ALL = [
        'publicacion' => ['label' => 'Publicación', 'tone' => 'lilac', 'icon' => 'forum', 'action' => 'Participar'],
        'reunion_presencial' => ['label' => 'Reunión presencial', 'tone' => 'green', 'icon' => 'location', 'action' => 'Confirmar'],
        'reunion_virtual' => ['label' => 'Reunión virtual', 'tone' => 'blue', 'icon' => 'video', 'action' => 'Unirse'],
        'aviso' => ['label' => 'Aviso', 'tone' => 'orange', 'icon' => 'megaphone', 'action' => 'Leer aviso'],
    ];

    public const MEETINGS = ['reunion_presencial', 'reunion_virtual'];

    public static function isMeeting(string $type): bool
    {
        return in_array($type, self::MEETINGS, true);
    }
}
