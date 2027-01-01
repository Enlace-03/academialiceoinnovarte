<?php

namespace Tests\Feature\Project;

use App\Models\User;
use App\Modules\Assessment\Models\Evaluation;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Actions\ResolveStudentActivitiesAction;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\StudentPhaseSchedule;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResolveStudentActivitiesActionTest extends TestCase
{
    use RefreshDatabase;

    private Cycle $cycle;

    private User $student;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);
        $this->travelTo('2027-01-13 10:00');

        $this->cycle = Cycle::factory()->create();
        $grade = SchoolGrade::factory()->create(['cycle_id' => $this->cycle->id]);
        $this->student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
        $this->project = Project::factory()->create(['cycle_id' => $this->cycle->id]);
    }

    /** Cada fase tiene una sola fecha por estudiante: una evidencia por fase nueva. */
    private function evidence(?string $due, ?string $status = null): ExpectedEvidence
    {
        $phase = \App\Modules\Project\Models\Phase::factory()->create(['project_id' => $this->project->id]);
        $evidence = ExpectedEvidence::factory()->create(['phase_id' => $phase->id]);

        if ($due !== null) {
            StudentPhaseSchedule::factory()->create([
                'student_id' => $this->student->id,
                'phase_id' => $phase->id,
                'start_date' => '2027-01-01',
                'end_date' => $due,
            ]);
        }

        if ($status !== null) {
            Submission::factory()->create([
                'expected_evidence_id' => $evidence->id,
                'student_id' => $this->student->id,
                'status' => $status,
            ]);
        }

        return $evidence;
    }

    public function test_it_gives_each_state_including_the_date_limits(): void
    {
        $expected = [
            $this->evidence('2027-01-12')->id => 'overdue',
            $this->evidence('2027-01-13')->id => 'immediate',
            $this->evidence('2027-01-14')->id => 'immediate',
            $this->evidence('2027-01-15')->id => 'upcoming',
            $this->evidence(null)->id => 'undated',
            $this->evidence('2027-01-12', 'draft')->id => 'overdue',
            $this->evidence('2027-01-12', 'submitted')->id => 'delivered',
            $this->evidence('2027-01-12', 'returned')->id => 'returned',
            $this->evidence('2027-01-12', 'evaluated')->id => 'graded',
        ];

        $states = app(ResolveStudentActivitiesAction::class)->execute($this->student)
            ->mapWithKeys(fn (array $a) => [$a['evidence']->id => $a['state']])
            ->all();

        $this->assertEquals($expected, $states);
    }

    public function test_a_corrected_and_resent_work_is_delivered_not_graded(): void
    {
        $evidence = $this->evidence('2027-01-20', 'submitted');
        Evaluation::factory()->create([
            'submission_id' => Submission::query()->where('expected_evidence_id', $evidence->id)->value('id'),
            'evaluator_type' => 'teacher',
        ]);

        $activity = app(ResolveStudentActivitiesAction::class)->execute($this->student)->firstOrFail();

        $this->assertSame('delivered', $activity['state']);
    }

    public function test_draft_projects_and_other_cycles_are_left_out_even_when_passed_in(): void
    {
        $mine = $this->evidence('2027-01-20');
        $draft = Project::factory()->draft()->create(['cycle_id' => $this->cycle->id]);
        $otherCycle = Project::factory()->create();

        foreach ([$draft, $otherCycle] as $project) {
            ExpectedEvidence::factory()->create(['phase_id' => $project->phases()->firstOrFail()->id]);
        }

        $all = app(ResolveStudentActivitiesAction::class)->execute($this->student);
        $passed = app(ResolveStudentActivitiesAction::class)
            ->execute($this->student, Project::query()->get());

        $this->assertSame([$mine->id], $all->pluck('evidence.id')->all());
        $this->assertSame([$mine->id], $passed->pluck('evidence.id')->all());
    }

    public function test_a_range_keeps_only_dated_activities_inside_it(): void
    {
        $inside = $this->evidence('2027-01-31');
        $this->evidence('2027-02-01');
        $this->evidence(null);

        $found = app(ResolveStudentActivitiesAction::class)->execute(
            $this->student,
            from: \Illuminate\Support\Carbon::parse('2027-01-01'),
            to: \Illuminate\Support\Carbon::parse('2027-01-31')->endOfDay(),
        );

        $this->assertSame([$inside->id], $found->pluck('evidence.id')->all());
    }

    public function test_the_number_of_queries_does_not_grow_with_the_activities(): void
    {
        $count = function (): int {
            $student = User::query()->findOrFail($this->student->id);
            DB::flushQueryLog();
            DB::enableQueryLog();
            app(ResolveStudentActivitiesAction::class)->execute($student);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $this->evidence('2027-01-20', 'evaluated');
        $this->evidence('2027-01-21', 'submitted');
        $withTwo = $count();

        foreach (range(1, 8) as $i) {
            $this->evidence('2027-01-22', 'submitted');
        }

        $this->assertSame($withTwo, $count());
    }
}
