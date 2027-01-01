<?php

declare(strict_types=1);

namespace App\Modules\Project\Support;

/** Qué organizaciones de actividades admite cada tipo (config/project.php). Único lugar que lo decide. */
final class ProjectStructure
{
    public const LABELS = ['libre' => 'Actividades libres', 'fases' => 'Cuatro fases institucionales'];

    /** @return list<string> */
    public static function options(string $type): array
    {
        return config("project.structures.{$type}.options", ['libre']);
    }

    public static function default(string $type): string
    {
        return config("project.structures.{$type}.default", 'libre');
    }

    public static function allows(string $type, string $structure): bool
    {
        return in_array($structure, self::options($type), true);
    }
}
