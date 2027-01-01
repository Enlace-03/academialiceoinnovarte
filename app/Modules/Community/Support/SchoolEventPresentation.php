<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

/**
 * Nombre y color de cada tipo de evento según quién mira (así está en Figma).
 * El estudiante ve todos los eventos como "Fecha especial". El orden de cada
 * lista es el de "¿Qué significan los colores?".
 */
final class SchoolEventPresentation
{
    private const SPECIAL = ['label' => 'Fecha especial', 'help' => 'Eventos y fechas del colegio', 'dot' => 'bg-innov-blue', 'tone' => 'blue'];

    /**
     * @return array<string, array{label: string, help: string, dot: string, tone: string}>
     */
    public static function for(?string $roleKey): array
    {
        return match ($roleKey) {
            'parent' => [
                'fecha_clave' => ['label' => 'Calendario académico', 'help' => 'Periodos, entregas de informes y cierres', 'dot' => 'bg-innov-orange', 'tone' => 'orange'],
                'actividad' => ['label' => 'Fecha especial', 'help' => 'Celebraciones, salidas y actividades', 'dot' => 'bg-innov-blue', 'tone' => 'blue'],
                'reunion' => ['label' => 'Reunión', 'help' => 'Reuniones con familias', 'dot' => 'bg-innov-red', 'tone' => 'red'],
            ],
            'teacher', 'director' => [
                'reunion' => ['label' => 'Reunión', 'help' => 'Con docentes o familias', 'dot' => 'bg-innov-red', 'tone' => 'red'],
                'actividad' => ['label' => 'Actividad', 'help' => 'De toda la institución', 'dot' => 'bg-innov-orange', 'tone' => 'orange'],
                'fecha_clave' => ['label' => 'Fecha clave', 'help' => 'Entregas y cierres', 'dot' => 'bg-innov-green', 'tone' => 'green'],
            ],
            default => ['reunion' => self::SPECIAL, 'actividad' => self::SPECIAL, 'fecha_clave' => self::SPECIAL],
        };
    }
}
