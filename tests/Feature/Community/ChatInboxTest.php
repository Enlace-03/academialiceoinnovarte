<?php

namespace Tests\Feature\Community;

use App\Models\User;
use App\Modules\Community\Actions\ListInboxAction;
use App\Modules\Community\Actions\MarkChatReadAction;
use App\Modules\Community\Actions\SendChatMessageAction;
use App\Modules\Community\Actions\StartConversationAction;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Models\DirectMessage;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ChatInboxTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private SchoolGrade $fifth;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
        config(['innovartec.chat_unread_since' => '2000-01-01 00:00:00']);
        $this->fifth = SchoolGrade::factory()->create(['cycle_id' => Cycle::factory()->create()->id, 'level' => 5]);
        $this->teacher = User::factory()->create()->assignRole('teacher');
        TeacherGradeAssignment::factory()->create(['user_id' => $this->teacher->id, 'school_grade_id' => $this->fifth->id]);
        $this->student = $this->newStudent('Ana');
    }

    private function newStudent(string $name): User
    {
        return User::factory()->create(['name' => $name, 'school_grade_id' => $this->fifth->id])->assignRole('student');
    }

    private function start(User $from, User $to, string $text = 'Hola'): DirectConversation
    {
        return app(StartConversationAction::class)->execute($from, $to, ['content' => $text]);
    }

    private function row(User $user, string $name): ?array
    {
        return app(ListInboxAction::class)->execute($user)->firstWhere('name', $name);
    }

    public function test_writing_twice_uses_one_conversation(): void
    {
        $first = $this->start($this->student, $this->teacher, 'Uno');
        $second = $this->start($this->teacher, $this->student, 'Dos');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(2, DirectMessage::count());
        $this->assertSame(1, DirectConversation::count());
    }

    public function test_two_students_cannot_start_a_chat_and_nothing_is_created(): void
    {
        $other = $this->newStudent('Beto');

        try {
            $this->start($this->student, $other);
            $this->fail('Debía negarse.');
        } catch (AuthorizationException) {
        }

        $this->assertSame(0, DirectConversation::count());
    }

    public function test_an_empty_message_does_not_create_a_conversation(): void
    {
        $this->expectException(ValidationException::class);

        try {
            $this->start($this->student, $this->teacher, '   ');
        } finally {
            $this->assertSame(0, DirectConversation::count());
        }
    }

    public function test_a_message_can_be_only_a_file(): void
    {
        Storage::fake('local');

        $conversation = app(StartConversationAction::class)->execute($this->student, $this->teacher, ['photos' => [UploadedFile::fake()->image('tarea.jpg')]]);

        $this->assertNull($conversation->messages()->first()->content);
        $this->assertSame(1, $conversation->messages()->first()->attachments()->count());
        $this->assertSame('Tú: Foto', $this->row($this->student, $this->teacher->name)['preview']);
    }

    public function test_unread_counts_only_what_others_wrote_since_last_read(): void
    {
        $conversation = $this->start($this->student, $this->teacher);
        app(SendChatMessageAction::class)->execute($this->fifth, $this->student, 'Al grupo');

        $this->assertSame(1, $this->row($this->teacher, 'Ana')['unread']);
        $this->assertSame(0, $this->row($this->student, $this->teacher->name)['unread']);
        $this->assertSame(1, $this->row($this->teacher, $this->fifth->name)['unread']);
        $this->assertSame(0, $this->row($this->student, $this->fifth->name)['unread']);

        app(MarkChatReadAction::class)->execute($this->teacher, $conversation);
        app(MarkChatReadAction::class)->execute($this->teacher, $this->fifth);

        $this->assertSame(0, app(ListInboxAction::class)->unreadTotal($this->teacher));
    }

    public function test_what_was_written_before_the_cut_date_counts_as_read(): void
    {
        $this->start($this->student, $this->teacher);
        config(['innovartec.chat_unread_since' => '2999-01-01 00:00:00']);

        $this->assertSame(0, $this->row($this->teacher, 'Ana')['unread']);
    }

    public function test_the_list_filters_and_does_not_query_once_per_conversation(): void
    {
        $count = function (): int {
            // Una pasada previa: la caché de permisos no cuenta.
            app(ListInboxAction::class)->execute($this->teacher->fresh());
            DB::flushQueryLog();
            DB::enableQueryLog();
            app(ListInboxAction::class)->execute($this->teacher->fresh());
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        foreach (range(1, 3) as $i) {
            $this->start($this->newStudent("Alumno {$i}"), $this->teacher);
        }

        $few = $count();

        foreach (range(4, 15) as $i) {
            $this->start($this->newStudent("Alumno {$i}"), $this->teacher);
        }

        $this->assertSame($few, $count());
        $this->assertCount(15, app(ListInboxAction::class)->execute($this->teacher, 'estudiantes'));
        $this->assertCount(0, app(ListInboxAction::class)->execute($this->teacher, 'acudientes'));
        $this->assertGreaterThanOrEqual(1, app(ListInboxAction::class)->execute($this->teacher, 'grupos')->count());
        $this->assertCount(1, app(ListInboxAction::class)->execute($this->teacher, '', 'alumno 12'));
    }
}
