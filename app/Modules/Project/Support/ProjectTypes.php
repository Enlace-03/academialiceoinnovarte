<?php

declare(strict_types=1);

namespace App\Modules\Project\Support;

/** Nombre, plural, ícono y tono de cada tipo de proyecto. */
final class ProjectTypes
{
    public const ALL = [
        'abp' => ['name' => 'ABP', 'plural' => 'ABP', 'icon' => 'flask', 'tone' => 'purple'],
        'taller' => ['name' => 'Taller de tiempo libre', 'plural' => 'Talleres', 'icon' => 'wrench', 'tone' => 'orange'],
        'catedra' => ['name' => 'Cátedra de desarrollo', 'plural' => 'Cátedra', 'icon' => 'sprout', 'tone' => 'blue'],
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::ALL);
    }

    public static function name(?string $type): ?string
    {
        return self::ALL[$type]['name'] ?? null;
    }
}
