<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Modules\Assessment\Models\RubricLevel;
use App\Modules\Project\Actions\ResolveStudentActivitiesAction;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Phase;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\ProjectTeam;
use App\Modules\Project\Support\ProjectActivitySummary;
use App\Modules\Tracking\Models\PerformanceSnapshot;
use App\Modules\Tracking\Models\StudentProgress;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Proyecto abierto. Lo abren dos rutas: la del proyecto y la de una
 * actividad (esta última usada por notificaciones guardadas). La entrega de
 * la actividad abierta es el componente anidado Student\EvidenceShow.
 */
#[Layout('layouts.portal', ['maxWidth' => 'max-w-[1010px]'])]
class ProjectShow extends Component
{
    public Project $project;

    /**
     * Fija desde mount(): si se recalculara en cada render, al entregar se
     * saltaría a la siguiente actividad y se cerraría la ventana de entrega.
     */
    #[Locked]
    public ?int $openEvidenceId = null;

    public function mount(Project $project, ?ExpectedEvidence $evidence = null): void
    {
        abort_unless(auth()->user()->hasRole('student'), 403);

        $this->authorize('view', $project);

        $this->project = $project;

        if ($evidence !== null && $evidence->exists) {
            if ($evidence->phase->project_id !== $project->id) {
                throw new NotFoundHttpException;
            }

            $this->openEvidenceId = $evidence->id;

            return;
        }

        $activities = $this->activities();
        $default = $activities->first(fn (array $a): bool => ! in_array($a['state'], ['delivered', 'graded'], true))
            ?? $activities->last();

        $this->openEvidenceId = $default['evidence']->id ?? null;
    }

    #[On('submission-changed')]
    public function refreshActivities(): void
    {
        // Solo vuelve a dibujar la lista, el encabezado y los comentarios.
    }

    public function activities(): SupportCollection
    {
        return app(ResolveStudentActivitiesAction::class)
            ->execute(auth()->user(), new Collection([$this->project]));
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
     * Guías y recursos de todas las fases, como tarjetas. Los recursos de una
     * guía van aparte de la guía.
     */
    private function resourceCards(Collection $phases): SupportCollection
    {
        return $phases->flatMap(function (Phase $phase): SupportCollection {
            $guides = $phase->guides->map(fn ($guide): array => [
                'key' => 'guia-'.$guide->id, 'type' => 'guide', 'name' => $guide->title,
                'meta' => 'Guía · '.$phase->name, 'url' => null, 'text' => $guide->content,
            ]);

            $resources = $phase->guides->flatMap->resources->concat($phase->resources)
                ->map(fn ($resource): array => [
                    'key' => 'recurso-'.$resource->id, 'type' => $resource->type, 'name' => $resource->title,
                    'meta' => (\App\Modules\Project\Models\Resource::TYPES[$resource->type] ?? $resource->type).' · '.$phase->name,
                    'url' => $resource->hasHttpUrl() ? $resource->url_or_path : null, 'text' => null,
                ]);

            return collect($guides->all())->concat($resources->all());
        })->values();
    }

    /**
     * Comentarios y documentos del docente, del más nuevo al más viejo.
     */
    private function teacherComments(SupportCollection $activities): SupportCollection
    {
        return $activities
            ->map(fn (array $a): array => ['activity' => $a['evidence'], 'evaluation' => $a['submission']?->evaluations->first()])
            ->filter(fn (array $c): bool => $c['evaluation'] !== null
                && (filled($c['evaluation']->feedback) || $c['evaluation']->attachment !== null))
            ->sortByDesc(fn (array $c) => $c['evaluation']->evaluated_at)
            ->values();
    }

    /**
     * Lee de las tablas ya precalculadas por Tracking, nunca recalcula en
     * vivo. Avance mecánico y nivel cualitativo van separados a propósito.
     *
     * @return array{pct: int, level: ?RubricLevel}
     */
    public function progressSummary(): array
    {
        $progress = StudentProgress::query()
            ->where('student_id', auth()->id())
            ->where('project_id', $this->project->id)
            ->whereNull('phase_id')
            ->first();

        $snapshot = PerformanceSnapshot::query()
            ->where('student_id', auth()->id())
            ->where('project_id', $this->project->id)
            ->latest('snapshot_date')
            ->first();

        $levelKey = $snapshot?->metrics['qualitative_level_key'] ?? null;

        return [
            'pct' => $progress?->progress_pct ?? 0,
            'level' => $levelKey !== null ? RubricLevel::where('key', $levelKey)->first() : null,
        ];
    }

    /**
     * Chat de equipo: solo si el estudiante integra algún equipo del proyecto.
     */
    public function myTeam(): ?ProjectTeam
    {
        return ProjectTeam::query()
            ->where('project_id', $this->project->id)
            ->whereHas('users', fn ($query) => $query->whereKey(auth()->id()))
            ->first();
    }

    public function render()
    {
        $activities = $this->activities();
        $phases = $this->phases();
        $open = $activities->first(fn (array $a): bool => $a['evidence']->id === $this->openEvidenceId);

        $openPhase = $open !== null ? $phases->firstWhere('id', $open['phase']->id) : null;
        $download = $openPhase?->guides->flatMap->resources->concat($openPhase->resources)
            ->first(fn ($resource): bool => $resource->type === 'pdf' && $resource->hasHttpUrl());

        return view('livewire.student.project-show', [
            'phases' => $phases,
            'activities' => $activities->groupBy(fn (array $a): int => $a['phase']->id),
            'open' => $open,
            'nextUpcomingId' => $activities->where('state', 'upcoming')->sortBy('due_date')->first()['evidence']->id ?? null,
            'summary' => ProjectActivitySummary::from($activities),
            'progressSummary' => $this->progressSummary(),
            'thinkingFields' => $this->project->thinkingFields,
            'resourceCards' => $this->resourceCards($phases),
            'download' => $download,
            'comments' => $this->teacherComments($activities),
            'myTeam' => $this->myTeam(),
        ]);
    }
}
