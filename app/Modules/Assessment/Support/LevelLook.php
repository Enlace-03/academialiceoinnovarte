<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Support;

/**
 * Cómo se ve cada nivel en el portal, de mayor a menor como en Figma. Texto y
 * color, nunca un número. Tailwind lee este archivo (@source en app.css).
 */
final class LevelLook
{
    public const ALL = [
        'logro_destacado' => ['label' => 'Destacado', 'soft' => 'bg-innov-green-soft', 'head' => 'text-innov-ink', 'icon' => 'trophy', 'tint' => 'text-innov-green', 'tone' => 'green'],
        'logro_esperado' => ['label' => 'Esperado', 'soft' => 'bg-innov-orange-soft', 'head' => 'text-innov-ink', 'icon' => 'level-expected', 'tint' => 'text-innov-orange', 'tone' => 'orange'],
        'en_proceso' => ['label' => 'En proceso', 'soft' => 'bg-innov-blue-soft', 'head' => 'text-innov-ink', 'icon' => 'hourglass', 'tint' => 'text-innov-blue', 'tone' => 'blue'],
        'inicio' => ['label' => 'Inicio', 'soft' => 'bg-innov-red-soft', 'head' => 'text-innov-red', 'icon' => 'alert', 'tint' => 'text-innov-red', 'tone' => 'red'],
    ];
}
