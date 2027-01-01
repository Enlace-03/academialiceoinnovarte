<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Corrige los nombres de los ciclos, que estaban invertidos (confirmado por
 * Rafa, 2026-12-31). Solo cambia datos: nada se borra. Cada ciclo se renombra
 * únicamente si conserva el nombre viejo, para respetar ediciones hechas en
 * /admin. La descripción viaja con su nombre, y el grupo que se llama igual
 * que su ciclo se renombra con él (InstitutionSeeder busca el grupo por nombre).
 */
return new class extends Migration
{
    private const NAMES = [
        1 => ['Exploratorio', 'Proyectivo'],
        2 => ['Conceptual', 'Contextual'],
        3 => ['Contextual', 'Conceptual'],
        4 => ['Proyectivo', 'Exploratorio'],
    ];

    private const DESCRIPTIONS = [
        'Exploratorio' => 'Desarrollo de la curiosidad, la exploración sensorial y el reconocimiento del entorno inmediato.',
        'Conceptual' => 'Construcción de conceptos y relaciones a partir de la exploración estructurada.',
        'Contextual' => 'Aplicación de conceptos en contextos reales, con mayor autonomía frente al proyecto.',
        'Proyectivo' => 'Diseño y ejecución de proyectos propios, con proyección a la vida y al entorno social.',
    ];

    public function up(): void
    {
        $this->rename(self::NAMES);
    }

    public function down(): void
    {
        $this->rename(array_map('array_reverse', self::NAMES));
    }

    /** @param array<int, array{0: string, 1: string}> $names [orden => [de, a]] */
    private function rename(array $names): void
    {
        DB::transaction(function () use ($names): void {
            foreach (DB::table('cycles')->get() as $cycle) {
                [$from, $to] = $names[$cycle->order] ?? [null, null];

                if ($cycle->name !== $from) {
                    continue;
                }

                DB::table('cycles')->where('id', $cycle->id)->update([
                    'name' => $to,
                    'description' => $cycle->description === self::DESCRIPTIONS[$from]
                        ? self::DESCRIPTIONS[$to]
                        : $cycle->description,
                    'updated_at' => now(),
                ]);

                DB::table('groups')->where('cycle_id', $cycle->id)->where('name', $from)
                    ->update(['name' => $to, 'updated_at' => now()]);
            }
        });
    }
};
