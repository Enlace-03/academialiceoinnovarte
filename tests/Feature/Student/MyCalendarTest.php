<?php

namespace Tests\Feature\Student;

use App\Livewire\Student\MyCalendar;
use App\Models\User;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Phase;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\StudentPhaseSchedule;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class MyCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);

        /**
         * Fecha fija a mitad de mes (Laravel resetea esto automáticamente al
         * terminar cada test, ver travelTo()): evita que sumar/restar unos
         * días alrededor de "hoy" cruce sin querer a otro mes según el día
         * real en que corra la suite -- MyCalendar arranca siempre en el mes
         * de "hoy", así que ese cruce rompería estos tests solo cerca de fin
         * de mes.
         */
        $this->travelTo(Carbon::parse('2026-03-15 10:00:00'));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('portal.calendar'))->assertRedirect(route('login'));
    }

    public function test_a_teacher_gets_the_school_calendar_instead(): void
    {
        $teacher = User::factory()->create()->assignRole('teacher');

        $this->actingAs($teacher)
            ->get(route('portal.calendar'))
            ->assertOk()
            ->assertSee('Calendario escolar')
            ->assertDontSee('Mis tareas por entregar');
    }

    /** Estudiante con grado y un proyecto publicado de su ciclo. */
    private function studentWithProject(): array
    {
        $cycle = Cycle::factory()->create();
        $grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);
        $student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');

        return [$student, Project::factory()->create(['cycle_id' => $cycle->id])];
    }

    private function activity(User $student, Project $project, string $name, string $due, ?string $status = null): ExpectedEvidence
    {
        $phase = Phase::factory()->create(['project_id' => $project->id]);
        $evidence = ExpectedEvidence::factory()->create(['phase_id' => $phase->id, 'description' => $name]);
        StudentPhaseSchedule::factory()->create([
            'student_id' => $student->id,
            'phase_id' => $phase->id,
            'start_date' => '2026-01-01',
            'end_date' => $due,
        ]);

        if ($status !== null) {
            Submission::factory()->create([
                'expected_evidence_id' => $evidence->id, 'student_id' => $student->id, 'status' => $status,
            ]);
        }

        return $evidence;
    }

    public function test_student_does_not_see_another_students_activities(): void
    {
        [$student, $project] = $this->studentWithProject();
        $other = User::factory()->create(['school_grade_id' => $student->school_grade_id])->assignRole('student');
        $this->activity($other, $project, 'Entrega ajena', '2026-03-20');

        Livewire::actingAs($student)->test(MyCalendar::class)->assertDontSee('Entrega ajena');
    }

    public function test_each_day_gets_the_color_of_its_state(): void
    {
        [$student, $project] = $this->studentWithProject();
        $this->activity($student, $project, 'Vencida', '2026-03-10');
        $this->activity($student, $project, 'Para hoy', '2026-03-15');
        $this->activity($student, $project, 'Para después', '2026-03-20');
        $this->activity($student, $project, 'Ya entregada', '2026-03-25', 'submitted');
        $this->activity($student, $project, 'Devuelta vieja', '2026-03-11', 'returned');

        $component = Livewire::actingAs($student)->test(MyCalendar::class);
        $kinds = $component->instance()->monthEntries()->mapWithKeys(fn (array $a) => [$a['evidence']->description => $a['kind']]);

        $this->assertEquals([
            'Vencida' => 'overdue', 'Devuelta vieja' => 'overdue', 'Para hoy' => 'immediate',
            'Para después' => 'upcoming', 'Ya entregada' => 'delivered',
        ], $kinds->all());

        $component->assertSee('10 de marzo: 1 vencida')->assertSee('25 de marzo: 1 entregada');
    }

    public function test_clicking_a_day_opens_its_tasks_linking_to_the_activity(): void
    {
        [$student, $project] = $this->studentWithProject();
        $evidence = $this->activity($student, $project, 'Maqueta final', '2026-03-22', 'submitted');

        $url = route('student.evidence.show', ['project' => $project, 'evidence' => $evidence]).'#tu-entrega';

        Livewire::actingAs($student)->test(MyCalendar::class)
            ->assertDontSee('Tareas de este día')
            ->assertSee('No tienes tareas por entregar este mes.')
            ->call('selectDate', '2026-03-22')
            ->assertSee(['Tareas de este día', 'Domingo 22 de marzo', 'Maqueta final', 'Ver tarea'])
            ->assertSee($url, false)
            ->call('closeDay')
            ->assertDontSee('Tareas de este día');
    }

    public function test_school_events_appear_in_the_grid_the_list_and_the_day_window(): void
    {
        [$student, $project] = $this->studentWithProject();
        $this->activity($student, $project, 'Maqueta', '2026-03-20');
        $event = SchoolEvent::factory()->on('2026-03-20', '2026-03-21')->create(['title' => 'Feria']);
        SchoolEvent::factory()->on('2026-03-23')->create(['title' => 'Solo docentes', 'for_students' => false]);

        Livewire::actingAs($student)->test(MyCalendar::class)
            ->assertSee(['20 de marzo: 1 próxima y 1 fecha especial', '21 de marzo: 1 fecha especial', 'Fechas especiales de marzo', 'Feria'])
            ->assertDontSee('Solo docentes')
            ->call('selectDate', '2026-03-20')
            ->assertSee(['Tareas de este día', 'Fechas especiales', 'Maqueta'])
            ->call('openEvent', $event->uuid)
            ->assertSee('Participan')
            ->assertDontSee(['Tareas de este día', 'Eliminar evento']);

        Livewire::actingAs($student)->withQueryParams(['evento' => $event->uuid])->test(MyCalendar::class)
            ->assertSet('month', 3)
            ->assertSee('Participan');
    }

    public function test_changing_month_and_year_shows_only_that_month(): void
    {
        [$student, $project] = $this->studentWithProject();
        $this->activity($student, $project, 'Bitácora de marzo', '2026-03-20');
        $this->activity($student, $project, 'Cierre de diciembre', '2025-12-10');

        $component = Livewire::actingAs($student)->test(MyCalendar::class)
            ->assertSee('Bitácora de marzo')
            ->assertDontSee('Cierre de diciembre');

        foreach (range(1, 3) as $i) {
            $component->call('previousMonth');
        }

        $component->assertSet('year', 2025)->assertSet('month', 12)
            ->assertSee('Cierre de diciembre')
            ->assertDontSee('Bitácora de marzo')
            ->call('nextMonth')
            ->assertSet('year', 2026)->assertSet('month', 1);
    }
}
