<?php

namespace Tests\Feature\Shared;

use App\Filament\Admin\Resources\Users\UserResource;
use App\Livewire\Parent\ParentDashboard;
use App\Livewire\Student\StudentDashboard;
use App\Models\User;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Models\ThinkingField;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\StudentPhaseSchedule;
use App\Modules\Shared\Support\PortalNavigation;
use App\Modules\Tracking\Models\StudentProgress;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PortalDesktopTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role);
    }

    private function studentInCycle(int $order): User
    {
        $cycle = Cycle::factory()->create(['order' => $order]);
        $grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);

        return $this->user('student', ['school_grade_id' => $grade->id]);
    }

    public function test_each_role_gets_only_its_own_menu(): void
    {
        $student = $this->user('student');
        $this->actingAs($student)->get(route('portal.home'))
            ->assertSee(route('portal.calendar'))
            ->assertDontSee('Gestión avanzada');

        $parent = $this->user('parent');
        $this->actingAs($parent)->get(route('portal.home'))
            ->assertSee(route('portal.gallery'))
            ->assertSee(route('portal.calendar'))
            ->assertDontSee('Gestión avanzada');

        $this->actingAs($this->user('teacher'))->get(route('portal.home'))
            ->assertSee('Gestión avanzada')
            ->assertSee(route('portal.resources', 'abp'))
            ->assertSee(route('portal.calendar'));
    }

    public function test_a_menu_item_without_route_is_not_shown(): void
    {
        config()->set('portal.menus.student', [['title' => null, 'items' => [
            ['label' => 'Módulo futuro', 'icon' => 'book', 'route' => 'no.existe'],
        ]]]);
        $student = $this->user('student');

        $this->assertSame([], app(PortalNavigation::class)->sections($student));
    }

    public function test_a_teacher_menu_hides_screens_the_policy_denies(): void
    {
        config()->set('portal.menus.teacher', [['title' => null, 'items' => [
            ['label' => 'Usuarios', 'icon' => 'groups', 'resource' => UserResource::class],
        ]]]);
        $teacher = $this->user('teacher');
        $this->actingAs($teacher);

        $this->assertSame([], app(PortalNavigation::class)->sections($teacher));
    }

    public function test_student_only_sees_published_projects_of_their_cycle(): void
    {
        $student = $this->studentInCycle(3);
        $cycleId = $student->schoolGrade->cycle_id;
        Project::factory()->create(['cycle_id' => $cycleId, 'status' => 'published', 'title' => 'Proyecto visible']);
        Project::factory()->create(['cycle_id' => $cycleId, 'status' => 'draft', 'title' => 'Proyecto borrador']);
        Project::factory()->create(['status' => 'published', 'title' => 'Proyecto de otro ciclo']);

        Livewire::actingAs($student)->test(StudentDashboard::class)
            ->assertSee('Proyecto visible')
            ->assertDontSee('Proyecto borrador')
            ->assertDontSee('Proyecto de otro ciclo')
            ->assertSee('0 %');
    }

    public function test_early_cycles_see_stars_and_no_percentage(): void
    {
        $student = $this->studentInCycle(1);
        Project::factory()->create(['cycle_id' => $student->schoolGrade->cycle_id, 'status' => 'published']);

        Livewire::actingAs($student)->test(StudentDashboard::class)
            ->assertSee('aria-label="0% de avance"', false)
            ->assertDontSee('0 %');
    }

    public function test_guardian_cannot_open_another_familys_student_by_url(): void
    {
        $parent = $this->user('parent');
        $mine = $this->user('student', ['name' => 'Hijo Propio']);
        $other = $this->user('student', ['name' => 'Estudiante Ajeno']);
        $parent->children()->attach($mine->id, ['relationship' => 'madre']);

        $this->actingAs($parent)->get(route('portal.home', ['hijo' => $other->uuid]))->assertNotFound();

        Livewire::actingAs($parent)->test(ParentDashboard::class)
            ->assertSee('Hijo Propio')
            ->assertDontSee('Estudiante Ajeno');
    }

    private function scheduledEvidence(User $student, string $description, int $days): void
    {
        // Las actividades solo llegan a estudiantes con grado en el ciclo del proyecto.
        $grade = $student->refresh()->schoolGrade ?? SchoolGrade::factory()->create(['cycle_id' => Cycle::factory()->create()->id]);
        $student->update(['school_grade_id' => $grade->id]);
        $phase = Project::factory()->create(['cycle_id' => $grade->cycle_id])->phases()->first();
        ExpectedEvidence::factory()->create(['phase_id' => $phase->id, 'description' => $description]);
        StudentPhaseSchedule::factory()->create([
            'student_id' => $student->id, 'phase_id' => $phase->id, 'end_date' => now()->addDays($days)->toDateString(),
        ]);
    }

    public function test_next_delivery_is_the_earliest_one_of_the_student(): void
    {
        $student = $this->user('student');
        $this->scheduledEvidence($student, 'Entrega lejana', 10);
        $this->scheduledEvidence($student, 'Ensayo de cierre', 3);
        $this->scheduledEvidence($this->user('student'), 'Entrega ajena', 1);

        Livewire::actingAs($student)->test(StudentDashboard::class)
            ->assertSee('Próxima entrega: Ensayo de cierre')
            ->assertDontSee('Entrega lejana')
            ->assertDontSee('Entrega ajena');
    }

    public function test_without_deliveries_the_desktop_says_so(): void
    {
        Livewire::actingAs($this->user('student'))->test(StudentDashboard::class)
            ->assertSee('No tienes entregas pendientes');
    }

    public function test_thinking_field_progress_is_on_the_student_desktop(): void
    {
        foreach ([3 => '42 %', 1 => 'aria-label="42% de avance"'] as $order => $expected) {
            $student = $this->studentInCycle($order);
            $field = ThinkingField::factory()->create(['name' => "Campo {$order}"]);
            $project = Project::factory()->create(['cycle_id' => $student->schoolGrade->cycle_id, 'status' => 'published']);
            $project->thinkingFields()->attach($field->id);
            StudentProgress::factory()->create([
                'student_id' => $student->id, 'project_id' => $project->id, 'phase_id' => null, 'progress_pct' => 42,
            ]);

            Livewire::actingAs($student)->test(StudentDashboard::class)
                ->assertSee('Avance por campo de pensamiento')
                ->assertSee("Campo {$order}")
                ->assertSee($expected, false);
        }
    }

    public function test_the_shell_keeps_the_fragment_restore_script(): void
    {
        $this->actingAs($this->user('student'))->get(route('portal.home'))
            ->assertSee('liceo_scroll_hash');
    }
}
