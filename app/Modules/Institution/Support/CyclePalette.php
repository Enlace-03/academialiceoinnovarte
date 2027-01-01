<?php

declare(strict_types=1);

namespace App\Modules\Institution\Support;

/** Colores de cada ciclo según su orden (Figma). El texto sobre color sólido es oscuro por contraste. */
final class CyclePalette
{
    private const COLORS = [
        1 => ['row' => 'border-innov-blue bg-innov-blue-soft text-innov-blue-ink', 'solid' => 'bg-innov-blue-ink text-white', 'outline' => 'border-innov-blue text-innov-blue-ink'],
        2 => ['row' => 'border-innov-orange bg-innov-orange-soft text-innov-orange-strong', 'solid' => 'bg-innov-orange text-innov-ink', 'outline' => 'border-innov-orange text-innov-ink'],
        3 => ['row' => 'border-innov-green bg-innov-green-soft text-innov-green-ink', 'solid' => 'bg-innov-green text-innov-ink', 'outline' => 'border-innov-green text-innov-green-ink'],
        4 => ['row' => 'border-innov-teal bg-innov-teal-soft text-innov-teal-ink', 'solid' => 'bg-innov-teal text-innov-ink', 'outline' => 'border-innov-teal text-innov-teal-ink'],
    ];

    public static function get(?int $order, string $key = 'row'): string
    {
        return self::COLORS[$order][$key] ?? ['row' => 'border-innov-line', 'solid' => 'bg-innov-line text-innov-ink', 'outline' => 'border-innov-line'][$key];
    }
}
