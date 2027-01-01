<?php

namespace Tests\Feature\Community;

use App\Models\User;
use App\Modules\Communication\Notifications\ForumActivity;
use App\Modules\Community\Actions\CreateForumPostAction;
use App\Modules\Community\Actions\UserHasCommunityContentAction;
use App\Modules\Community\Models\ForumPost;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\ClosingState;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\Project;
use App\Modules\Tracking\Models\LearningEvent;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ForumVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private SchoolGrade $grade;

    private SchoolGrade $siblingGrade;

    private SchoolGrade $otherGrade;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();

        $cycle = Cycle::factory()->create();
        $this->grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);
        $this->siblingGrade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);
        $this->otherGrade = SchoolGrade::factory()->create(['cycle_id' => Cycle::factory()->create()->id]);
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role);
    }

    private function open(array $attributes = []): ForumThread
    {
        return ForumThread::factory()->create($attributes + ['project_id' => null, 'kind' => 'abierto']);
    }

    public function test_the_policy_and_the_query_agree_for_every_person_and_thread(): void
    {
        $teacher = $this->user('teacher');
        $otherTeacher = $this->user('teacher');
        $people = [
            $teacher, $otherTeacher, $this->user('rector'), $this->user('coordinator'), $this->user('secretary'), $this->user('parent'),
            $this->user('student', ['school_grade_id' => $this->grade->id]),
            $this->user('student', ['school_grade_id' => $this->siblingGrade->id]),
            $this->user('student', ['school_grade_id' => $this->otherGrade->id]),
            $this->user('student', ['school_grade_id' => null]),
        ];

        $project = Project::factory()->create(['cycle_id' => $this->grade->cycle_id, 'created_by_user_id' => $teacher->id]);
        $gradeProject = Project::factory()->create(['cycle_id' => $this->grade->cycle_id, 'school_grade_id' => $this->grade->id]);
        $draft = Project::factory()->draft()->create(['cycle_id' => $this->grade->cycle_id, 'created_by_user_id' => $teacher->id]);

        $threads = [
            ForumThread::factory()->create(['project_id' => $project->id]),
            ForumThread::factory()->create(['project_id' => $gradeProject->id]),
            ForumThread::factory()->create(['project_id' => $draft->id]),
            ForumThread::factory()->create(['project_id' => $project->id, 'is_hidden' => true]),
            $this->open(['created_by' => $teacher->id]),
            $this->open(['created_by' => $teacher->id, 'school_grade_id' => $this->grade->id]),
            $this->open(['created_by' => $otherTeacher->id, 'cycle_id' => $this->grade->cycle_id]),
            $this->open(['created_by' => $otherTeacher->id, 'is_hidden' => true]),
            ForumThread::factory()->create(['project_id' => null, 'kind' => 'mesa', 'created_by' => $teacher->id, 'school_grade_id' => $this->grade->id]),
            ForumThread::factory()->create(['project_id' => null, 'kind' => 'mesa', 'created_by' => $otherTeacher->id]),
        ];

        foreach ($people as $person) {
            $listed = ForumThread::query()->visibleTo($person)->pluck('id')->all();

            foreach ($threads as $index => $thread) {
                $allowed = Gate::forUser($person)->allows('view', $thread->fresh());
                $this->assertSame($allowed, in_array($thread->id, $listed, true), "persona {$person->roles->first()->name} #{$person->id}, hilo {$index}");
            }
        }
    }

    public function test_a_grade_forum_is_not_seen_by_another_grade_of_the_same_cycle(): void
    {
        $thread = $this->open(['school_grade_id' => $this->grade->id]);

        $this->assertTrue($this->user('student', ['school_grade_id' => $this->grade->id])->can('view', $thread));
        $this->assertFalse($this->user('student', ['school_grade_id' => $this->siblingGrade->id])->can('view', $thread));
        $this->assertFalse($this->user('student', ['school_grade_id' => null])->can('view', $thread));
    }

    public function test_a_student_never_sees_a_deleted_forum_and_staff_cannot_post_in_a_closed_one(): void
    {
        $thread = $this->open(['closes_on' => CarbonImmutable::now()->subDays(3)->toDateString()]);
        $student = $this->user('student', ['school_grade_id' => $this->grade->id]);
        $rector = $this->user('rector');

        $this->assertTrue($student->can('view', $thread));
        $this->assertFalse($student->can('create', [ForumPost::class, $thread]));
        $this->assertFalse($rector->can('create', [ForumPost::class, $thread]));

        $thread->delete();
        $this->assertFalse($student->can('view', $thread));
    }

    public function test_closing_state_follows_the_colombian_date(): void
    {
        // 11 p. m. del 10 de marzo en Colombia ya es 11 de marzo en UTC.
        $this->travelTo(CarbonImmutable::parse('2027-03-11 04:00:00', 'UTC'));

        $day = fn (string $date) => CarbonImmutable::parse($date);

        $this->assertSame('Cierra hoy', ClosingState::describe($day('2027-03-10'), null)['label']);
        $this->assertSame('Cierra mañana', ClosingState::describe($day('2027-03-11'), null)['label']);
        $this->assertSame('Cierra en 3 días', ClosingState::describe($day('2027-03-13'), null)['label']);
        $this->assertSame('Abierto', ClosingState::describe($day('2027-03-14'), null)['label']);
        $this->assertSame('Abierto', ClosingState::describe(null, null)['label']);
        $this->assertSame('Cerrado', ClosingState::describe($day('2027-03-09'), null)['label']);
        $this->assertSame('Cerrado', ClosingState::describe($day('2027-03-20'), CarbonImmutable::now())['label']);
        $this->assertSame('Cancelada', ClosingState::describe($day('2027-03-20'), null, CarbonImmutable::now())['label']);
    }

    public function test_only_students_accumulate_learning_events_and_a_forum_without_project_recalculates_nothing(): void
    {
        Queue::fake();
        $student = $this->user('student', ['school_grade_id' => $this->grade->id]);
        $thread = $this->open();

        app(CreateForumPostAction::class)->execute($thread, $this->user('teacher'), ['content' => 'docente']);
        $this->assertSame(0, LearningEvent::count());

        app(CreateForumPostAction::class)->execute($thread, $student, ['content' => 'estudiante']);
        $this->assertSame(1, LearningEvent::whereNull('project_id')->count());
        Queue::assertNothingPushed();
    }

    public function test_the_teacher_gets_one_unread_notice_per_forum_and_none_for_tables(): void
    {
        $teacher = $this->user('teacher');
        $student = $this->user('student', ['school_grade_id' => $this->grade->id]);
        $thread = $this->open(['created_by' => $teacher->id]);
        $table = ForumThread::factory()->create(['project_id' => null, 'kind' => 'mesa', 'created_by' => $teacher->id]);

        foreach ([1, 2] as $i) {
            app(CreateForumPostAction::class)->execute($thread, $student, ['content' => "mensaje {$i}"]);
        }
        app(CreateForumPostAction::class)->execute($table, $student, ['content' => 'aporte']);

        $this->assertSame(1, $teacher->notifications()->where('type', ForumActivity::class)->count());
    }

    public function test_someone_with_community_content_cannot_be_removed(): void
    {
        $teacher = $this->user('teacher');
        $this->assertFalse(app(UserHasCommunityContentAction::class)->execute($teacher));

        StaffPost::factory()->create(['created_by_user_id' => $teacher->id])->delete();
        $this->assertTrue(app(UserHasCommunityContentAction::class)->execute($teacher));
    }
}
