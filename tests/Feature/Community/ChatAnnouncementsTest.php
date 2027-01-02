<?php

namespace Tests\Feature\Community;

use App\Livewire\Chat\ChatPage;
use App\Livewire\Community\StaffPostForm;
use App\Models\User;
use App\Modules\Community\Actions\StartConversationAction;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChatAnnouncementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_notice_sent_from_the_chat_shows_to_its_receiver_and_nobody_else(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
        SchoolGrade::factory()->create(['level' => 5]);
        $rector = User::factory()->create()->assignRole('rector');
        [$teacher, $colleague] = User::factory()->count(2)->create()->each->assignRole('teacher')->all();
        $chat = app(StartConversationAction::class)->execute($rector, $teacher, ['content' => 'Hola']);
        $other = app(StartConversationAction::class)->execute($rector, $colleague, ['content' => 'Hola']);

        Livewire::actingAs($rector)->test(ChatPage::class, ['type' => 'persona', 'key' => $chat->uuid])
            ->call('openPost', 'aviso')->assertSet('compose', 'aviso');

        Livewire::actingAs($rector)->test(StaffPostForm::class, ['windowed' => true, 'preType' => 'aviso', 'preAudience' => 'some_teachers', 'targets' => [$teacher->id]])
            ->assertSet('teacherIds', [(string) $teacher->id])
            ->set('title', 'Cambio de horario')->set('message', 'Mañana a las 7')->set('closesOn', now()->addWeek()->toDateString())
            ->call('save')->assertHasNoErrors();

        $this->assertSame(1, StaffPost::count());

        $notices = app(\App\Modules\Community\Actions\ListInboxAction::class)->execute($rector, 'anuncios');
        $this->assertSame(['Cambio de horario'], $notices->pluck('name')->all());

        Livewire::actingAs($teacher)->test(ChatPage::class, ['type' => 'persona', 'key' => $chat->uuid])
            ->assertSee('Cambio de horario')->assertDontSee('Enviar anuncio')
            ->call('openPost', 'aviso')->assertForbidden();

        Livewire::actingAs($colleague)->test(ChatPage::class, ['type' => 'persona', 'key' => $other->uuid])
            ->assertDontSee('Cambio de horario');
    }
}
