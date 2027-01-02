<?php

namespace Tests\Feature\Community;

use App\Livewire\Community\ForumIndex;
use App\Livewire\Community\StaffPostForm;
use App\Livewire\Community\StaffPostShow;
use App\Models\User;
use App\Modules\Community\Actions\CreateStaffPostAction;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Models\StaffPostReply;
use App\Modules\Institution\Models\Institution;
use App\Modules\Shared\Support\SchoolClock;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StaffPostScreensTest extends TestCase
{
    use RefreshDatabase;

    private User $rector;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
        Storage::fake('local');

        $this->rector = User::factory()->create()->assignRole('rector');
        $this->teacher = User::factory()->create()->assignRole('teacher');
    }

    private function meeting(): StaffPost
    {
        return app(CreateStaffPostAction::class)->execute($this->rector, [
            'type' => 'reunion_virtual', 'title' => 'Consejo virtual', 'message' => 'Informes',
            'meeting_date' => SchoolClock::today()->addDays(4)->toDateString(), 'meeting_time' => '15:00',
            'meeting_url' => 'https://meet.example.com/sala',
        ]);
    }

    public function test_the_director_publishes_from_the_forum_list_and_a_teacher_cannot(): void
    {
        Livewire::actingAs($this->rector)->test(StaffPostForm::class)
            ->set('type', 'aviso')->set('title', 'Cambio de horario')->set('message', 'Desde el lunes')
            ->set('closesOn', SchoolClock::today()->addDays(2)->toDateString())
            ->call('save')->assertHasNoErrors();

        Livewire::actingAs($this->rector)->test(ForumIndex::class)->assertSee('Cambio de horario')->assertSee('Leer aviso');
        Livewire::actingAs($this->teacher)->test(ForumIndex::class)->call('showOnly', 'directivos')->assertSee('Cambio de horario')->assertDontSee('Publica para los docentes');
        Livewire::actingAs($this->teacher)->test(StaffPostForm::class)->assertForbidden();
    }

    public function test_students_and_parents_never_reach_a_staff_post(): void
    {
        $post = $this->meeting();

        foreach (['student', 'parent', 'secretary'] as $role) {
            $person = User::factory()->create()->assignRole($role);
            $this->actingAs($person)->get('/foros/directivos/'.$post->uuid)->assertForbidden();
        }
    }

    public function test_the_teacher_answers_and_only_the_director_sees_names_and_controls(): void
    {
        $post = $this->meeting();

        Livewire::actingAs($this->teacher)->test(StaffPostShow::class, ['post' => $post])
            ->assertSee('meet.example.com')
            ->assertDontSee('Sin responder')
            ->call('answer', 'yes')
            ->assertSee('Confirmaste tu asistencia');
        Livewire::actingAs($this->teacher)->test(StaffPostShow::class, ['post' => $post])->call('toggleNames', 'Asistirán')->assertForbidden();
        Livewire::actingAs($this->teacher)->test(StaffPostShow::class, ['post' => $post])->call('ask', 'cancel')->assertForbidden();

        Livewire::actingAs($this->rector)->test(StaffPostShow::class, ['post' => $post])
            ->assertSee('Sin responder')
            ->call('toggleNames', 'Asistirán')->assertSee($this->teacher->name)
            ->call('ask', 'cancel')->call('cancelMeeting')->assertSee('Esta reunión se canceló.');
    }

    public function test_the_teacher_confirms_from_the_card_and_only_then_can_join(): void
    {
        $post = $this->meeting();

        Livewire::actingAs($this->teacher)->test(ForumIndex::class)->call('showOnly', 'directivos')
            ->assertSee('Confirmar')->assertDontSee('Unirse')
            ->call('answer', $post->uuid, 'yes')
            ->assertSee('Unirse')->assertDontSee('No puedo');

        Livewire::actingAs($this->rector)->test(ForumIndex::class)->call('answer', $post->uuid, 'yes')->assertForbidden();
    }

    public function test_replies_are_posted_hidden_and_attachments_stay_private(): void
    {
        $post = $this->meeting();

        Livewire::actingAs($this->teacher)->test(StaffPostShow::class, ['post' => $post])
            ->set('content', 'Confirmo los informes')
            ->set('uploads', [UploadedFile::fake()->image('acta.jpg', 100, 100)])
            ->call('send')->assertHasNoErrors()->assertSee('Confirmo los informes');

        $reply = StaffPostReply::firstOrFail();
        $url = route('community.attachments.show', $reply->attachments()->firstOrFail());
        $this->actingAs($this->teacher)->get($url)->assertOk();
        $this->actingAs(User::factory()->create()->assignRole('student'))->get($url)->assertForbidden();

        Livewire::actingAs($this->rector)->test(StaffPostShow::class, ['post' => $post])
            ->call('askHide', $reply->id)->call('hideReply')->assertDontSee('Confirmo los informes');
        $this->actingAs($this->teacher)->get($url)->assertNotFound();
    }

    public function test_the_dashboards_and_the_calendar_link_to_the_meeting(): void
    {
        $post = $this->meeting();

        $this->actingAs($this->rector)->get('/')->assertOk()->assertSee('Consejo virtual');
        $this->actingAs($this->teacher)->get(route('portal.calendar', ['evento' => $post->schoolEvent->uuid]))
            ->assertOk()->assertSee('Ver la reunión');
    }
}
