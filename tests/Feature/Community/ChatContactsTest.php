<?php

namespace Tests\Feature\Community;

use App\Models\User;
use App\Modules\Community\Actions\SendChatMessageAction;
use App\Modules\Community\Models\ChatMessage;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Support\ContactDirectory;
use App\Modules\Community\Support\GroupChats;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Group;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\Project;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ChatContactsTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, User> */
    private array $people;

    private SchoolGrade $fourth;

    private SchoolGrade $fifth;

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
        $cycle = Cycle::factory()->create();
        $this->fourth = SchoolGrade::factory()->create(['cycle_id' => $cycle->id, 'level' => 4]);
        $this->fifth = SchoolGrade::factory()->create(['cycle_id' => $cycle->id, 'level' => 5]);
        $this->group = Group::factory()->create(['cycle_id' => $cycle->id]);

        $roles = [
            'rector' => 'rector', 'coordinator' => 'coordinator', 'secretary' => 'secretary',
            'teacher4' => 'teacher', 'teacher5' => 'teacher', 'unassigned' => 'teacher',
            'parent4' => 'parent', 'parent5' => 'parent',
        ];

        foreach ($roles as $key => $role) {
            $this->people[$key] = User::factory()->create()->assignRole($role);
        }

        foreach (['student4' => [$this->fourth, 'parent4'], 'student5' => [$this->fifth, 'parent5']] as $key => [$grade, $parent]) {
            $this->people[$key] = User::factory()->create(['school_grade_id' => $grade->id, 'group_id' => $this->group->id])->assignRole('student');
            $this->people[$parent]->children()->attach($this->people[$key]->id, ['relationship' => 'madre']);
        }

        foreach (['teacher4' => $this->fourth, 'teacher5' => $this->fifth] as $key => $grade) {
            TeacherGradeAssignment::factory()->create(['user_id' => $this->people[$key]->id, 'school_grade_id' => $grade->id]);
        }
    }

    private function assertTalks(array $pairs): void
    {
        $directory = app(ContactDirectory::class);
        $allowed = array_map(fn (array $pair) => collect($pair)->sort()->implode('+'), $pairs);
        $keys = array_keys($this->people);

        foreach ($keys as $one) {
            foreach ($keys as $other) {
                if ($one === $other) {
                    continue;
                }

                $expected = in_array(collect([$one, $other])->sort()->implode('+'), $allowed, true);

                $this->assertSame($expected, $directory->canTalk($this->people[$one], $this->people[$other]), "{$one} -> {$other}");
            }
        }
    }

    public function test_who_can_write_to_whom(): void
    {
        $this->assertTalks([
            ['rector', 'teacher4'], ['rector', 'teacher5'], ['rector', 'unassigned'], ['rector', 'parent4'], ['rector', 'parent5'],
            ['coordinator', 'teacher4'], ['coordinator', 'teacher5'], ['coordinator', 'unassigned'], ['coordinator', 'parent4'], ['coordinator', 'parent5'],
            ['teacher4', 'student4'], ['teacher4', 'parent4'],
            ['teacher5', 'student5'], ['teacher5', 'parent5'],
        ]);
    }

    public function test_the_author_of_a_published_project_also_reaches_those_students(): void
    {
        Project::factory()->create(['created_by_user_id' => $this->people['unassigned']->id, 'cycle_id' => $this->fifth->cycle_id, 'school_grade_id' => $this->fifth->id]);
        Project::factory()->draft()->create(['created_by_user_id' => $this->people['unassigned']->id, 'cycle_id' => $this->fourth->cycle_id, 'school_grade_id' => $this->fourth->id]);

        $directory = app(ContactDirectory::class);

        $this->assertTrue($directory->canTalk($this->people['unassigned'], $this->people['student5']));
        $this->assertTrue($directory->canTalk($this->people['student5'], $this->people['unassigned']));
        $this->assertTrue($directory->canTalk($this->people['parent5'], $this->people['unassigned']));
        $this->assertFalse($directory->canTalk($this->people['unassigned'], $this->people['student4']));
    }

    public function test_an_inactive_person_neither_writes_nor_receives(): void
    {
        $this->people['teacher5']->update(['is_active' => false]);

        $this->assertFalse(app(ContactDirectory::class)->canTalk($this->people['student5'], $this->people['teacher5']));
        $this->assertFalse(app(ContactDirectory::class)->canTalk($this->people['teacher5'], $this->people['rector']));
    }

    public function test_after_a_grade_change_the_chat_is_read_only(): void
    {
        [$student, $teacher] = [$this->people['student5'], $this->people['teacher5']];
        $conversation = DirectConversation::create(['user_one_id' => min($student->id, $teacher->id), 'user_two_id' => max($student->id, $teacher->id)]);

        $this->assertTrue(Gate::forUser($student)->allows('send', $conversation));

        $student->update(['school_grade_id' => $this->fourth->id]);

        $this->assertTrue(Gate::forUser($student->fresh())->allows('view', $conversation));
        $this->assertFalse(Gate::forUser($student->fresh())->allows('send', $conversation));
        $this->assertFalse(Gate::forUser($this->people['student4'])->allows('view', $conversation));
    }

    public function test_supervision_reads_only_where_a_student_takes_part_and_never_writes(): void
    {
        $pair = fn (string $a, string $b) => DirectConversation::create([
            'user_one_id' => min($this->people[$a]->id, $this->people[$b]->id),
            'user_two_id' => max($this->people[$a]->id, $this->people[$b]->id),
        ]);
        $withStudent = $pair('teacher5', 'student5');
        $withFamily = $pair('teacher5', 'parent5');
        $rector = Gate::forUser($this->people['rector']);

        $this->assertTrue($rector->allows('supervise', $withStudent));
        $this->assertFalse($rector->allows('supervise', $withFamily));
        $this->assertFalse($rector->allows('view', $withStudent));
        $this->assertFalse($rector->allows('send', $withStudent));
        $this->assertFalse(Gate::forUser($this->people['teacher4'])->allows('supervise', $withStudent));
    }

    public function test_group_chats_by_cycle_and_by_grade(): void
    {
        $can = fn (string $who, string $ability, $room) => Gate::forUser($this->people[$who])->allows($ability, [ChatMessage::class, $room]);

        foreach (['student5' => [true, true], 'student4' => [true, false], 'teacher5' => [true, true], 'teacher4' => [true, false], 'unassigned' => [false, false], 'parent5' => [false, false], 'rector' => [false, false]] as $who => [$cycle, $grade]) {
            $this->assertSame($cycle, $can($who, 'participate', $this->group), "{$who} ciclo");
            $this->assertSame($grade, $can($who, 'participate', $this->fifth), "{$who} grado 5");
        }

        $this->assertTrue($can('rector', 'readRoom', $this->fifth));

        $rooms = GroupChats::rooms($this->people['teacher5']);
        $this->assertSame([$this->fifth->id], $rooms['grade']->pluck('id')->all());
        $this->assertSame([$this->group->id], $rooms['cycle']->pluck('id')->all());

        config(['innovartec.chat_groups' => ['cycle']]);
        $this->assertFalse($can('student5', 'readRoom', $this->fifth));
        $this->assertFalse($can('student5', 'participate', $this->fifth));
        $this->assertTrue(GroupChats::rooms($this->people['student5'])['grade']->isEmpty());
    }

    public function test_a_grade_message_stays_out_of_the_cycle_chat_and_of_other_grades(): void
    {
        $message = app(SendChatMessageAction::class)->execute($this->fifth, $this->people['student5'], 'Hola quinto');

        $this->assertNull($message->group_id);
        $this->assertSame(0, $this->group->chatMessages()->count());
        $this->assertTrue(Gate::forUser($this->people['student5'])->allows('view', $message));
        $this->assertFalse(Gate::forUser($this->people['student4'])->allows('view', $message));

        $without = User::factory()->create()->assignRole('student');
        $this->assertFalse(Gate::forUser($without)->allows('view', $message));
    }
}
