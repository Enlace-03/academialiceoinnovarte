<?php

namespace Tests\Feature\Community;

use App\Livewire\Chat\ChatPage;
use App\Models\User;
use App\Modules\Community\Actions\StartConversationAction;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Support\MessageText;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Group;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ChatPageTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private User $classmate;

    private SchoolGrade $fifth;

    private Group $group;

    private DirectConversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
        $cycle = Cycle::factory()->create();
        $this->fifth = SchoolGrade::factory()->create(['cycle_id' => $cycle->id, 'level' => 5]);
        $this->group = Group::factory()->create(['cycle_id' => $cycle->id]);
        $this->teacher = User::factory()->create(['name' => 'Profe Marta'])->assignRole('teacher');
        TeacherGradeAssignment::factory()->create(['user_id' => $this->teacher->id, 'school_grade_id' => $this->fifth->id]);
        $place = ['school_grade_id' => $this->fifth->id, 'group_id' => $this->group->id];
        $this->student = User::factory()->create($place)->assignRole('student');
        $this->classmate = User::factory()->create($place)->assignRole('student');
        $this->conversation = app(StartConversationAction::class)->execute($this->student, $this->teacher, ['content' => 'Tengo una duda']);
    }

    private function page(User $user, string $type, string $key)
    {
        return Livewire::actingAs($user)->test(ChatPage::class, ['type' => $type, 'key' => $key]);
    }

    public function test_the_two_people_read_and_answer_and_nobody_else_enters(): void
    {
        $this->page($this->teacher, 'persona', $this->conversation->uuid)
            ->assertSee('Tengo una duda')->assertSee('Rectoría y coordinación pueden leer')
            ->set('content', 'Cuéntame')->call('send')->assertHasNoErrors()->assertSee('Cuéntame');

        $this->page($this->classmate, 'persona', $this->conversation->uuid)->assertForbidden();
        $this->actingAs($this->classmate)->get(route('portal.chat.show', ['persona', $this->conversation->uuid]))->assertForbidden();
    }

    public function test_the_chat_list_and_routes_open_for_each_chat(): void
    {
        $this->actingAs($this->student)->get(route('portal.chat'))->assertOk()->assertSee('Profe Marta');
        $this->actingAs($this->student)->get(route('portal.chat.show', ['ciclo', $this->group->uuid]))->assertOk();
        $this->actingAs($this->student)->get(route('portal.chat.show', ['grado', '5']))->assertOk();
        $this->actingAs($this->student)->get(route('student.chat'))->assertRedirect(route('portal.chat.show', ['ciclo', $this->group->uuid]));

        $secretary = User::factory()->create()->assignRole('secretary');
        $this->actingAs($secretary)->get(route('portal.chat'))->assertForbidden();
    }

    public function test_group_chats_are_written_by_members_and_read_by_moderators(): void
    {
        $this->page($this->student, 'grado', '5')->set('content', 'Hola curso')->call('send')->assertSee('Hola curso');

        $rector = User::factory()->create()->assignRole('rector');
        $this->page($rector, 'grado', '5')->assertSee('Hola curso')->assertSee('Solo lectura.')
            ->set('content', 'x')->call('send')->assertForbidden();

        $fourth = SchoolGrade::factory()->create(['cycle_id' => $this->fifth->cycle_id, 'level' => 4]);
        $other = User::factory()->create(['school_grade_id' => $fourth->id])->assignRole('student');
        $this->page($other, 'grado', '5')->assertForbidden();
    }

    public function test_a_moderator_hides_a_message_and_a_student_stops_seeing_it(): void
    {
        $this->page($this->student, 'grado', '5')->set('content', 'Algo feo')->call('send');
        $id = $this->fifth->chatMessages()->value('id');

        $this->page($this->classmate, 'grado', '5')->call('hide', $id)->assertForbidden();

        $rector = User::factory()->create()->assignRole('rector');
        $this->page($rector, 'grado', '5')->call('hide', $id)->assertSee('Oculto');
        $this->page($this->classmate, 'grado', '5')->assertDontSee('Algo feo');
    }

    public function test_an_attachment_is_only_for_who_can_read_the_conversation(): void
    {
        Storage::fake('local');

        $this->page($this->student, 'persona', $this->conversation->uuid)
            ->set('uploads', [UploadedFile::fake()->image('tarea.jpg')])->call('send')->assertHasNoErrors();

        $message = $this->conversation->messages()->latest('id')->first();
        $url = route('community.attachments.show', $message->attachments()->first());

        $this->actingAs($this->teacher)->get($url)->assertOk();
        $this->actingAs($this->classmate)->get($url)->assertForbidden();

        $message->update(['is_hidden' => true]);
        $this->actingAs($this->student)->get($url)->assertNotFound();
    }

    public function test_message_text_is_never_html_and_only_web_addresses_are_links(): void
    {
        $html = (string) MessageText::html('<script>alert(1)</script> javascript:alert(2) mira https://ejemplo.com/a?b=1&c=2.');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('href="javascript', $html);
        $this->assertStringContainsString('href="https://ejemplo.com/a?b=1&amp;c=2"', $html);
        $this->assertSame(1, substr_count($html, '<a '));
    }

    public function test_a_student_without_group_or_grade_has_no_group_chats(): void
    {
        $loose = User::factory()->create()->assignRole('student');

        $this->actingAs($loose)->get(route('student.chat'))->assertRedirect(route('portal.chat'));
        $this->actingAs($loose)->get(route('portal.chat'))->assertOk()->assertSee('Todavía no tienes conversaciones');
        $this->page($loose, 'ciclo', $this->group->uuid)->assertForbidden();
    }

    public function test_the_old_group_chat_address_is_only_for_students(): void
    {
        foreach (['teacher', 'parent'] as $role) {
            $this->actingAs(User::factory()->create()->assignRole($role))->get(route('student.chat'))->assertForbidden();
        }
    }

    public function test_sending_more_than_the_per_minute_limit_is_rejected(): void
    {
        $page = $this->page($this->student, 'ciclo', $this->group->uuid);

        foreach (range(1, 15) as $i) {
            $page->set('content', "Mensaje {$i}")->call('send')->assertHasNoErrors();
        }

        $page->set('content', 'Mensaje 16')->call('send')->assertHasErrors('content');
        $this->assertSame(15, $this->group->chatMessages()->count());
    }
}
