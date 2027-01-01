<?php

namespace Tests\Feature\Shared;

use App\Livewire\Shared\SchoolCalendar;
use App\Models\User;
use App\Modules\Community\Actions\ResolveMonthEventMarksAction;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Institution\Models\Institution;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SchoolCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-10 15:00:00');
        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
    }

    private function user(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    private function calendar(User $user)
    {
        return Livewire::actingAs($user)->test(SchoolCalendar::class);
    }

    public function test_access_and_titles_by_role(): void
    {
        $this->get(route('portal.calendar'))->assertRedirect(route('login'));

        $this->actingAs($this->user('secretary'))->get(route('portal.calendar'))->assertForbidden();

        foreach (['teacher', 'rector', 'coordinator'] as $role) {
            $this->actingAs($this->user($role))->get(route('portal.calendar'))->assertOk()
                ->assertSee(['Calendario escolar', 'Crear evento', 'De toda la institución']);
        }

        $this->actingAs($this->user('parent'))->get(route('portal.calendar'))->assertOk()
            ->assertSee(['Calendario académico', 'Reuniones con familias'])
            ->assertDontSee('Crear evento');

        $this->actingAs($this->user('student'))->get(route('portal.calendar'))->assertOk()
            ->assertSee('Mis tareas por entregar');
    }

    public function test_a_parent_cannot_create_edit_or_delete(): void
    {
        $event = SchoolEvent::factory()->on('2027-01-20')->create(['title' => 'Entrega de informes']);
        $parent = $this->user('parent');

        $this->calendar($parent)->assertSee('Entrega de informes')
            ->call('openEvent', $event->uuid)
            ->assertSee('Participan')
            ->assertDontSee(['Eliminar evento', 'Editar']);

        $this->calendar($parent)->call('createEvent')->assertForbidden();
        $this->calendar($parent)->call('editEvent', $event->uuid)->assertForbidden();
        $this->calendar($parent)->call('openEvent', $event->uuid)->call('deleteEvent')->assertForbidden();
        $this->assertNotSoftDeleted($event);
    }

    public function test_a_teacher_deletes_only_their_own_event(): void
    {
        $teacher = $this->user('teacher');
        $own = SchoolEvent::factory()->on('2027-01-20')->create(['created_by_user_id' => $teacher->id]);
        $other = SchoolEvent::factory()->on('2027-01-21')->create();

        $this->calendar($teacher)->call('openEvent', $other->uuid)->call('askDelete')->assertForbidden();

        $this->calendar($teacher)->call('openEvent', $own->uuid)->call('askDelete')
            ->assertSee(['¿Eliminar este evento?', 'les enviaremos un aviso'])
            ->call('deleteEvent');

        $this->assertSoftDeleted($own);
    }

    public function test_the_link_opens_the_event_in_its_month_and_hides_why_it_is_missing(): void
    {
        $event = SchoolEvent::factory()->on('2027-03-05')->create(['title' => 'Semana cultural']);
        $hidden = SchoolEvent::factory()->create(['for_families' => false]);
        $deleted = SchoolEvent::factory()->create();
        $deleted->delete();
        $parent = $this->user('parent');

        Livewire::actingAs($parent)->withQueryParams(['evento' => $event->uuid])->test(SchoolCalendar::class)
            ->assertSet('month', 3)->assertSee('Semana cultural');

        foreach ([$hidden->uuid, $deleted->uuid, 'no-existe'] as $uuid) {
            Livewire::actingAs($parent)->withQueryParams(['evento' => $uuid])->test(SchoolCalendar::class)
                ->assertSee('Este evento ya no está disponible.');
        }
    }

    public function test_clicking_days(): void
    {
        $teacher = $this->user('teacher');
        SchoolEvent::factory()->on('2027-01-18', '2027-01-20')->create(['title' => 'Salida']);
        SchoolEvent::factory()->on('2027-01-20')->create(['title' => 'Reunión de padres', 'type' => 'reunion']);

        $this->calendar($teacher)
            ->assertSee('18 de enero: 1 actividad')->assertSee('19 de enero: 1 actividad')->assertSee('20 de enero: 1 reunión y 1 actividad')
            ->call('selectDate', '2027-01-25')->assertSee(['No hay eventos en esta fecha', 'Puedes crear uno para este día.'])
            ->call('closeDay')
            ->call('selectDate', '2027-01-05')->assertSee('No hay eventos en esta fecha')->assertDontSee('Puedes crear uno')
            ->call('closeDay')
            ->call('selectDate', '2027-01-19')->assertSee('Participan')
            ->call('closeEvent')
            ->call('selectDate', '2027-01-20')->assertSee('Miércoles 20 de enero');
    }

    public function test_desktops_mark_events_on_the_mini_calendar(): void
    {
        SchoolEvent::factory()->on('2027-01-20')->create();

        foreach (['teacher', 'rector', 'student'] as $role) {
            $this->actingAs($this->user($role))->get(route('portal.home'))->assertOk()->assertSee('tiene evento');
        }

        $this->assertSame(['2027-01-20'], array_keys(app(ResolveMonthEventMarksAction::class)->execute($this->user('parent'), 'parent')));
    }

    public function test_titles_are_escaped(): void
    {
        SchoolEvent::factory()->on('2027-01-20')->create(['title' => '<script>alert(1)</script>']);

        $this->calendar($this->user('teacher'))->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_saving_a_new_event_shows_the_confirmation(): void
    {
        $teacher = $this->user('teacher');
        $event = SchoolEvent::factory()->on('2027-02-03')->create(['created_by_user_id' => $teacher->id]);

        $this->calendar($teacher)->dispatch('event-saved', uuid: $event->uuid, isNew: true, rescheduled: false)
            ->assertSee('Tu evento quedó creado')->assertSet('month', 2)
            ->call('viewCreated')->assertSee('Participan');
    }
}
