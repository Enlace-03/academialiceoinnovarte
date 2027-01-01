<?php

namespace Tests\Feature\Directory;

use App\Models\User;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignedTeacherTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guardian_sees_the_director_of_the_grade_only_when_there_is_one(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);
        $grade = SchoolGrade::factory()->create(['cycle_id' => Cycle::factory()->create(['order' => 2])->id, 'level' => 3]);
        $child = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
        $parent = User::factory()->create()->assignRole('parent');
        $parent->children()->attach($child->id, ['relationship' => 'madre', 'is_primary_contact' => true]);
        $urls = [route('portal.home'), route('parent.profile', ['hijo' => $child->uuid])];

        foreach ($urls as $url) {
            $this->actingAs($parent)->get($url)->assertOk()->assertDontSee('Docente asignado');
        }

        $teacher = User::factory()->create(['name' => 'Gloria Directora', 'email' => 'gloria@ejemplo.test'])->assignRole('teacher');
        TeacherGradeAssignment::factory()->create(['user_id' => $teacher->id, 'school_grade_id' => $grade->id, 'is_director' => true]);

        foreach ($urls as $url) {
            $this->get($url)->assertSee('Docente asignado: Gloria Directora')->assertDontSee('gloria@ejemplo.test');
        }
    }
}
