<?php

declare(strict_types=1);

namespace App\Livewire\Parent;

use App\Models\User;
use App\Modules\Shared\Support\SchoolClock;
use App\Modules\Assessment\Models\RubricLevel;
use App\Modules\Project\Actions\ResolveStudentActivitiesAction;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\StudentPhaseSchedule;
use App\Modules\Project\Support\ProjectActivitySummary;
use App\Modules\Project\Support\ProjectResourceCards;
use App\Modules\Project\Support\TeacherComments;
use App\Modules\Tracking\Models\PerformanceSnapshot;
use App\Modules\Tracking\Models\StudentProgress;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Tercer nivel del drill-down: mismo contenido que Student\ProjectShow
 * (fases, guías, recursos, estado de evidencias) pero para $child --
 * componente nuevo y separado, no una adaptación de Student\ProjectShow
 * (decisión de la auditoría previa a este hito): ese componente ya pasó
 * varias rondas de revisión encontrando bugs reales, y su hermano
 * Student\EvidenceShow tiene métodos públicos de escritura (submit(),
 * startResubmission(), etc.) que generalizar a un "estudiante objetivo"
 * habría arriesgado innecesariamente. Este componente y su hermano
 * ChildEvidenceShow reconstruyen la misma lectura contra $child, sin tocar
 * ninguno de los dos componentes de estudiante.
 *
 * Sin el <livewire:student.forum-thread-list> que sí tiene ProjectShow --
 * el foro es una funcionalidad interactiva propia del estudiante, fuera
 * del alcance explícito de este drill-down (fases, guías, estado de
 * evidencias, retroalimentación).
 *
 * Solo lectura: ningún método público muta nada de $child ni de $project
 * (confirmado explícitamente por reflection en
 * ChildProjectShowTest::test_component_has_no_writable_public_methods()).
 */
#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class ChildProjectShow extends Component
{
    public User $child;

    public Project $project;

    public function mount(User $child, Project $project): void
    {
        abort_unless(auth()->user()->hasRole('parent') && auth()->user()->isGuardianOf($child), 403);

        $this->authorize('viewAsGuardian', [$project, $child]);

        $this->child = $child;
        $this->project = $project;
    }

    public function phases(): Collection
    {
        return $this->project->phases()
            ->with([
                'guides.resources',
                'resources' => fn ($query) => $query->whereNull('guide_id'),
            ])
            ->get();
    }

    /**
     * Estado de cada actividad para el acudiente. Un borrador no existe: su
     * entrega no viaja, y los estados sin entregar salen solo de las fechas.
     */
    public function activities(): SupportCollection
    {
        $activities = app(ResolveStudentActivitiesAction::class)
            ->execute($this->child, new Collection([$this->project]));

        $startDates = StudentPhaseSchedule::query()
            ->where('student_id', $this->child->id)
            ->whereIn('phase_id', $activities->pluck('phase.id'))
            ->get()
            ->pluck('start_date', 'phase_id');

        $today = SchoolClock::today()->toDateString();
        $projectStart = $this->project->starts_on;

        return $activities->map(function (array $a) use ($startDates, $today, $projectStart): array {
            $a['submission'] = $a['submission']?->status === 'draft' ? null : $a['submission'];
            $start = $startDates->get($a['phase']->id) ?? $projectStart;

            [$a['tone'], $a['label']] = match ($a['state']) {
                'graded' => ['green', 'Calificada'],
                'delivered' => ['green', 'Entregada'],
                'returned' => ['orange', 'Devuelta para corregir'],
                'overdue' => ['red', 'Ya venció'],
                default => $start !== null && $start->toDateString() <= $today && $a['due_date'] !== null
                    ? ['yellow', 'En desarrollo']
                    : ['gray', 'Por empezar'],
            };

            return $a;
        });
    }

    public function progressSummary(): array
    {
        $progress = StudentProgress::query()
            ->where('student_id', $this->child->id)
            ->where('project_id', $this->project->id)
            ->whereNull('phase_id')
            ->first();

        $snapshot = PerformanceSnapshot::query()
            ->where('student_id', $this->child->id)
            ->where('project_id', $this->project->id)
            ->latest('snapshot_date')
            ->first();

        $levelKey = $snapshot?->metrics['qualitative_level_key'] ?? null;

        return [
            'pct' => $progress?->progress_pct ?? 0,
            'level' => $levelKey !== null ? RubricLevel::where('key', $levelKey)->first() : null,
        ];
    }

    public function render()
    {
        $phases = $this->phases();
        $activities = $this->activities();

        return view('livewire.parent.child-project-show', [
            'phases' => $phases,
            'activities' => $activities->groupBy(fn (array $a): int => $a['phase']->id),
            'summary' => ProjectActivitySummary::from($activities),
            'comments' => TeacherComments::from($activities),
            'resourceCards' => ProjectResourceCards::from($this->project, $phases),
            'progressSummary' => $this->progressSummary(),
        ]);
    }
}
