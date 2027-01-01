<?php

declare(strict_types=1);

namespace App\Modules\Project\Actions;

use App\Models\User;
use App\Modules\Project\Support\ActivityDueDate;
use App\Modules\Shared\Support\SchoolClock;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\StudentPhaseSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Única fuente de estados y fechas de las actividades de un estudiante
 * (actividad = fase + evidencia esperada). Solo proyectos publicados de su
 * ciclo, con un número fijo de consultas.
 *
 * El estado sale del estado de la entrega, no de si existe una evaluación:
 * una entrega corregida y reenviada conserva la evaluación anterior.
 */
class ResolveStudentActivitiesAction
{
    public const PENDING_STATES = ['overdue', 'immediate', 'upcoming', 'undated'];

    /**
     * @param  ?Collection<int, Project>  $projects  null = todos los del ciclo
     * @return Collection<int, array{evidence: \App\Modules\Project\Models\ExpectedEvidence, phase: \App\Modules\Project\Models\Phase, project: Project, due_date: ?Carbon, submission: ?Submission, state: string}>
     */
    public function execute(User $student, ?Collection $projects = null, ?Carbon $from = null, ?Carbon $to = null): Collection
    {
        $cycleId = $student->schoolGrade?->cycle_id;

        if ($cycleId === null) {
            return collect();
        }

        $projects = Project::query()
            ->forGrade($student->schoolGrade)
            ->where('status', 'published')
            ->when($projects !== null, fn ($query) => $query->whereKey($projects->pluck('id')))
            ->with(['createdBy', 'phases.expectedEvidences'])
            ->orderBy('id')
            ->get();

        $phases = $projects->flatMap->phases;

        $dueDates = StudentPhaseSchedule::query()
            ->where('student_id', $student->id)
            ->whereIn('phase_id', $phases->pluck('id'))
            ->get()
            ->pluck('end_date', 'phase_id');

        $submissions = Submission::query()
            ->where('student_id', $student->id)
            ->whereIn('expected_evidence_id', $phases->flatMap->expectedEvidences->pluck('id'))
            ->with([
                'evaluations' => fn ($query) => $query->where('evaluator_type', 'teacher')
                    ->with('results.rubricLevel', 'attachment'),
            ])
            ->get()
            ->keyBy('expected_evidence_id');

        $activities = collect();

        foreach ($projects as $project) {
            foreach ($project->phases as $phase) {
                $phase->setRelation('project', $project);

                foreach ($phase->expectedEvidences->sortBy('id') as $evidence) {
                    $evidence->setRelation('phase', $phase);
                    $dueDate = ActivityDueDate::for($evidence, $dueDates->get($phase->id));

                    if (($from !== null || $to !== null) && ($dueDate === null
                        || ($from !== null && $dueDate->toDateString() < $from->toDateString())
                        || ($to !== null && $dueDate->toDateString() > $to->toDateString()))) {
                        continue;
                    }

                    $submission = $submissions->get($evidence->id);

                    $activities->push([
                        'evidence' => $evidence,
                        'phase' => $phase,
                        'project' => $project,
                        'due_date' => $dueDate,
                        'submission' => $submission,
                        'state' => $this->state($submission, $dueDate),
                    ]);
                }
            }
        }

        return $activities;
    }

    public function state(?Submission $submission, ?Carbon $dueDate): string
    {
        return match ($submission?->status) {
            'evaluated' => 'graded',
            'submitted' => 'delivered',
            'returned' => 'returned',
            default => $this->dateState($dueDate),
        };
    }

    /** Urgencia solo por fecha: también colorea en el calendario las devueltas. */
    public function dateState(?Carbon $dueDate): string
    {
        return match (true) {
            $dueDate === null => 'undated',
            $dueDate->toDateString() < SchoolClock::today()->toDateString() => 'overdue',
            $dueDate->toDateString() <= SchoolClock::today()->addDay()->toDateString() => 'immediate',
            default => 'upcoming',
        };
    }
}
