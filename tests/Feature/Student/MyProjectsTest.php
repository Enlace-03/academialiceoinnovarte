<?php

namespace Tests\Feature\Student;

use App\Livewire\Student\MyProjects;
use App\Models\User;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\StudentPhaseSchedule;
use App\Modules\Tracking\Models\StudentProgress;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MyProjectsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('student.projects.index'))->assertRedirect(route('login'));
    }

    public function test_teacher_cannot_access_the_student_portal(): void
    {
        $teacher = User::factory()->create()->assignRole('teacher');

        $this->actingAs($teacher)
            ->get(route('student.projects.index'))
            ->assertForbidden();
    }

    public function test_parent_cannot_access_the_student_portal(): void
    {
        $parent = User::factory()->create()->assignRole('parent');

        $this->actingAs($parent)
            ->get(route('student.projects.index'))
            ->assertForbidden();
    }

    public function test_student_sees_only_projects_of_own_cycle(): void
    {
        $ownCycle = Cycle::factory()->create();
        $otherCycle = Cycle::factory()->create();
        $grade = SchoolGrade::factory()->create(['cycle_id' => $ownCycle->id]);
        $student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');

        Project::factory()->create(['cycle_id' => $ownCycle->id, 'title' => 'Proyecto de mi ciclo']);
        Project::factory()->create(['cycle_id' => $otherCycle->id, 'title' => 'Proyecto de otro ciclo']);

        $response = $this->actingAs($student)->get(route('student.projects.index'));

        $response->assertOk();
        $response->assertSee('Proyecto de mi ciclo');
        $response->assertDontSee('Proyecto de otro ciclo');
    }

    /**
     * MyProjects no pasa por ProjectPolicy (es un query directo por
     * cycle_id) -- este filtro es explícito en la propia query, ver
     * MyProjects::projects().
     */
    public function test_student_does_not_see_draft_projects_of_own_cycle(): void
    {
        $cycle = Cycle::factory()->create();
        $grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);
        $student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');

        Project::factory()->create(['cycle_id' => $cycle->id, 'title' => 'Proyecto publicado']);
        Project::factory()->draft()->create(['cycle_id' => $cycle->id, 'title' => 'Proyecto en borrador']);

        $response = $this->actingAs($student)->get(route('student.projects.index'));

        $response->assertOk();
        $response->assertSee('Proyecto publicado');
        $response->assertDontSee('Proyecto en borrador');
    }

    public function test_student_without_school_grade_sees_an_empty_list(): void
    {
        $student = User::factory()->create(['school_grade_id' => null])->assignRole('student');
        Project::factory()->create();

        $response = $this->actingAs($student)->get(route('student.projects.index'));

        $response->assertOk();
        $response->assertSee('Todavía no hay proyectos disponibles para tu ciclo.');
    }

    public function test_project_card_shows_progress_percentage_for_a_student_in_a_late_cycle(): void
    {
        $cycle = Cycle::factory()->create(['order' => 3]);
        $grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);
        $student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');

        $project = Project::factory()->create(['cycle_id' => $cycle->id, 'title' => 'Proyecto con avance']);
        StudentProgress::factory()->create([
            'student_id' => $student->id,
            'project_id' => $project->id,
            'phase_id' => null,
            'progress_pct' => 73,
        ]);

        $response = $this->actingAs($student)->get(route('student.projects.index'));

        $response->assertOk();
        $response->assertSee('Proyecto con avance');
        $response->assertSee('73 %');
    }

    public function test_project_card_shows_stars_for_a_student_in_an_early_cycle(): void
    {
        $earlyCycle = Cycle::factory()->create(['order' => 2]);
        $grade = SchoolGrade::factory()->create(['cycle_id' => $earlyCycle->id]);
        $student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');

        $project = Project::factory()->create(['cycle_id' => $earlyCycle->id]);
        StudentProgress::factory()->create([
            'student_id' => $student->id,
            'project_id' => $project->id,
            'phase_id' => null,
            'progress_pct' => 55,
        ]);

        $response = $this->actingAs($student)->get(route('student.projects.index'));

        $response->assertOk();
        $response->assertSee('aria-label="55% de avance"', false);
        $response->assertDontSee('role="progressbar"', false);
    }

    public function test_project_card_shows_the_responsible_teacher_name(): void
    {
        $cycle = Cycle::factory()->create();
        $grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);
        $student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
        $teacher = User::factory()->create(['name' => 'Profesora Ejemplo'])->assignRole('teacher');

        Project::factory()->create(['cycle_id' => $cycle->id, 'created_by_user_id' => $teacher->id]);

        $response = $this->actingAs($student)->get(route('student.projects.index'));

        $response->assertOk();
        $response->assertSee('Profesora Ejemplo');
    }

    public function test_each_card_says_the_state_of_the_project_and_the_filter_keeps_the_finished_ones(): void
    {
        $this->travelTo('2027-01-13 10:00');
        $cycle = Cycle::factory()->create(['order' => 3]);
        $grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);
        $student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');

        $cases = [
            'Proyecto atrasado' => ['2027-01-12', null],
            'Proyecto de hoy' => ['2027-01-13', null],
            'Proyecto de mañana' => ['2027-01-14', null],
            'Proyecto con tiempo' => ['2027-01-20', null],
            'Proyecto cerrado' => ['2027-01-12', 'submitted'],
        ];

        foreach ($cases as $title => [$due, $status]) {
            $project = Project::factory()->create(['cycle_id' => $cycle->id, 'title' => $title]);
            $phase = $project->phases()->first();
            $evidence = ExpectedEvidence::factory()->create(['phase_id' => $phase->id]);
            StudentPhaseSchedule::factory()->create([
                'student_id' => $student->id, 'phase_id' => $phase->id,
                'start_date' => '2027-01-01', 'end_date' => $due,
            ]);

            if ($status !== null) {
                Submission::factory()->create([
                    'expected_evidence_id' => $evidence->id, 'student_id' => $student->id, 'status' => $status,
                ]);
            }
        }

        $this->actingAs($student);

        $component = Livewire::test(MyProjects::class)
            ->assertSee(['Ya venció', 'Vence hoy', 'Vence mañana', 'Vence en 7 días', 'Terminado', 'Ver proyecto'])
            ->assertSee('Entrega: 20 de enero');

        $component->call('showOnly', 'terminados')
            ->assertSee('Proyecto cerrado')
            ->assertDontSee('Proyecto atrasado');

        Livewire::withQueryParams(['ver' => 'cualquier-cosa'])->test(MyProjects::class)
            ->assertSee(['Proyecto cerrado', 'Proyecto atrasado']);
    }

    public function test_the_finished_filter_says_when_there_is_nothing(): void
    {
        $cycle = Cycle::factory()->create();
        $grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);
        $student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
        Project::factory()->create(['cycle_id' => $cycle->id]);

        $this->actingAs($student);

        Livewire::test(MyProjects::class)
            ->call('showOnly', 'terminados')
            ->assertSee('Todavía no tienes proyectos terminados.');
    }
}
