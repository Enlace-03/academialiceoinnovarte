<?php

namespace Tests\Feature\Communication;

use App\Models\User;
use App\Modules\Communication\Notifications\DirectMessageMail;
use App\Modules\Community\Actions\MarkChatReadAction;
use App\Modules\Community\Actions\SendDirectMessageAction;
use App\Modules\Community\Actions\StartConversationAction;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DirectMessageNoticesTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
        config(['innovartec.chat_unread_since' => '2000-01-01 00:00:00']);
        $grade = SchoolGrade::factory()->create(['level' => 5]);
        $this->teacher = User::factory()->create()->assignRole('teacher');
        TeacherGradeAssignment::factory()->create(['user_id' => $this->teacher->id, 'school_grade_id' => $grade->id]);
        $this->student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
    }

    public function test_there_is_one_bell_per_conversation_until_it_is_opened(): void
    {
        $conversation = app(StartConversationAction::class)->execute($this->student, $this->teacher, ['content' => 'secreto uno']);
        app(SendDirectMessageAction::class)->execute($conversation, $this->student, ['content' => 'secreto dos']);

        $this->assertSame(1, $this->teacher->unreadNotifications()->count());
        $data = $this->teacher->unreadNotifications()->first()->data;
        $this->assertSame(2, $data['count']);
        $this->assertStringNotContainsString('secreto', json_encode($data));

        app(MarkChatReadAction::class)->execute($this->teacher, $conversation);
        $this->assertSame(0, $this->teacher->unreadNotifications()->count());
    }

    public function test_only_the_first_message_of_a_batch_sends_mail_and_without_the_text(): void
    {
        Notification::fake();

        $conversation = app(StartConversationAction::class)->execute($this->student, $this->teacher, ['content' => 'secreto uno']);
        app(SendDirectMessageAction::class)->execute($conversation, $this->student, ['content' => 'secreto dos']);

        Notification::assertSentToTimes($this->teacher, DirectMessageMail::class, 1);
        Notification::assertSentTo($this->teacher, DirectMessageMail::class, function (DirectMessageMail $mail): bool {
            return ! str_contains(json_encode($mail->toMail($this->teacher)->toArray()), 'secreto');
        });

        app(MarkChatReadAction::class)->execute($this->teacher, $conversation);
        app(SendDirectMessageAction::class)->execute($conversation, $this->student, ['content' => 'secreto tres']);

        Notification::assertSentToTimes($this->teacher, DirectMessageMail::class, 2);
    }

    public function test_a_student_only_gets_the_bell(): void
    {
        Notification::fake();

        app(StartConversationAction::class)->execute($this->teacher, $this->student, ['content' => 'Hola']);

        Notification::assertNotSentTo($this->student, DirectMessageMail::class);
    }
}
