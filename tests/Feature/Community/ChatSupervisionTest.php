<?php

namespace Tests\Feature\Community;

use App\Livewire\Chat\ChatSupervision;
use App\Models\User;
use App\Modules\Community\Actions\StartConversationAction;
use App\Modules\Community\Models\ChatRead;
use App\Modules\Community\Models\ChatSupervisionView;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChatSupervisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_directors_read_chats_with_students_without_writing_or_marking_them_read(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
        $grade = SchoolGrade::factory()->create(['level' => 5]);
        $rector = User::factory()->create()->assignRole('rector');
        $teacher = User::factory()->create(['name' => 'Profe Marta'])->assignRole('teacher');
        TeacherGradeAssignment::factory()->create(['user_id' => $teacher->id, 'school_grade_id' => $grade->id]);
        $student = User::factory()->create(['name' => 'Ana Quinto', 'school_grade_id' => $grade->id])->assignRole('student');
        $parent = User::factory()->create(['name' => 'Mamá de Ana'])->assignRole('parent');
        $parent->children()->attach($student->id, ['relationship' => 'madre']);

        $withStudent = app(StartConversationAction::class)->execute($student, $teacher, ['content' => 'Duda de Ana']);
        $withFamily = app(StartConversationAction::class)->execute($parent, $teacher, ['content' => 'Tema de familia']);

        Livewire::actingAs($rector)->test(ChatSupervision::class)
            ->assertSee('Ana Quinto y Profe Marta')->assertDontSee('Mamá de Ana');

        $readsBefore = ChatRead::count();

        Livewire::actingAs($rector)->test(ChatSupervision::class, ['type' => 'persona', 'key' => $withStudent->uuid])
            ->assertSee('Duda de Ana')->assertSee('Solo lectura.')->assertDontSee('wire:submit="send"', false);

        $this->assertSame($readsBefore, ChatRead::count());
        $this->assertSame(1, ChatSupervisionView::where('user_id', $rector->id)->count());

        Livewire::actingAs($rector)->test(ChatSupervision::class, ['type' => 'persona', 'key' => $withFamily->uuid])->assertForbidden();
        Livewire::actingAs($teacher)->test(ChatSupervision::class)->assertForbidden();
        $this->actingAs($rector)->get(route('portal.chat.show', ['persona', $withStudent->uuid]))->assertForbidden();
        $this->actingAs($rector)->get(route('portal.chat.supervision'))->assertOk();
    }
}
