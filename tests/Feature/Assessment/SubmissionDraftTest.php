<?php

namespace Tests\Feature\Assessment;

use App\Filament\Academic\Resources\Projects\Pages\EditProject;
use App\Filament\Academic\Resources\Projects\RelationManagers\ExpectedEvidencesRelationManager;
use App\Models\User;
use App\Modules\Assessment\Actions\EvaluateSubmissionAction;
use App\Modules\Assessment\Actions\RegisterSubmissionAction;
use App\Modules\Assessment\Actions\WithdrawSubmissionAction;
use App\Modules\Assessment\Models\Evaluation;
use App\Modules\Assessment\Models\Rubric;
use App\Modules\Assessment\Models\RubricCriterion;
use App\Modules\Assessment\Models\RubricLevel;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Communication\Notifications\SubmissionDeadlineReminder;
use App\Modules\Communication\Actions\SendSubmissionDeadlineRemindersAction;
use App\Modules\Community\Models\ForumPost;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Actions\ResolvePendingEvidencesForStudentAction;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\StudentPhaseSchedule;
use App\Modules\Tracking\Models\LearningEvent;
use App\Modules\Tracking\Models\StudentProgress;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RubricLevelSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Borrador y "Anular entrega" (fase 1, E2): un borrador no existe para nadie
 * más que su autor.
 */
class SubmissionDraftTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Project $project;

    private ExpectedEvidence $evidence;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);
        $this->seed(RubricLevelSeeder::class);
        Institution::factory()->create();
        Storage::fake('local');

        $cycle = Cycle::factory()->create(['order' => 3]);
        $grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);

        $this->teacher = User::factory()->create()->assignRole('teacher');
        $this->student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
        $this->project = Project::factory()->create([
            'cycle_id' => $cycle->id,
            'created_by_user_id' => $this->teacher->id,
        ]);
        $this->evidence = ExpectedEvidence::factory()->create(['phase_id' => $this->project->phases()->first()->id]);
    }

    private function save(string $status, array $data = []): Submission
    {
        return app(RegisterSubmissionAction::class)->execute($this->evidence, $this->student, $data + [
            'status' => $status,
            'require_content' => true,
            'text_content' => 'Mi respuesta.',
            'attachments' => [['type' => 'link', 'url' => 'https://example.com/a']],
        ]);
    }

    private function dueIn(int $days): void
    {
        StudentPhaseSchedule::factory()->create([
            'student_id' => $this->student->id,
            'phase_id' => $this->evidence->phase_id,
            'start_date' => \App\Modules\Shared\Support\SchoolClock::today()->subWeek()->toDateString(),
            'end_date' => \App\Modules\Shared\Support\SchoolClock::today()->addDays($days)->toDateString(),
        ]);
    }

    private function progressPct(): int
    {
        return (int) (StudentProgress::query()
            ->where('student_id', $this->student->id)
            ->where('project_id', $this->project->id)
            ->whereNull('phase_id')
            ->value('progress_pct') ?? 0);
    }

    public function test_a_draft_has_no_submission_date_and_notifies_nobody(): void
    {
        Notification::fake();

        $draft = $this->save('draft');

        $this->assertSame('draft', $draft->status);
        $this->assertNull($draft->fresh()->submitted_at);
        Notification::assertNothingSent();
        $this->assertSame(0, LearningEvent::query()->count());
        $this->assertSame(0, $this->progressPct());
    }

    public function test_a_draft_is_still_pending_and_gets_the_deadline_reminder(): void
    {
        $this->dueIn(1);
        $this->save('draft');

        $pending = app(ResolvePendingEvidencesForStudentAction::class)->execute($this->student);
        $this->assertTrue($pending->pluck('evidence.id')->contains($this->evidence->id));

        Notification::fake();
        app(SendSubmissionDeadlineRemindersAction::class)->execute();
        Notification::assertSentTo($this->student, SubmissionDeadlineReminder::class);
    }

    public function test_only_the_author_can_see_a_draft_and_download_its_attachments(): void
    {
        $draft = $this->save('draft', [
            'attachments' => [['type' => 'photo', 'file' => \Illuminate\Http\UploadedFile::fake()->image('a.jpg', 50, 50)]],
        ]);
        $attachment = $draft->attachments()->firstOrFail();
        $rector = User::factory()->create()->assignRole('rector');
        $guardian = User::factory()->create()->assignRole('parent');
        $guardian->children()->attach($this->student->id, ['relationship' => 'madre']);

        $this->assertTrue($this->student->can('view', $draft));

        foreach ([$this->teacher, $rector, $guardian] as $other) {
            $this->assertFalse($other->can('view', $draft));
            $this->actingAs($other)
                ->get(route('submissions.attachments.show', $attachment))
                ->assertForbidden();
        }

        $this->assertFalse($this->teacher->can('create', [Evaluation::class, $draft]));
    }

    public function test_saving_twice_keeps_one_row_and_submitting_it_notifies_once(): void
    {
        Notification::fake();

        $first = $this->save('draft');
        $kept = [['type' => 'link', 'existing_id' => $first->attachments()->value('id')]];
        $this->save('draft', ['attachments' => $kept]);
        $submitted = $this->save('submitted', ['attachments' => $kept]);

        $this->assertSame($first->id, $submitted->id);
        $this->assertSame(1, Submission::query()->count());
        $this->assertSame(1, $submitted->attachments()->count());
        $this->assertSame('submitted', $submitted->status);
        $this->assertNotNull($submitted->submitted_at);
        Notification::assertCount(1);
        $this->assertGreaterThan(0, $this->progressPct());
    }

    public function test_submitting_empty_fails_but_an_empty_draft_is_allowed(): void
    {
        $empty = ['text_content' => '   ', 'attachments' => []];

        $this->assertSame('draft', $this->save('draft', $empty)->status);

        $this->expectException(ValidationException::class);
        $this->save('submitted', $empty);
    }

    public function test_a_returned_or_submitted_work_cannot_be_saved_as_draft(): void
    {
        $submission = $this->save('submitted');

        foreach (['submitted', 'returned', 'evaluated'] as $status) {
            $submission->update(['status' => $status]);

            try {
                $this->save('draft', ['text_content' => 'Otro texto.']);
                $this->fail("Se guardó como borrador una entrega {$status}.");
            } catch (ValidationException) {
                $this->assertSame($status, $submission->fresh()->status);
                $this->assertSame('Mi respuesta.', $submission->fresh()->text_content);
            }
        }
    }

    public function test_withdrawing_goes_back_to_draft_recalculates_and_records_the_event(): void
    {
        $this->dueIn(0);
        $submission = $this->save('submitted');
        $this->assertGreaterThan(0, $this->progressPct());
        $this->assertTrue($this->student->can('withdraw', $submission));

        app(WithdrawSubmissionAction::class)->execute($submission);

        $submission->refresh();
        $this->assertSame('draft', $submission->status);
        $this->assertNull($submission->submitted_at);
        $this->assertSame('Mi respuesta.', $submission->text_content);
        $this->assertSame(1, $submission->attachments()->count());
        $this->assertSame(0, $this->progressPct());
        $this->assertDatabaseHas('learning_events', [
            'student_id' => $this->student->id,
            'event_type' => 'submission_withdrawn',
        ]);
    }

    public function test_withdrawing_is_refused_when_late_evaluated_from_the_forum_or_by_another_student(): void
    {
        $submission = $this->save('submitted');
        $other = User::factory()->create()->assignRole('student');
        $this->assertFalse($other->can('withdraw', $submission));

        $this->dueIn(-1);
        $this->assertRefused($submission);

        StudentPhaseSchedule::query()->update(['end_date' => \App\Modules\Shared\Support\SchoolClock::today()->addWeek()->toDateString()]);
        $evaluation = Evaluation::factory()->create([
            'submission_id' => $submission->id,
            'evaluator_type' => 'teacher',
        ]);
        $this->assertRefused($submission);

        Evaluation::query()->whereKey($evaluation->id)->update(['evaluator_type' => 'self']);
        $submission->update(['forum_post_id' => ForumPost::factory()->create()->id]);
        $this->assertRefused($submission);
    }

    private function assertRefused(Submission $submission): void
    {
        $this->assertFalse($this->student->can('withdraw', $submission->fresh()));

        try {
            app(WithdrawSubmissionAction::class)->execute($submission);
            $this->fail('Se anuló una entrega que no se podía.');
        } catch (ValidationException) {
            $this->assertSame('submitted', $submission->fresh()->status);
        }
    }

    public function test_a_draft_cannot_be_evaluated(): void
    {
        $draft = $this->save('draft');

        $this->expectException(ValidationException::class);
        app(EvaluateSubmissionAction::class)->execute($this->teacher, $draft, []);
    }

    public function test_batch_evaluation_skips_the_withdrawn_one_and_saves_the_rest(): void
    {
        $rubric = Rubric::factory()->create();
        $criterion = RubricCriterion::factory()->for($rubric)->create();
        $this->evidence->update(['rubric_id' => $rubric->id]);

        $kept = $this->save('submitted');
        $second = User::factory()->create()->assignRole('student');
        $withdrawn = Submission::factory()->create([
            'expected_evidence_id' => $this->evidence->id,
            'student_id' => $second->id,
        ]);
        Submission::factory()->draft()->create([
            'expected_evidence_id' => $this->evidence->id,
            'student_id' => User::factory()->create()->id,
        ]);

        $this->actingAs($this->teacher);
        Filament::setCurrentPanel(Filament::getPanel('academic'));

        $manager = Livewire::test(ExpectedEvidencesRelationManager::class, [
            'ownerRecord' => $this->project,
            'pageClass' => EditProject::class,
        ])->mountTableAction('evaluateSubmissions', $this->evidence);

        $rows = $manager->get('mountedActions.0.data.submissions');
        $this->assertCount(2, $rows, 'El borrador no debe aparecer para evaluar.');

        $level = RubricLevel::where('key', 'logro_esperado')->firstOrFail();

        foreach (array_keys($rows) as $key) {
            $manager->set("mountedActions.0.data.submissions.{$key}.results.{$criterion->id}", $level->id);
        }

        $withdrawn->update(['status' => 'draft', 'submitted_at' => null]);

        $manager->callMountedTableAction()->assertHasNoTableActionErrors()->assertNotified('1 entrega fue anulada y no se evaluó');

        $this->assertSame('evaluated', $kept->fresh()->status);
        $this->assertSame('draft', $withdrawn->fresh()->status);
        $this->assertSame(1, Evaluation::query()->count());
    }
}
