<?php

namespace Tests\Feature\Staff;

use App\Livewire\Staff\EventForm;
use App\Models\User;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EventFormTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-10 15:00:00');
        $this->seed(RolePermissionSeeder::class);
        $this->teacher = User::factory()->create()->assignRole('teacher');
        Storage::fake('local');
        // Con el reloj adelantado, la limpieza de temporales de Livewire vacía las subidas recién hechas.
        config()->set('livewire.temporary_file_upload.cleanup', false);
    }

    private function form(array $fields = [], ?string $uuid = null)
    {
        $component = Livewire::actingAs($this->teacher)->test(EventForm::class, ['eventUuid' => $uuid]);

        foreach ($fields as $key => $value) {
            $component->set($key, $value);
        }

        return $component;
    }

    private function valid(array $overrides = []): array
    {
        return $overrides + ['title' => 'Izada de bandera', 'type' => 'actividad', 'startDate' => '2027-01-10', 'forStudents' => true];
    }

    public function test_creates_with_the_minimum(): void
    {
        $this->form($this->valid())->call('save')->assertHasNoErrors()->assertDispatched('event-saved', isNew: true);

        $event = SchoolEvent::sole();
        $this->assertSame(['2027-01-10', '2027-01-10', null], [$event->start_date->toDateString(), $event->end_date->toDateString(), $event->start_time]);
        $this->assertSame($this->teacher->id, $event->created_by_user_id);
    }

    public function test_creates_with_everything_and_grades_by_cycle(): void
    {
        $institution = Institution::factory()->create();
        $cycle = Cycle::factory()->create(['institution_id' => $institution->id]);
        $grades = collect([6, 7])->map(fn (int $level) => SchoolGrade::factory()->create(['institution_id' => $institution->id, 'cycle_id' => $cycle->id, 'level' => $level]));

        $this->form($this->valid([
            'multiDay' => true, 'endDate' => '2027-01-14', 'startTime' => '08:00', 'endTime' => '10:00',
            'place' => 'Coliseo', 'description' => 'Traer uniforme.', 'link' => 'https://youtu.be/dQw4w9WgXcQ',
            'gradeScope' => 'some',
        ]))->call('toggleCycle', $cycle->id)->set('upload', UploadedFile::fake()->image('afiche.jpg', 600, 400))->call('save')->assertHasNoErrors();

        $event = SchoolEvent::sole();
        $this->assertEqualsCanonicalizing($grades->pluck('id')->all(), $event->grades->pluck('id')->all());
        $this->assertSame('photo', $event->file_type);
        $this->assertSame('2027-01-14', $event->end_date->toDateString());
    }

    public function test_required_fields_and_date_rules(): void
    {
        $this->form()->call('save')->assertHasErrors(['title', 'type', 'startDate', 'participants'])
            ->assertSee(['Escribe el nombre del evento.', 'Elige quiénes participan.']);

        $this->form($this->valid(['startDate' => '2027-01-09']))->call('save')->assertHasErrors('startDate');
        $this->form($this->valid(['multiDay' => true, 'endDate' => '2027-01-09']))->call('save')->assertHasErrors('endDate');
        $this->form($this->valid(['multiDay' => true, 'endDate' => '2028-02-01']))->call('save')->assertHasErrors('endDate');
        $this->form($this->valid(['endTime' => '10:00']))->call('save')->assertHasErrors('endTime');
        $this->form($this->valid(['startTime' => '10:00', 'endTime' => '09:00']))->call('save')->assertHasErrors('endTime');
        $this->form($this->valid(['link' => 'javascript:alert(1)']))->call('save')->assertHasErrors('link');
        $this->form($this->valid(['gradeScope' => 'some']))->call('save')->assertHasErrors('gradeIds');
        $this->assertSame(0, SchoolEvent::count());
    }

    public function test_rejects_dangerous_files(): void
    {
        foreach ([
            UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->createWithContent('virus.pdf', "MZ\x90\x00\x03"),
        ] as $file) {
            $this->form($this->valid(['upload' => $file]))->call('save')->assertHasErrors('upload');
        }

        $this->assertSame(0, SchoolEvent::count());
    }

    public function test_a_past_event_can_be_edited_without_touching_its_date(): void
    {
        $event = SchoolEvent::factory()->on('2027-01-02')->create(['created_by_user_id' => $this->teacher->id]);

        $this->form(['title' => 'Nombre nuevo'], $event->uuid)->call('save')->assertHasNoErrors()
            ->assertDispatched('event-saved', isNew: false, rescheduled: false);

        $this->assertSame('Nombre nuevo', $event->fresh()->title);
    }

    public function test_a_teacher_cannot_edit_someone_elses_event_and_others_cannot_create(): void
    {
        $event = SchoolEvent::factory()->create();

        $this->form(uuid: $event->uuid)->assertForbidden();

        foreach (['student', 'parent', 'secretary'] as $role) {
            Livewire::actingAs(User::factory()->create()->assignRole($role))->test(EventForm::class)->assertForbidden();
        }
    }
}
