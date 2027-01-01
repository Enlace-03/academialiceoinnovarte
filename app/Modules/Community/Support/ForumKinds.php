<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

/** Clases de hilo y tipos de foro o de mesa, con su texto, ícono y tono. */
final class ForumKinds
{
    public const PROJECT = 'proyecto';

    public const OPEN = 'abierto';

    public const TABLE = 'mesa';

    public const MAX_TABLE_DAYS = 7;

    /** Tipos de foro. "proyecto" es el kind, no una categoría. */
    public const FORUM_CATEGORIES = [
        'reflexion' => ['label' => 'Foro de reflexión', 'tone' => 'lilac'],
        'creativo' => ['label' => 'Foro creativo', 'tone' => 'green'],
        'ideas' => ['label' => 'Foro de ideas', 'tone' => 'orange'],
    ];

    public const TABLE_CATEGORIES = [
        'actividad' => ['label' => 'Actividad', 'tone' => 'green'],
        'pregunta' => ['label' => 'Pregunta', 'tone' => 'blue'],
        'reto' => ['label' => 'Reto', 'tone' => 'lilac'],
    ];

    /** @return array{label: string, tone: string, icon: string} */
    public static function describe(string $kind, ?string $category): array
    {
        if ($kind === self::TABLE) {
            return (self::TABLE_CATEGORIES[$category] ?? ['label' => 'Mesa interactiva', 'tone' => 'lilac']) + ['icon' => 'groups'];
        }

        if ($kind === self::PROJECT) {
            return ['label' => 'Foro del proyecto', 'tone' => 'blue', 'icon' => 'forum'];
        }

        return (self::FORUM_CATEGORIES[$category] ?? ['label' => 'Foro', 'tone' => 'lilac']) + ['icon' => 'forum'];
    }
}
