<?php

declare(strict_types=1);

namespace App\Modules\Library\Support;

/** Único lugar que arma y valida las claves de los espacios fijos. */
final class LibrarySlots
{
    private const CYCLES = 4;

    public static function abp(int $cycleOrder, int $number): string
    {
        return "abp:{$cycleOrder}:{$number}";
    }

    public static function taller(int $cycleOrder, int $number): string
    {
        return "taller:{$cycleOrder}:{$number}";
    }

    public static function catedra(int $module): string
    {
        return "catedra:{$module}";
    }

    public static function meta(string $topic, ?int $cycleOrder, int $year): string
    {
        return "meta:{$topic}:".($cycleOrder ?? 'todos').":{$year}";
    }

    /** Sección a la que pertenece una clave válida, o null si no existe. */
    public static function sectionOf(string $slot): ?string
    {
        if (isset(config('library.slots')[$slot])) {
            return config("library.slots.{$slot}.section");
        }

        $parts = explode(':', $slot);
        $counts = config('library.counts');
        $between = fn (?string $value, int $max): bool => $value !== null && ctype_digit($value) && $value >= 1 && $value <= $max;

        return match ($parts[0]) {
            'abp', 'taller' => count($parts) === 3 && $between($parts[1], self::CYCLES) && $between($parts[2], $counts[$parts[0]]) ? $parts[0] : null,
            'catedra' => count($parts) === 2 && $between($parts[1], $counts['catedra']) ? 'catedra' : null,
            'meta' => count($parts) === 4 && isset(config('library.topics')[$parts[1]])
                && ($parts[2] === 'todos' || $between($parts[2], self::CYCLES)) && preg_match('/^\d{4}$/', $parts[3]) ? 'meta' : null,
            default => null,
        };
    }

    /** Visibilidad por defecto: los documentos con nombre para todos; el resto, docentes. */
    public static function defaultAudience(string $section): array
    {
        $everyone = in_array($section, ['institucional', 'pedagogico'], true);

        return ['for_teachers' => true, 'for_students' => $everyone, 'for_families' => $everyone];
    }
}
