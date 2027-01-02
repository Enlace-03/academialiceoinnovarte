<?php

namespace Tests\Feature\Communication;

use App\Models\User;
use App\Modules\Communication\Notifications\ForumActivity;
use App\Modules\Communication\Notifications\ForumReplyReceived;
use App\Modules\Community\Actions\CreateForumPostAction;
use App\Modules\Community\Models\ForumPost;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\Project;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ForumNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
    }

    public function test_replying_to_someone_elses_post_notifies_its_author_by_mail_and_in_platform(): void
    {
        $thread = ForumThread::factory()->create();
        $grade = SchoolGrade::factory()->create(['cycle_id' => $thread->project->cycle_id]);
        $rootAuthor = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
        $replier = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
        $rootPost = ForumPost::factory()->create(['forum_thread_id' => $thread->id, 'user_id' => $rootAuthor->id]);

        Notification::fake();

        app(CreateForumPostAction::class)->execute($thread, $replier, [
            'content' => 'respuesta',
            'parent_post_id' => $rootPost->id,
        ]);

        Notification::assertSentTo($rootAuthor, ForumReplyReceived::class);
    }

    public function test_replying_to_your_own_post_never_notifies_yourself(): void
    {
        $author = User::factory()->create()->assignRole('student');
        $thread = ForumThread::factory()->create();
        $rootPost = ForumPost::factory()->create(['forum_thread_id' => $thread->id, 'user_id' => $author->id]);

        Notification::fake();

        app(CreateForumPostAction::class)->execute($thread, $author, [
            'content' => 'me respondo a mí mismo',
            'parent_post_id' => $rootPost->id,
        ]);

        Notification::assertNotSentTo($author, ForumReplyReceived::class);
    }

    public function test_a_new_root_post_never_triggers_a_direct_reply_notification(): void
    {
        $thread = ForumThread::factory()->create();
        $poster = User::factory()->create()->assignRole('student');

        Notification::fake();

        app(CreateForumPostAction::class)->execute($thread, $poster, ['content' => 'primer post del hilo']);

        Notification::assertNothingSent();
    }

    public function test_the_teacher_with_project_authority_is_notified_in_platform_only_never_by_mail(): void
    {
        $teacher = User::factory()->create()->assignRole('teacher');
        $project = Project::factory()->create(['created_by_user_id' => $teacher->id]);
        $thread = ForumThread::factory()->create(['project_id' => $project->id]);
        $student = User::factory()->create()->assignRole('student');

        Notification::fake();

        app(CreateForumPostAction::class)->execute($thread, $student, ['content' => 'una pregunta']);

        Notification::assertSentTo($teacher, ForumActivity::class, function (ForumActivity $notification) use ($teacher) {
            return $notification->via($teacher) === ['database'];
        });
    }

    public function test_the_teacher_is_not_notified_of_their_own_post(): void
    {
        $teacher = User::factory()->create()->assignRole('teacher');
        $project = Project::factory()->create(['created_by_user_id' => $teacher->id]);
        $thread = ForumThread::factory()->create(['project_id' => $project->id, 'created_by' => $teacher->id]);

        Notification::fake();

        app(CreateForumPostAction::class)->execute($thread, $teacher, ['content' => 'aviso del docente']);

        Notification::assertNotSentTo($teacher, ForumActivity::class);
    }
}
