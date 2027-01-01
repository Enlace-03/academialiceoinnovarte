<?php

namespace Tests\Feature\Community;

use App\Models\User;
use App\Modules\Community\Actions\CreateSchoolEventAction;
use App\Modules\Community\Actions\DeleteSchoolEventAction;
use App\Modules\Community\Actions\ListSchoolEventsAction;
use App\Modules\Community\Actions\UpdateSchoolEventAction;
use App\Modules\Community\Events\SchoolEventCreated;
use App\Modules\Community\Events\SchoolEventDeleted;
use App\Modules\Community\Events\SchoolEventRescheduled;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Institution\Models\SchoolGrade;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolEventActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $rector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-10 15:00:00');
        $this->seed(RolePermissionSeeder::class);
        $this->rector = User::factory()->create()->assignRole('rector');
        Storage::fake('local');
        Event::fake([SchoolEventCreated::class, SchoolEventRescheduled::class, SchoolEventDeleted::class]);
    }

    private function data(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Salida al museo', 'type' => 'actividad', 'start_date' => '2027-01-20',
            'for_teachers' => true, 'for_families' => true, 'for_students' => false,
        ];
    }

    public function test_creating_stores_data_and_grades(): void
    {
        $grade = SchoolGrade::factory()->create();

        $event = app(CreateSchoolEventAction::class)->execute($this->rector, $this->data(['grade_ids' => [$grade->id]]));

        $this->assertSame('2027-01-20', $event->end_date->toDateString());
        $this->assertSame([$grade->id], $event->grades()->pluck('school_grades.id')->all());
        $this->assertSame($this->rector->id, $event->created_by_user_id);
        Event::assertDispatched(SchoolEventCreated::class);

        $teachersOnly = app(CreateSchoolEventAction::class)->execute(
            $this->rector,
            $this->data(['for_families' => false, 'grade_ids' => [$grade->id]]),
        );
        $this->assertCount(0, $teachersOnly->grades()->get());
    }

    public function test_only_schedule_changes_dispatch_rescheduled(): void
    {
        $event = app(CreateSchoolEventAction::class)->execute($this->rector, $this->data(['start_time' => '08:00']));
        $event->update(['reminded_at' => now()]);
        $update = app(UpdateSchoolEventAction::class);

        $update->execute($this->rector, $event->fresh(), $this->data(['title' => 'Otro nombre', 'start_time' => '08:00']));
        Event::assertNotDispatched(SchoolEventRescheduled::class);
        $this->assertNotNull($event->fresh()->reminded_at);

        $update->execute($this->rector, $event->fresh(), $this->data(['start_time' => '09:00']));
        Event::assertDispatched(SchoolEventRescheduled::class, 1);
        $this->assertNotNull($event->fresh()->reminded_at);

        $update->execute($this->rector, $event->fresh(), $this->data(['start_date' => '2027-01-25']));
        $this->assertNull($event->fresh()->reminded_at);
    }

    public function test_replacing_and_removing_the_file_deletes_the_previous_one(): void
    {
        $event = app(CreateSchoolEventAction::class)->execute($this->rector, $this->data(), UploadedFile::fake()->image('foto.png', 2000, 1000));

        $this->assertSame('photo', $event->file_type);
        $this->assertStringEndsWith('.jpg', $event->file_path);
        $this->assertSame(1600, getimagesize(Storage::disk('local')->path($event->file_path))[0]);
        $photo = $event->file_path;

        app(UpdateSchoolEventAction::class)->execute($this->rector, $event, $this->data(), UploadedFile::fake()->create('plan.pdf', 20, 'application/pdf'));
        Storage::disk('local')->assertMissing($photo);
        $this->assertSame(['document', 'plan.pdf'], [$event->file_type, $event->original_filename]);
        $document = $event->file_path;

        app(UpdateSchoolEventAction::class)->execute($this->rector, $event, $this->data(), removeFile: true);
        Storage::disk('local')->assertMissing($document);
        $this->assertNull($event->fresh()->file_path);
    }

    public function test_deleting_keeps_the_row_and_hides_the_event(): void
    {
        $event = SchoolEvent::factory()->create();

        app(DeleteSchoolEventAction::class)->execute($this->rector, $event);

        $this->assertSoftDeleted($event);
        Event::assertDispatched(SchoolEventDeleted::class);
        $this->assertCount(0, app(ListSchoolEventsAction::class)->execute($this->rector, CarbonImmutable::parse('2027-01-01'), CarbonImmutable::parse('2027-12-31')));
    }

    public function test_the_list_includes_events_that_overlap_the_range(): void
    {
        SchoolEvent::factory()->on('2027-01-28', '2027-03-02')->create(['title' => 'Largo']);
        SchoolEvent::factory()->on('2027-02-10')->create(['title' => 'Febrero']);
        SchoolEvent::factory()->on('2027-03-10')->create(['title' => 'Marzo']);

        $titles = app(ListSchoolEventsAction::class)
            ->execute($this->rector, CarbonImmutable::parse('2027-02-01'), CarbonImmutable::parse('2027-02-28'))
            ->pluck('title')->all();

        $this->assertSame(['Largo', 'Febrero'], $titles);
    }
}
