<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Support;

use App\Modules\Assessment\Models\RubricLevel;
use Illuminate\Validation\ValidationException;

/** Forma y reglas comunes de crear y editar una rúbrica. */
final class RubricData
{
    public const MAX_CRITERIA = 10;

    /** @return array<string, mixed> columnas de rubrics */
    public static function attributes(array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            throw ValidationException::withMessages(['name' => 'Escribe el nombre.']);
        }

        return [
            'name' => $name,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'type' => $data['type'] ?? null,
            'thinking_field_id' => $data['thinking_field_id'] ?? null,
            'cycle_id' => $data['cycle_id'] ?? null,
            'school_grade_id' => $data['school_grade_id'] ?? null,
            'semester' => $data['semester'] ?? null,
        ];
    }

    /** @return list<array{id: ?int, name: string, level_descriptions: array<string, string>, position: int}> */
    public static function criteria(array $criteria): array
    {
        if ($criteria === [] || count($criteria) > self::MAX_CRITERIA) {
            throw ValidationException::withMessages(['criteria' => 'La rúbrica lleva entre 1 y '.self::MAX_CRITERIA.' criterios.']);
        }

        $keys = RubricLevel::query()->orderBy('order')->pluck('key');
        $clean = [];

        foreach (array_values($criteria) as $position => $criterion) {
            $name = trim((string) ($criterion['name'] ?? ''));
            $levels = $keys->mapWithKeys(fn (string $key): array => [$key => trim((string) ($criterion['levels'][$key] ?? ''))]);

            if ($name === '' || $levels->contains('')) {
                throw ValidationException::withMessages(['criteria' => 'Cada criterio lleva nombre y los cuatro niveles descritos.']);
            }

            $clean[] = [
                'id' => $criterion['id'] ?? null,
                'name' => $name,
                'level_descriptions' => $levels->all(),
                'position' => $position,
            ];
        }

        return $clean;
    }
}
