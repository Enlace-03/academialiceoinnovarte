<?php

namespace Tests\Feature\Directory;

use App\Livewire\Directory\GroupDirectory;
use App\Livewire\Directory\TeacherDirectory;
use App\Models\User;
use App\Modules\Identity\Models\DataAuthorization;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Identity\Models\TeacherProfile;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class DirectoryPagesTest extends TestCase
{
    use RefreshDatabase;

    private SchoolGrade $first;

    private SchoolGrade $third;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);

        $early = Cycle::factory()->create(['order' => 1, 'name' => 'Proyectivo']);
        $middle = Cycle::factory()->create(['order' => 2, 'name' => 'Contextual']);
        $this->first = SchoolGrade::factory()->create(['cycle_id' => $early->id, 'level' => 1]);
        $this->third = SchoolGrade::factory()->create(['cycle_id' => $middle->id, 'level' => 3]);
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role);
    }

    private function student(SchoolGrade $grade, string $name, array $attributes = []): User
    {
        $student = $this->user('student', ['school_grade_id' => $grade->id, 'name' => $name] + $attributes);
        $guardian = $this->user('parent', ['name' => "Mamá de {$name}", 'email' => 'mama.'.$student->id.'@ejemplo.test']);
        $guardian->children()->attach($student->id, ['relationship' => 'madre', 'is_primary_contact' => true]);

        return $student;
    }

    public function test_only_staff_of_the_directory_enters(): void
    {
        $student = $this->student($this->first, 'Ana');
        $teacher = $this->user('teacher');
        $urls = [route('portal.teachers'), route('portal.groups'), route('portal.teachers.show', $teacher), route('portal.students.show', $student)];

        foreach ($urls as $url) {
            $this->actingAs($student)->get($url)->assertForbidden();
            $this->actingAs($this->user('parent'))->get($url)->assertForbidden();
            $this->actingAs($this->user('secretary'))->get($url)->assertForbidden();
            $this->actingAs($this->user('coordinator'))->get($url)->assertOk();
            $this->actingAs($teacher)->get($url)->assertOk();
        }
    }

    public function test_pages_never_show_emails_and_inactive_profiles_are_missing(): void
    {
        $student = $this->student($this->first, 'Ana', ['email' => 'ana.propia@ejemplo.test']);
        $teacher = $this->user('teacher', ['name' => 'Profe Uno', 'email' => 'profe.uno@ejemplo.test']);
        $rector = $this->user('rector');

        foreach ([route('portal.teachers'), route('portal.teachers.show', $teacher), route('portal.groups', ['grado' => 1]), route('portal.students.show', $student)] as $url) {
            $this->actingAs($rector)->get($url)->assertOk()->assertDontSee('@ejemplo.test');
        }

        $this->get(route('portal.students.show', $student))->assertSee('Mamá de Ana')->assertSee('Madre');

        $teacher->update(['is_active' => false]);
        $student->update(['is_active' => false]);
        $this->get(route('portal.teachers.show', $teacher))->assertNotFound();
        $this->get(route('portal.students.show', $student))->assertNotFound();
        $this->get(route('portal.teachers.show', $this->user('parent')))->assertNotFound();
        $this->get(route('portal.teachers'))->assertDontSee('Profe Uno');
        $this->get(route('portal.groups', ['grado' => 1]))->assertDontSee('Ana');
    }

    public function test_group_grade_falls_back_and_search_filters(): void
    {
        $this->student($this->first, 'Alicia Primero');
        $this->student($this->third, 'Bruno Tercero');
        $this->actingAs($this->user('coordinator'));

        Livewire::withQueryParams(['grado' => '99'])->test(GroupDirectory::class)->assertSee('Alicia Primero')->assertDontSee('Bruno Tercero');
        Livewire::test(GroupDirectory::class)->call('showGrade', 3)->assertSee('Bruno Tercero')->assertSee('Sin director de grupo')
            ->set('q', 'zzz')->assertSee('No encontramos estudiantes');
    }

    public function test_a_teacher_lands_on_their_grade_and_sees_the_director(): void
    {
        $teacher = $this->user('teacher', ['name' => 'Gloria Directora']);
        TeacherGradeAssignment::factory()->create(['user_id' => $teacher->id, 'school_grade_id' => $this->third->id, 'is_director' => true]);
        $this->student($this->third, 'Bruno Tercero');

        $this->actingAs($teacher);
        Livewire::test(GroupDirectory::class)->assertSee('Bruno Tercero')->assertSee('Director de grupo: Gloria Directora');
    }

    public function test_query_count_does_not_grow_with_students(): void
    {
        $this->actingAs($this->user('coordinator'));
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            Livewire::test(GroupDirectory::class);

            return count(DB::getQueryLog());
        };

        $this->student($this->first, 'Uno');
        $count();
        $one = $count();

        foreach (range(1, 30) as $i) {
            $this->student($this->first, "Estudiante {$i}");
        }

        $this->assertSame($one, $count());
    }

    public function test_directory_shows_self_first_and_filters_by_title(): void
    {
        $me = $this->user('teacher', ['name' => 'Zulma']);
        $other = $this->user('teacher', ['name' => 'Alberto']);
        TeacherProfile::factory()->create(['user_id' => $other->id, 'title' => 'Maestro en música']);

        $this->actingAs($me);
        Livewire::test(TeacherDirectory::class)->assertSeeInOrder(['Zulma (tú)', 'Alberto'])->assertSee('Editar mi perfil')
            ->set('q', 'música')->assertSee('Alberto')->assertDontSee('Zulma');
    }

    public function test_teacher_permissions_are_only_for_directors_and_the_teacher(): void
    {
        $teacher = $this->user('teacher');
        DataAuthorization::factory()->create(['subject_user_id' => $teacher->id, 'granted_by_user_id' => $teacher->id, 'granted' => false]);

        $this->actingAs($this->user('teacher'))->get(route('portal.teachers.show', $teacher))->assertDontSee('Uso de imagen');
        $this->actingAs($this->user('rector'))->get(route('portal.teachers.show', $teacher))->assertSee('Uso de imagen')->assertSee('No autorizado');
        $this->actingAs($teacher)->get(route('portal.teachers.show', $teacher))->assertSee('Uso de imagen');
    }
}
