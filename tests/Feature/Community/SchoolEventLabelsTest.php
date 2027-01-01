<?php

namespace Tests\Feature\Community;

use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolEventLabelsTest extends TestCase
{
    use RefreshDatabase;

    private function event(array $attributes = [], string $start = '2027-01-13', ?string $end = null): SchoolEvent
    {
        return SchoolEvent::factory()->on($start, $end)->create($attributes);
    }

    public function test_today_follows_colombian_time_at_night(): void
    {
        // 8 p. m. del 11 en Colombia ya es 12 en UTC.
        $this->travelTo('2027-01-12 01:00:00');

        $this->assertSame('2027-01-11', SchoolEvent::today()->toDateString());
        $this->assertSame('Faltan 2 días', $this->event()->countdownLabel());
    }

    public function test_countdown_labels(): void
    {
        $this->travelTo('2027-01-13 15:00:00');

        $this->assertSame('Es hoy', $this->event()->countdownLabel());
        $this->assertSame('Es mañana', $this->event(start: '2027-01-14')->countdownLabel());
        $this->assertSame('Ya pasó', $this->event(start: '2027-01-12')->countdownLabel());
        $this->assertSame('En curso', $this->event(start: '2027-01-11', end: '2027-01-15')->countdownLabel());
        $this->assertSame('En curso', $this->event(start: '2027-01-13', end: '2027-01-15')->countdownLabel());
    }

    public function test_date_and_time_labels(): void
    {
        $this->assertSame('13 de enero', $this->event()->dateLabel());
        $this->assertSame('13 al 17 de enero', $this->event(end: '2027-01-17')->dateLabel());
        $this->assertSame('28 de enero al 3 de febrero', $this->event(start: '2027-01-28', end: '2027-02-03')->dateLabel());
        $this->assertSame('28 de diciembre de 2027 al 3 de enero de 2028', $this->event(start: '2027-12-28', end: '2028-01-03')->dateLabel());

        $this->assertSame('Todo el día', $this->event()->timeLabel());
        $this->assertSame('8:00 a. m.', $this->event(['start_time' => '08:00'])->fresh()->timeLabel());
        $this->assertSame('8:00 a. m. a 6:00 p. m.', $this->event(['start_time' => '08:00', 'end_time' => '18:00'])->fresh()->timeLabel());
        $this->assertSame('12:30 p. m. cada día', $this->event(['start_time' => '12:30'], end: '2027-01-17')->fresh()->timeLabel());
    }

    public function test_participants_and_summary(): void
    {
        $institution = Institution::factory()->create();
        $cycle = Cycle::factory()->create(['institution_id' => $institution->id, 'name' => 'Conceptual', 'order' => 3]);
        $grades = collect([6 => '6°', 7 => '7°'])->map(fn ($name, $level) => SchoolGrade::factory()->create([
            'institution_id' => $institution->id, 'cycle_id' => $cycle->id, 'level' => $level, 'name' => $name,
        ]));

        $this->assertSame('Docentes, familias y estudiantes', $this->event()->participantsLabel());
        $this->assertSame('Docentes', $this->event(['for_families' => false, 'for_students' => false])->participantsLabel());
        $this->assertSame('Estudiantes y familias', $this->event(['for_teachers' => false])->participantsLabel());

        $whole = $this->event(['for_teachers' => false]);
        $whole->grades()->attach($grades->pluck('id'));
        $this->assertSame('Familias y estudiantes de Conceptual', $whole->participantsLabel());

        $one = $this->event(['for_students' => false]);
        $one->grades()->attach($grades->first()->id);
        $this->assertSame('Docentes · Familias de 6°', $one->participantsLabel());

        $online = $this->event(['place' => 'https://meet.example.com/x', 'for_families' => false, 'for_students' => false]);
        $this->assertSame('Todo el día · En línea · Docentes', $online->summary());
        $this->assertFalse($this->event(['place' => 'javascript:alert(1)'])->placeIsUrl());
    }
}
