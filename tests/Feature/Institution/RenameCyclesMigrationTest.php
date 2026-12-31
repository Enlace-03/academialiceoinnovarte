<?php

namespace Tests\Feature\Institution;

use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Group;
use Database\Seeders\InstitutionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenameCyclesMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = [1 => 'Exploratorio', 2 => 'Conceptual', 3 => 'Contextual', 4 => 'Proyectivo'];

    private const NEW = [1 => 'Proyectivo', 2 => 'Contextual', 3 => 'Conceptual', 4 => 'Exploratorio'];

    private function seedOldNames(): void
    {
        $this->seed(InstitutionSeeder::class);

        foreach (self::OLD as $order => $name) {
            $cycle = Cycle::where('order', $order)->firstOrFail();
            // Nombre temporal para no chocar con el índice único de grupos.
            Group::where('cycle_id', $cycle->id)->update(['name' => $name]);
            $cycle->update(['name' => $name]);
        }
    }

    private function migrateUp(): void
    {
        (require database_path('migrations/2027_01_01_000480_rename_cycles_per_figma.php'))->up();
    }

    public function test_it_renames_cycles_and_their_groups_and_the_seeder_stays_idempotent(): void
    {
        $this->seedOldNames();

        $this->migrateUp();

        $this->assertSame(array_values(self::NEW), Cycle::orderBy('order')->pluck('name')->all());

        Cycle::all()->each(fn (Cycle $cycle) => $this->assertSame(
            [$cycle->name],
            Group::where('cycle_id', $cycle->id)->pluck('name')->all(),
        ));

        $this->seed(InstitutionSeeder::class);

        $this->assertSame(4, Group::count());
    }

    public function test_a_name_edited_by_hand_is_respected_and_running_twice_changes_nothing(): void
    {
        $this->seedOldNames();
        Cycle::where('order', 2)->update(['name' => 'Nombre propio']);

        $this->migrateUp();
        $this->migrateUp();

        $this->assertSame(
            ['Proyectivo', 'Nombre propio', 'Conceptual', 'Exploratorio'],
            Cycle::orderBy('order')->pluck('name')->all(),
        );
    }
}
