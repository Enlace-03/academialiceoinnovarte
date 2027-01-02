<?php

namespace Tests\Feature\Community;

use App\Livewire\Community\ForumIndex;
use App\Livewire\Community\StaffPostForm;
use App\Livewire\Community\StaffPostShow;
use App\Models\User;
use App\Modules\Communication\Notifications\StaffPostAnnounced;
use App\Modules\Communication\Notifications\StaffPostFamilyMail;
use App\Modules\Community\Actions\CreateStaffPostAction;
use App\Modules\Community\Actions\UpdateStaffPostAction;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\StaffPostAudience;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Shared\Support\SchoolClock;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class StaffPostAudienceTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, User> */
    private array $people;

    private SchoolGrade $fifth;

    private SchoolGrade $sixth;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
        $cycle = Cycle::factory()->create();
        $this->fifth = SchoolGrade::factory()->create(['cycle_id' => $cycle->id, 'level' => 5, 'name' => '5°']);
        $this->sixth = SchoolGrade::factory()->create(['cycle_id' => $cycle->id, 'level' => 6, 'name' => '6°']);

        foreach (['rector' => 'rector', 'teacher' => 'teacher', 'otherTeacher' => 'teacher', 'secretary' => 'secretary', 'parent5' => 'parent', 'parent6' => 'parent'] as $key => $role) {
            $this->people[$key] = User::factory()->create()->assignRole($role);
        }

        foreach (['student5' => [$this->fifth, 'parent5'], 'student6' => [$this->sixth, 'parent6']] as $key => [$grade, $parent]) {
            $this->people[$key] = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
            $this->people[$parent]->children()->attach($this->people[$key]->id, ['relationship' => 'madre']);
        }
    }

    private function day(int $days): string
    {
        return SchoolClock::today()->addDays($days)->toDateString();
    }

    private function publish(string $audience, array $over = []): StaffPost
    {
        return app(CreateStaffPostAction::class)->execute($this->people['rector'], $over + [
            'type' => 'aviso', 'title' => "Para {$audience}", 'message' => 'Hola', 'closes_on' => $this->day(3), 'audience' => $audience,
            'teacher_ids' => [$this->people['teacher']->id],
            'student_ids' => [$this->people['student5']->id],
            'grade_ids' => [$this->sixth->id],
        ]);
    }

    private function meeting(string $audience): StaffPost
    {
        return $this->publish($audience, [
            'type' => 'reunion_virtual', 'meeting_date' => $this->day(4), 'meeting_time' => '18:00', 'meeting_url' => 'https://meet.example.com/abc',
        ]);
    }

    public function test_each_audience_reaches_exactly_who_it_says(): void
    {
        $expected = [
            'all' => ['teacher', 'otherTeacher', 'parent5', 'parent6'],
            'teachers' => ['teacher', 'otherTeacher'],
            'directors' => [],
            'some_teachers' => ['teacher'],
            'student_families' => ['parent5'],
            'grade_families' => ['parent6'],
        ];

        foreach ($expected as $audience => $allowed) {
            $post = $this->publish($audience);

            foreach (['teacher', 'otherTeacher', 'parent5', 'parent6', 'student5', 'secretary'] as $key) {
                $sees = in_array($key, $allowed, true);
                $user = $this->people[$key];

                $this->assertSame($sees, Gate::forUser($user)->allows('view', $post), "{$audience}: {$key} (policy)");
                $this->assertSame($sees, StaffPost::visibleTo($user)->whereKey($post->id)->exists(), "{$audience}: {$key} (lista)");
                $this->assertSame($sees, StaffPostAudience::recipients($post)->whereKey($user->id)->exists(), "{$audience}: {$key} (aviso)");
            }

            $this->assertTrue(Gate::forUser($this->people['rector'])->allows('view', $post), $audience);
        }
    }

    public function test_a_guardian_reaches_their_publications_and_nothing_else(): void
    {
        $post = $this->publish('student_families');
        $this->actingAs($this->people['parent5']);

        $this->get('/foros')->assertOk()->assertSee('Para student_families')->assertDontSee('Crear foro');
        $this->get('/foros/directivos/'.$post->uuid)->assertOk()->assertDontSee('Para: Acudientes');
        $this->get('/mesas')->assertForbidden();
        $this->get('/')->assertOk()->assertSee('Para student_families');

        $this->actingAs($this->people['parent6']);
        $this->get('/foros')->assertOk()->assertDontSee('Para student_families');
        $this->get('/foros/directivos/'.$post->uuid)->assertForbidden();

        $this->actingAs($this->people['student5']);
        $this->get('/foros/directivos/'.$post->uuid)->assertForbidden();
    }

    public function test_a_guardian_can_reply_and_is_shown_as_such(): void
    {
        $post = $this->publish('student_families');

        Livewire::actingAs($this->people['parent5'])->test(StaffPostShow::class, ['post' => $post])
            ->set('content', 'Allí estaremos')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('Allí estaremos')
            ->assertSee('Acudiente');
    }

    public function test_only_guardians_get_mail_without_the_meeting_link(): void
    {
        Notification::fake();

        $this->meeting('all');

        Notification::assertSentTo($this->people['parent5'], StaffPostFamilyMail::class, function (StaffPostFamilyMail $mail): bool {
            $body = (string) $mail->toMail($this->people['parent5'])->render();

            return ! str_contains($body, 'meet.example.com') && str_contains($body, '/foros/directivos/');
        });
        Notification::assertSentTo($this->people['parent6'], StaffPostFamilyMail::class);
        Notification::assertNotSentTo($this->people['teacher'], StaffPostFamilyMail::class);
        Notification::assertNotSentTo($this->people['student5'], StaffPostFamilyMail::class);
    }

    public function test_a_meeting_with_one_family_stays_off_the_other_calendars(): void
    {
        $post = $this->meeting('student_families');
        $event = $post->schoolEvent;

        $this->assertTrue((bool) $event->for_families);
        $this->assertFalse((bool) $event->for_teachers);

        foreach (['parent5' => true, 'parent6' => false, 'teacher' => false] as $key => $sees) {
            $this->assertSame($sees, SchoolEvent::visibleTo($this->people[$key])->whereKey($event->id)->exists(), $key);
            $this->assertSame($sees, Gate::forUser($this->people[$key])->allows('view', $event), $key);
        }

        $this->assertSame(1, $this->people['parent5']->notifications()->count());
        $this->assertSame(0, $this->people['parent6']->notifications()->count());
        $this->assertSame(0, $this->people['teacher']->notifications()->count());
    }

    public function test_changing_the_audience_drops_old_answers_and_warns_newcomers(): void
    {
        $post = $this->meeting('teachers');
        $post->receipts()->create(['user_id' => $this->people['teacher']->id, 'attendance' => 'yes', 'answered_at' => now()]);
        Notification::fake();

        app(UpdateStaffPostAction::class)->execute($this->people['rector'], $post, [
            'title' => $post->title, 'message' => $post->message, 'meeting_date' => $this->day(4), 'meeting_time' => '18:00',
            'meeting_url' => 'https://meet.example.com/abc', 'closes_on' => $post->closes_on->toDateString(),
            'audience' => 'student_families', 'student_ids' => [$this->people['student5']->id],
        ]);

        $this->assertNull($post->receipts()->where('user_id', $this->people['teacher']->id)->value('attendance'));
        Notification::assertSentTo($this->people['parent5'], StaffPostFamilyMail::class);
        Notification::assertSentTo($this->people['parent5'], StaffPostAnnounced::class);
        Notification::assertNotSentTo($this->people['teacher'], StaffPostAnnounced::class);
    }

    public function test_the_choice_is_checked_on_the_server(): void
    {
        $this->expectException(ValidationException::class);

        $this->publish('some_teachers', ['teacher_ids' => [$this->people['parent5']->id]]);
    }

    public function test_the_rector_picks_a_grade_and_sees_how_many_mails_go_out(): void
    {
        Livewire::actingAs($this->people['rector'])->test(StaffPostForm::class)
            ->set('type', 'aviso')
            ->set('audience', 'grade_families')
            ->set('gradeIds', [(string) $this->fifth->id])
            ->assertSee('Se enviará correo a 1 acudiente.')
            ->set('title', 'Salida')->set('message', 'Detalles')->set('closesOn', $this->day(3))
            ->call('save')
            ->assertHasNoErrors();

        $post = StaffPost::latest('id')->firstOrFail();
        $this->assertSame('Acudientes de 5°', StaffPostAudience::label($post));

        Livewire::actingAs($this->people['rector'])->test(ForumIndex::class)->assertSee('Para: Acudientes de 5°');
    }
}
