<?php

namespace Tests\Feature\Student;

use App\Livewire\Student\ProjectShow;
use App\Models\User;
use App\Modules\Assessment\Models\Evaluation;
use App\Modules\Assessment\Models\EvaluationResult;
use App\Modules\Assessment\Models\RubricLevel;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Guide;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\Resource;
use App\Modules\Tracking\Models\StudentProgress;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RubricLevelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectShowTest extends TestCase
{
    use RefreshDatabase;

    private Cycle $ownCycle;

    private User $student;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);

        $this->ownCycle = Cycle::factory()->create();
        $grade = SchoolGrade::factory()->create(['cycle_id' => $this->ownCycle->id]);
        $this->student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
        $this->project = Project::factory()->create(['cycle_id' => $this->ownCycle->id, 'title' => 'Huerta escolar']);
    }

    public function test_student_in_own_cycle_can_view_the_project(): void
    {
        $response = $this->actingAs($this->student)->get(route('student.projects.show', $this->project->uuid));

        $response->assertOk();
        $response->assertSee('Huerta escolar');
    }

    public function test_student_in_other_cycle_is_forbidden_even_via_direct_url(): void
    {
        $otherCycle = Cycle::factory()->create();
        $otherGrade = SchoolGrade::factory()->create(['cycle_id' => $otherCycle->id]);
        $otherStudent = User::factory()->create(['school_grade_id' => $otherGrade->id])->assignRole('student');

        $this->actingAs($otherStudent)
            ->get(route('student.projects.show', $this->project->uuid))
            ->assertForbidden();
    }

    /**
     * Defensa en profundidad: el middleware role:student bloquea ANTES de
     * que se evalúe ninguna Policy -- un teacher/parent recibe 403 aquí
     * incluso si nunca se llega a instanciar ProjectShow ni a resolver el
     * {project} de la URL.
     */
    public function test_teacher_cannot_access_project_show_route_middleware(): void
    {
        $teacher = User::factory()->create()->assignRole('teacher');

        $this->actingAs($teacher)
            ->get(route('student.projects.show', $this->project->uuid))
            ->assertForbidden();
    }

    public function test_parent_cannot_access_project_show_route_middleware(): void
    {
        $parent = User::factory()->create()->assignRole('parent');

        $this->actingAs($parent)
            ->get(route('student.projects.show', $this->project->uuid))
            ->assertForbidden();
    }

    public function test_shows_phases_guides_and_resources(): void
    {
        $phase = $this->project->phases()->first();
        Guide::factory()->create(['phase_id' => $phase->id, 'title' => 'Guía de siembra']);
        Resource::factory()->create(['phase_id' => $phase->id, 'guide_id' => null, 'title' => 'Video introductorio']);

        $response = $this->actingAs($this->student)->get(route('student.projects.show', $this->project->uuid));

        $response->assertOk();
        $response->assertSee($phase->name);
        $response->assertSee('Guía de siembra');
        $response->assertSee('Video introductorio');
    }

    /**
     * Defensa en profundidad: 'url_or_path' no tenía validación de esquema
     * antes de este fix, así que puede existir un registro viejo con
     * 'javascript:' -- la vista debe caer a texto plano en vez de un <a
     * href> clicable, sin importar cómo haya entrado el dato a la BD.
     */
    public function test_a_resource_with_a_non_http_scheme_does_not_render_as_a_link(): void
    {
        $phase = $this->project->phases()->first();
        Resource::factory()->create([
            'phase_id' => $phase->id,
            'guide_id' => null,
            'title' => 'Recurso sospechoso',
            'url_or_path' => 'javascript://x%0Aalert(1)',
        ]);

        $response = $this->actingAs($this->student)->get(route('student.projects.show', $this->project->uuid));

        $response->assertOk();
        $response->assertSee('Recurso sospechoso');
        $response->assertDontSee('javascript://x%0Aalert(1)', false);
    }

    private function stateOf(ExpectedEvidence $evidence): string
    {
        $component = Livewire::actingAs($this->student)->test(ProjectShow::class, ['project' => $this->project]);

        return $component->instance()->activities()->firstWhere('evidence.id', $evidence->id)['state'];
    }

    public function test_activity_without_a_submission_is_not_delivered(): void
    {
        $evidence = ExpectedEvidence::factory()->create(['phase_id' => $this->project->phases()->first()->id]);

        $this->assertSame('undated', $this->stateOf($evidence));
    }

    public function test_activity_with_an_unevaluated_submission_is_delivered(): void
    {
        $evidence = ExpectedEvidence::factory()->create(['phase_id' => $this->project->phases()->first()->id]);
        Submission::factory()->create([
            'expected_evidence_id' => $evidence->id,
            'student_id' => $this->student->id,
        ]);

        $this->assertSame('delivered', $this->stateOf($evidence));
    }

    public function test_graded_activity_shows_the_qualitative_level_and_feedback_never_a_number(): void
    {
        $this->seed(RubricLevelSeeder::class);

        $evidence = ExpectedEvidence::factory()->create(['phase_id' => $this->project->phases()->first()->id]);
        $submission = Submission::factory()->create([
            'expected_evidence_id' => $evidence->id,
            'student_id' => $this->student->id,
            'status' => 'evaluated',
        ]);
        $evaluation = Evaluation::factory()->create([
            'submission_id' => $submission->id,
            'evaluator_type' => 'teacher',
            'feedback' => 'Excelente trabajo en equipo.',
        ]);
        EvaluationResult::factory()->create([
            'evaluation_id' => $evaluation->id,
            'rubric_level_id' => RubricLevel::where('key', 'logro_destacado')->firstOrFail()->id,
        ]);

        $this->assertSame('graded', $this->stateOf($evidence));

        $response = $this->actingAs($this->student)->get(route('student.projects.show', $this->project->uuid));
        $response->assertSee('Logro destacado');
        $response->assertSee('Excelente trabajo en equipo.');
    }

    public function test_activity_state_only_reflects_the_authenticated_students_own_submission(): void
    {
        $otherStudent = User::factory()->create(['school_grade_id' => $this->student->school_grade_id])->assignRole('student');
        $evidence = ExpectedEvidence::factory()->create(['phase_id' => $this->project->phases()->first()->id]);
        Submission::factory()->create([
            'expected_evidence_id' => $evidence->id,
            'student_id' => $otherStudent->id,
        ]);

        $this->assertSame('undated', $this->stateOf($evidence));
    }

    public function test_the_first_undelivered_activity_is_open_by_default(): void
    {
        $phase = $this->project->phases()->first();
        $done = ExpectedEvidence::factory()->create(['phase_id' => $phase->id]);
        $next = ExpectedEvidence::factory()->create(['phase_id' => $phase->id]);
        Submission::factory()->create(['expected_evidence_id' => $done->id, 'student_id' => $this->student->id]);

        Livewire::actingAs($this->student)->test(ProjectShow::class, ['project' => $this->project])
            ->assertSet('openEvidenceId', $next->id);
    }

    public function test_the_activity_url_opens_that_activity_and_rejects_one_of_another_project(): void
    {
        $evidence = ExpectedEvidence::factory()->create(['phase_id' => $this->project->phases()->first()->id]);
        $other = Project::factory()->create(['cycle_id' => $this->ownCycle->id]);
        $foreign = ExpectedEvidence::factory()->create(['phase_id' => $other->phases()->first()->id]);

        $this->actingAs($this->student)
            ->get(route('student.evidence.show', [$this->project, $evidence]))
            ->assertOk()
            ->assertSee('Tu entrega');

        $this->actingAs($this->student)
            ->get(route('student.evidence.show', [$this->project, $foreign]))
            ->assertNotFound();
    }

    public function test_the_anchors_that_stored_notifications_use_are_on_the_page(): void
    {
        $phase = $this->project->phases()->first();

        $this->actingAs($this->student)
            ->get(route('student.projects.show', $this->project->uuid))
            ->assertSee('id="fase-'.$phase->id.'"', false)
            ->assertSee('id="chat-individual"', false);
    }

    /**
     * Hito de estrellas: ciclos 1-2 (Proyectivo, Contextual) ven
     * <x-progress-stars>, nunca la barra ni el "{{ pct }}%" al mismo tiempo
     * -- User::isInEarlyCycle(). 47% (no múltiplo de 10) confirma también
     * el relleno parcial vía aria-label.
     */
    public function test_student_in_early_cycle_sees_stars_instead_of_the_bar(): void
    {
        $earlyCycle = Cycle::factory()->create(['order' => 1]);
        $grade = SchoolGrade::factory()->create(['cycle_id' => $earlyCycle->id]);
        $student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
        $project = Project::factory()->create(['cycle_id' => $earlyCycle->id]);
        StudentProgress::factory()->create([
            'student_id' => $student->id,
            'project_id' => $project->id,
            'phase_id' => null,
            'progress_pct' => 47,
        ]);

        $response = $this->actingAs($student)->get(route('student.projects.show', $project->uuid));

        $response->assertOk();
        // Estrellas presentes (aria-label con el % real, para lectores de
        // pantalla) y NUNCA la barra ni su "47%" visible al mismo tiempo.
        $response->assertSee('aria-label="47% de avance"', false);
        $response->assertDontSee('47 %');
        $response->assertDontSee('role="progressbar"', false);
    }

    public function test_student_in_late_cycle_still_sees_the_numeric_bar(): void
    {
        $lateCycle = Cycle::factory()->create(['order' => 3]);
        $grade = SchoolGrade::factory()->create(['cycle_id' => $lateCycle->id]);
        $student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
        $project = Project::factory()->create(['cycle_id' => $lateCycle->id]);
        StudentProgress::factory()->create([
            'student_id' => $student->id,
            'project_id' => $project->id,
            'phase_id' => null,
            'progress_pct' => 47,
        ]);

        $response = $this->actingAs($student)->get(route('student.projects.show', $project->uuid));

        $response->assertOk();
        $response->assertSee('47 %');
        $response->assertSee('role="progressbar"', false);
        $response->assertDontSee('aria-label="47% de avance"', false);
    }
}
