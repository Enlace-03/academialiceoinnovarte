<?php

namespace Tests\Feature\Community;

use App\Models\User;
use App\Modules\Community\Actions\AnswerMeetingAction;
use App\Modules\Community\Actions\CancelStaffMeetingAction;
use App\Modules\Community\Actions\CreateStaffPostAction;
use App\Modules\Community\Actions\DeleteStaffPostAction;
use App\Modules\Community\Actions\ExtendStaffPostAction;
use App\Modules\Community\Actions\MarkStaffPostReadAction;
use App\Modules\Community\Actions\ReplyToStaffPostAction;
use App\Modules\Community\Actions\UpdateStaffPostAction;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\StaffPostStats;
use App\Modules\Institution\Models\Institution;
use App\Modules\Shared\Support\SchoolClock;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StaffPostActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $rector;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();

        $this->rector = User::factory()->create()->assignRole('rector');
        $this->teacher = User::factory()->create()->assignRole('teacher');
    }

    private function day(int $days): string
    {
        return SchoolClock::today()->addDays($days)->toDateString();
    }

    private function meetingData(array $over = []): array
    {
        return $over + [
            'type' => 'reunion_presencial', 'title' => 'Consejo académico', 'message' => 'Traer informes',
            'meeting_date' => $this->day(5), 'meeting_time' => '14:00', 'place' => 'Sala de docentes',
        ];
    }

    private function meeting(array $over = []): StaffPost
    {
        return app(CreateStaffPostAction::class)->execute($this->rector, $this->meetingData($over));
    }

    private function notices(User $user, string $type): array
    {
        return $user->notifications()->get()->pluck('data')->where('type', $type)->values()->all();
    }

    public function test_a_meeting_creates_its_event_and_sends_one_notice_that_links_to_the_meeting(): void
    {
        $post = $this->meeting();
        $event = $post->schoolEvent;

        $this->assertSame('reunion', $event->type);
        $this->assertTrue((bool) $event->for_teachers);
        $this->assertFalse((bool) $event->for_students);
        $this->assertSame($this->day(5), $post->closes_on->toDateString());
        $this->assertSame(1, $this->teacher->notifications()->count());
        $this->assertSame(url('/foros/directivos/'.$post->uuid), $this->teacher->notifications()->first()->data['action_url']);
        $this->assertFalse(Gate::forUser($this->rector)->allows('update', $event));
        $this->assertFalse(Gate::forUser($this->rector)->allows('delete', $event));
    }

    public function test_a_notice_reaches_active_teachers_only(): void
    {
        $inactive = User::factory()->create(['is_active' => false])->assignRole('teacher');

        app(CreateStaffPostAction::class)->execute($this->rector, ['type' => 'aviso', 'title' => 'Horario', 'message' => 'Cambia', 'closes_on' => $this->day(2)]);

        $this->assertCount(1, $this->notices($this->teacher, 'staff_post_published'));
        $this->assertCount(0, $this->notices($inactive, 'staff_post_published'));
        $this->assertSame(0, SchoolEvent::count());
    }

    public function test_the_meeting_link_must_be_https_and_participation_cannot_outlast_the_meeting(): void
    {
        foreach ([
            ['type' => 'reunion_virtual', 'meeting_url' => 'http://meet.example.com/a'],
            ['closes_on' => $this->day(9)],
            ['meeting_date' => $this->day(-1)],
        ] as $bad) {
            try {
                $this->meeting($bad);
                $this->fail('Se esperaba un error de validación.');
            } catch (ValidationException) {
            }
        }

        $this->assertSame(0, StaffPost::count());
        $this->assertSame(0, SchoolEvent::count());
    }

    public function test_changing_the_time_moves_the_event_and_clears_the_answers(): void
    {
        $post = $this->meeting();
        app(AnswerMeetingAction::class)->execute($post, $this->teacher, 'yes');

        app(UpdateStaffPostAction::class)->execute($this->rector, $post, $this->meetingData(['title' => 'Consejo', 'closes_on' => $this->day(5)]));
        $this->assertSame('yes', $post->receipts()->first()->attendance);
        $this->assertSame('Consejo', $post->schoolEvent()->first()->title);

        app(UpdateStaffPostAction::class)->execute($this->rector, $post, $this->meetingData(['meeting_time' => '16:00', 'closes_on' => $this->day(5)]));
        $this->assertNull($post->receipts()->first()->attendance);
        $this->assertStringStartsWith('16:00', (string) $post->schoolEvent()->first()->start_time);
    }

    public function test_cancelling_or_deleting_a_pending_meeting_removes_its_event(): void
    {
        $post = $this->meeting();
        app(CancelStaffMeetingAction::class)->execute($this->rector, $post);

        $this->assertTrue($post->fresh()->isClosed());
        $this->assertTrue($post->schoolEvent()->first()->trashed());
        $this->assertCount(1, $this->notices($this->teacher, 'school_event_cancelled'));
        $this->assertFalse(Gate::forUser($this->rector)->allows('update', $post->fresh()));

        $other = $this->meeting();
        app(DeleteStaffPostAction::class)->execute($this->rector, $other);
        $this->assertSoftDeleted($other);
        $this->assertTrue($other->schoolEvent()->first()->trashed());
    }

    public function test_extending_a_meeting_stops_at_the_meeting_date(): void
    {
        $post = $this->meeting();
        $post->update(['closed_at' => now()]);

        app(ExtendStaffPostAction::class)->execute($post, $this->day(4));
        $this->assertNull($post->fresh()->closed_at);

        $this->expectException(ValidationException::class);
        app(ExtendStaffPostAction::class)->execute($post, $this->day(6));
    }

    public function test_replies_have_one_level_and_notify_the_author_of_the_first_one(): void
    {
        $post = $this->meeting();
        $reply = app(ReplyToStaffPostAction::class);

        $first = $reply->execute($post, $this->teacher, ['content' => 'Allá estaré']);
        $reply->execute($post, $this->rector, ['content' => 'Gracias', 'parent_reply_id' => $first->id]);

        $this->assertCount(1, $this->notices($this->teacher, 'staff_reply_received'));

        $this->expectException(ValidationException::class);
        $reply->execute($post, $this->teacher, ['content' => 'x', 'parent_reply_id' => $post->replies()->whereNotNull('parent_reply_id')->value('id')]);
    }

    public function test_counters_cover_active_teachers_and_the_author_does_not_count_as_reader(): void
    {
        $second = User::factory()->create()->assignRole('teacher');
        $post = app(CreateStaffPostAction::class)->execute($this->rector, ['type' => 'aviso', 'title' => 'A', 'message' => 'B', 'closes_on' => $this->day(1)]);

        app(MarkStaffPostReadAction::class)->execute($post, $this->rector);
        app(MarkStaffPostReadAction::class)->execute($post, $this->teacher);

        $stats = StaffPostStats::for(collect([$post->fresh()]))[$post->id];
        $this->assertSame([$this->teacher->name], $stats['Leído']->all());
        $this->assertSame([$second->name], $stats['Sin leer']->all());
    }
}
