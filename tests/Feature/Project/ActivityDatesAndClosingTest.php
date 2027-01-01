<?php

namespace Tests\Feature\Project;

use App\Models\User;
use App\Modules\Assessment\Actions\RegisterSubmissionAction;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Communication\Actions\SendProjectClosingNoticesAction;
use App\Modules\Communication\Notifications\ProjectClosingSoon;
use App\Modules\Communication\Actions\SendSubmissionDeadlineRemindersAction;
use App\Modules\Communication\Notifications\SubmissionDeadlineReminder;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\StudentPhaseSchedule;
use App\Modules\Project\Support\ActivityDueDate;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ActivityDatesAndClosingTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        // 20:00 en Colombia del 12 de marzo: en UTC ya es 13.
        $this->travelTo('2027-03-13 01:00:00');

        $cycle = Cycle::factory()->create(['order' => 3]);
        $grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);
        $this->student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
        $this->project = Project::factory()->create(['cycle_id' => $cycle->id]);
    }

    private function evidence(array $attributes = []): ExpectedEvidence
    {
        return ExpectedEvidence::factory()->create(['phase_id' => $this->project->phases()->first()->id, ...$attributes]);
    }

    private function deliver(ExpectedEvidence $evidence, array $data): Submission
    {
        return app(RegisterSubmissionAction::class)->execute($evidence->fresh(), $this->student, ['require_content' => true, ...$data]);
    }

    public function test_the_personal_schedule_only_counts_when_it_extends_the_activity_date(): void
    {
        $evidence = $this->evidence(['due_date' => '2027-03-20']);
        $this->assertSame('2027-03-20', ActivityDueDate::forStudent($evidence, $this->student->id)->toDateString());

        $schedule = StudentPhaseSchedule::factory()->create(['student_id' => $this->student->id, 'phase_id' => $evidence->phase_id, 'end_date' => '2027-03-15']);
        $this->assertSame('2027-03-20', ActivityDueDate::forStudent($evidence, $this->student->id)->toDateString());

        $schedule->update(['end_date' => '2027-03-25']);
        $this->assertSame('2027-03-25', ActivityDueDate::forStudent($evidence, $this->student->id)->toDateString());
    }

    public function test_the_project_stays_open_the_whole_closing_day_in_colombia(): void
    {
        $this->project->update(['closes_on' => '2027-03-12']);
        $evidence = $this->evidence();

        $this->assertTrue($this->student->can('create', [Submission::class, $evidence->fresh()]));
        $this->deliver($evidence, ['text_content' => 'Justo a tiempo']);

        $this->travelTo('2027-03-13 06:00:00');
        $late = $this->evidence();

        $this->assertFalse($this->student->can('create', [Submission::class, $late->fresh()]));
        $this->expectException(ValidationException::class);
        $this->deliver($late, ['text_content' => 'Tarde']);
    }

    public function test_a_returned_submission_can_still_be_corrected_after_closing(): void
    {
        $this->project->update(['closes_on' => '2027-03-01']);
        $evidence = $this->evidence();
        $submission = Submission::factory()->create(['expected_evidence_id' => $evidence->id, 'student_id' => $this->student->id, 'status' => 'returned']);

        $this->assertTrue($this->student->can('update', $submission));
        $this->assertSame('submitted', $this->deliver($evidence, ['text_content' => 'Corregido'])->status);
    }

    public function test_only_the_chosen_formats_are_received(): void
    {
        $evidence = $this->evidence(['accepted_formats' => ['video']]);
        $youtube = [['type' => 'link', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']];

        $this->assertSame('submitted', $this->deliver($evidence, ['attachments' => $youtube])->status);

        foreach ([['text_content' => 'Un texto'], ['attachments' => [['type' => 'link', 'url' => 'https://example.com']]]] as $data) {
            try {
                $this->deliver($evidence, $data);
                $this->fail('Debió rechazarse el formato.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_the_activity_date_reminder_is_sent_once(): void
    {
        Notification::fake();
        $this->evidence(['due_date' => '2027-03-15']);

        $this->assertSame(1, app(SendSubmissionDeadlineRemindersAction::class)->execute());
        $this->assertSame(0, app(SendSubmissionDeadlineRemindersAction::class)->execute());
        Notification::assertSentToTimes($this->student, SubmissionDeadlineReminder::class, 1);
    }

    public function test_the_author_is_warned_three_days_and_one_day_before_closing(): void
    {
        Notification::fake();
        $author = User::factory()->create()->assignRole('teacher');
        $this->project->update(['created_by_user_id' => $author->id, 'closes_on' => '2027-03-15']);
        $this->evidence();
        $run = fn () => app(SendProjectClosingNoticesAction::class)->execute();

        $this->assertSame(1, $run());
        $this->assertSame(0, $run());
        Notification::assertSentTo($author, ProjectClosingSoon::class, fn (ProjectClosingSoon $n) => str_contains($n->toArray($author)['message'], 'cierra el 15 de marzo. Falta 1 estudiante'));

        $this->travelTo('2027-03-14 15:00:00');
        $this->assertSame(1, $run());
    }
}
