<?php

namespace Tests\Feature\Community;

use App\Livewire\Chat\NewChat;
use App\Models\User;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NewChatTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private User $stranger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
        $cycle = Cycle::factory()->create();
        $fifth = SchoolGrade::factory()->create(['cycle_id' => $cycle->id, 'level' => 5]);
        $fourth = SchoolGrade::factory()->create(['cycle_id' => $cycle->id, 'level' => 4]);
        $this->teacher = User::factory()->create(['name' => 'Profe Marta'])->assignRole('teacher');
        TeacherGradeAssignment::factory()->create(['user_id' => $this->teacher->id, 'school_grade_id' => $fifth->id]);
        $this->student = User::factory()->create(['name' => 'Ana Quinto', 'school_grade_id' => $fifth->id])->assignRole('student');
        $this->stranger = User::factory()->create(['name' => 'Beto Cuarto', 'school_grade_id' => $fourth->id])->assignRole('student');
    }

    public function test_it_only_offers_who_can_be_written_to_and_starts_the_conversation(): void
    {
        Livewire::actingAs($this->teacher)->test(NewChat::class)->call('show')
            ->assertSee('Ana Quinto')->assertDontSee('Beto Cuarto')
            ->set('person', $this->student->uuid)->set('message', 'Hola Ana')->call('start')
            ->assertRedirect();

        $this->assertSame(1, DirectConversation::count());
    }

    public function test_a_forged_request_to_a_stranger_is_rejected(): void
    {
        Livewire::actingAs($this->teacher)->test(NewChat::class)->call('show')
            ->set('person', $this->stranger->uuid)->set('message', 'Hola')->call('start')->assertForbidden();

        Livewire::actingAs($this->student)->test(NewChat::class)->call('show')
            ->set('person', $this->stranger->uuid)->set('message', 'Hola')->call('start')->assertForbidden();

        Livewire::actingAs($this->student)->test(NewChat::class)->call('show')->call('choose', 'students')->assertForbidden();

        $this->assertSame(0, DirectConversation::count());
    }

    public function test_the_student_sees_only_their_teachers(): void
    {
        Livewire::actingAs($this->student)->test(NewChat::class)->call('show')
            ->assertSee('¿A qué docente le quieres escribir?')->assertSee('Profe Marta')->assertDontSee('Beto Cuarto');
    }

    public function test_a_person_preselected_from_a_profile_opens_the_window_or_their_conversation(): void
    {
        Livewire::actingAs($this->teacher)->test(NewChat::class, ['con' => $this->student->uuid])->assertSet('open', true);
        Livewire::actingAs($this->teacher)->test(NewChat::class, ['con' => $this->stranger->uuid])->assertSet('open', false);
    }
}
