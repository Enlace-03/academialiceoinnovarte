<?php

namespace Tests\Feature\Communication;

use App\Livewire\Shared\NotificationBell;
use App\Models\User;
use App\Modules\Community\Actions\CreateSchoolEventAction;
use App\Modules\Community\Actions\DeleteSchoolEventAction;
use App\Modules\Community\Actions\UpdateSchoolEventAction;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Communication\Actions\SendSchoolEventRemindersAction;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class SchoolEventNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private SchoolGrade $grade;

    private User $rector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-10 15:00:00');
        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
        $this->grade = SchoolGrade::factory()->create(['level' => 6]);
        $this->rector = $this->user('rector');
        Mail::fake();
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role);
    }

    private function data(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Feria de ciencias', 'type' => 'actividad', 'start_date' => '2027-01-20',
            'for_teachers' => false, 'for_families' => true, 'for_students' => true,
        ];
    }

    private function create(array $overrides = [], ?User $author = null): SchoolEvent
    {
        return app(CreateSchoolEventAction::class)->execute($author ?? $this->rector, $this->data($overrides));
    }

    private function types(User $user): array
    {
        return DatabaseNotification::where('notifiable_id', $user->id)->get()->pluck('data.type')->sort()->values()->all();
    }

    public function test_only_active_participants_of_the_chosen_grades_are_notified(): void
    {
        $student = $this->user('student', ['school_grade_id' => $this->grade->id]);
        $other = $this->user('student', ['school_grade_id' => SchoolGrade::factory()->create(['level' => 3])->id]);
        $inactive = $this->user('student', ['school_grade_id' => $this->grade->id, 'is_active' => false]);
        $parent = $this->user('parent');
        $parent->children()->attach($student->id, ['relationship' => 'madre']);
        $teacher = $this->user('teacher');

        $this->create(['grade_ids' => [$this->grade->id]]);

        $this->assertSame(['school_event_created'], $this->types($student));
        $this->assertSame(['school_event_created'], $this->types($parent));

        foreach ([$other, $inactive, $teacher, $this->rector] as $user) {
            $this->assertSame([], $this->types($user));
        }

        Mail::assertNothingOutgoing();
    }

    public function test_reschedule_and_cancel_notify_but_a_rename_does_not(): void
    {
        $teacher = $this->user('teacher');
        $student = $this->user('student');
        $event = $this->create(['for_families' => false], $teacher);
        $update = app(UpdateSchoolEventAction::class);

        $update->execute($this->rector, $event, $this->data(['for_families' => false, 'title' => 'Otro']));
        $this->assertSame(['school_event_created'], $this->types($student));

        $update->execute($this->rector, $event, $this->data(['for_families' => false, 'start_date' => '2027-01-22']));
        app(DeleteSchoolEventAction::class)->execute($this->rector, $event);

        $this->assertSame(['school_event_cancelled', 'school_event_created', 'school_event_updated'], $this->types($student));
        // El autor se entera de los cambios que hizo otra persona.
        $this->assertSame(['school_event_cancelled', 'school_event_updated'], $this->types($teacher));
    }

    public function test_a_finished_event_does_not_notify_changes(): void
    {
        $student = $this->user('student');
        $event = SchoolEvent::factory()->on('2027-01-05')->create();

        app(DeleteSchoolEventAction::class)->execute($this->rector, $event);

        $this->assertSame([], $this->types($student));
    }

    public function test_the_reminder_goes_out_once_two_days_before(): void
    {
        $student = $this->user('student');
        SchoolEvent::factory()->on('2027-01-12')->create();
        SchoolEvent::factory()->on('2027-01-13')->create();
        SchoolEvent::factory()->on('2027-01-12')->create()->delete();

        $this->assertSame(1, app(SendSchoolEventRemindersAction::class)->execute());
        $this->assertSame(0, app(SendSchoolEventRemindersAction::class)->execute());
        $this->assertSame(['school_event_reminder'], $this->types($student));
    }

    public function test_the_bell_shows_filters_and_opens_the_event(): void
    {
        $student = $this->user('student');
        $event = $this->create();

        $bell = Livewire::actingAs($student)->test(NotificationBell::class)
            ->set('open', true)
            ->call('setFilter', 'dates')
            ->assertSee('Nuevo evento: Feria de ciencias');

        $bell->call('visit', DatabaseNotification::where('notifiable_id', $student->id)->value('id'))
            ->assertRedirect(route('portal.calendar', ['evento' => $event->uuid]));
    }
}
