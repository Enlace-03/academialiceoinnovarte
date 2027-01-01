<?php

namespace Tests\Feature\Assessment;

use App\Models\User;
use App\Modules\Assessment\Actions\CreateRubricAction;
use App\Modules\Assessment\Actions\DeleteRubricAction;
use App\Modules\Assessment\Actions\EvaluateSubmissionAction;
use App\Modules\Assessment\Actions\GenerateReportCardAction;
use App\Modules\Assessment\Actions\ListActivityStudentsAction;
use App\Modules\Assessment\Actions\UpdateRubricAction;
use App\Modules\Assessment\Models\Rubric;
use App\Modules\Assessment\Models\RubricLevel;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Identity\Actions\SetTeacherPermissionAction;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Project;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RubricLevelSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RubricAndOverallLevelTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RubricLevelSeeder::class);
        Institution::factory()->create();

        $this->teacher = User::factory()->create()->assignRole('teacher');
        $cycle = Cycle::factory()->create();
        $grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);
        $this->student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
        $this->project = Project::factory()->create(['cycle_id' => $cycle->id, 'created_by_user_id' => $this->teacher->id]);
    }

    private function data(array $names = ['Claridad', 'Trabajo en equipo'], array $ids = []): array
    {
        return [
            'name' => 'Rúbrica de prueba',
            'criteria' => collect($names)->map(fn (string $name, int $i): array => [
                'id' => $ids[$i] ?? null,
                'name' => $name,
                'levels' => ['inicio' => 'a', 'en_proceso' => 'b', 'logro_esperado' => 'c', 'logro_destacado' => 'd'],
            ])->all(),
        ];
    }

    private function level(string $key): int
    {
        return RubricLevel::where('key', $key)->value('id');
    }

    private function submission(Rubric $rubric): Submission
    {
        $evidence = ExpectedEvidence::factory()->create(['phase_id' => $this->project->phases()->first()->id, 'rubric_id' => $rubric->id]);

        return Submission::factory()->create(['expected_evidence_id' => $evidence->id, 'student_id' => $this->student->id, 'status' => 'submitted']);
    }

    private function evaluate(Submission $submission, Rubric $rubric, string $criteria, ?string $overall = null, ?string $observation = null, ?string $seen = null)
    {
        return app(EvaluateSubmissionAction::class)->execute(
            $this->teacher,
            $submission,
            $rubric->criteria()->pluck('id')->mapWithKeys(fn ($id) => [$id => $this->level($criteria)])->all(),
            overallLevelId: $overall === null ? null : $this->level($overall),
            observation: $observation,
            seenSubmittedAt: $seen,
        );
    }

    public function test_only_the_author_or_the_extra_permission_changes_a_rubric(): void
    {
        $rubric = app(CreateRubricAction::class)->execute($this->teacher, $this->data());
        $other = User::factory()->create()->assignRole('teacher');
        $rector = User::factory()->create()->assignRole('rector');

        $this->assertTrue($this->teacher->can('update', $rubric));
        $this->assertTrue($rector->can('update', $rubric));
        $this->assertTrue($other->can('view', $rubric));
        $this->assertFalse($other->can('delete', $rubric));

        try {
            app(DeleteRubricAction::class)->execute($other, $rubric);
            $this->fail('Otro docente no puede eliminarla.');
        } catch (AuthorizationException) {
        }

        app(SetTeacherPermissionAction::class)->execute($rector, $other, 'rubrics.update.all', true);
        $this->assertTrue($other->fresh()->can('delete', $rubric));

        app(SetTeacherPermissionAction::class)->execute($rector, $other->fresh(), 'rubrics.update.all', false);
        $this->assertFalse($other->fresh()->can('delete', $rubric));
        $this->assertTrue($other->fresh()->can('rubrics.manage'));
    }

    public function test_nobody_grants_what_they_cannot_grant(): void
    {
        $other = User::factory()->create()->assignRole('teacher');

        $this->expectException(\Throwable::class);
        app(SetTeacherPermissionAction::class)->execute($this->teacher, $other, 'rubrics.update.all', true);
    }

    public function test_criteria_are_frozen_once_there_are_evaluations(): void
    {
        $rubric = app(CreateRubricAction::class)->execute($this->teacher, $this->data());
        $this->evaluate($this->submission($rubric), $rubric, 'logro_esperado');
        $ids = $rubric->criteria()->orderBy('position')->pluck('id')->all();

        app(UpdateRubricAction::class)->execute($this->teacher, $rubric, $this->data(['Claridad al exponer', 'Trabajo en equipo'], $ids));
        $this->assertSame('Claridad al exponer', $rubric->criteria()->orderBy('position')->value('name'));

        $this->expectException(ValidationException::class);
        app(UpdateRubricAction::class)->execute($this->teacher, $rubric, $this->data(['Claridad'], [$ids[0]]));
    }

    public function test_the_chosen_overall_level_wins_until_evaluated_without_it(): void
    {
        $rubric = app(CreateRubricAction::class)->execute($this->teacher, $this->data());
        $submission = $this->submission($rubric);

        $evaluation = $this->evaluate($submission, $rubric, 'inicio', 'logro_destacado', 'Apoyo en casa');
        $this->assertSame('logro_destacado', $evaluation->fresh()->consolidatedLevel()->key);
        $report = app(GenerateReportCardAction::class)->reportData($this->student, $this->project->year);
        $this->assertStringContainsString('Logro destacado', json_encode($report));

        $evaluation = $this->evaluate($submission->fresh(), $rubric, 'inicio');
        $this->assertSame('inicio', $evaluation->fresh()->consolidatedLevel()->key);
        $this->assertSame('Apoyo en casa', $evaluation->fresh()->observation);
    }

    public function test_a_submission_that_changed_meanwhile_is_not_evaluated(): void
    {
        $rubric = app(CreateRubricAction::class)->execute($this->teacher, $this->data());

        $this->expectException(ValidationException::class);
        $this->evaluate($this->submission($rubric), $rubric, 'inicio', seen: '2020-01-01 00:00:00');
    }

    public function test_a_draft_looks_like_nothing_in_the_student_list(): void
    {
        $rubric = app(CreateRubricAction::class)->execute($this->teacher, $this->data());
        $submission = $this->submission($rubric);
        $submission->update(['status' => 'draft']);

        $row = app(ListActivityStudentsAction::class)->execute($submission->expectedEvidence)->sole();

        $this->assertSame('missing', $row['state']);
        $this->assertNull($row['submission']);
    }
}
