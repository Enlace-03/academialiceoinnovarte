<?php

declare(strict_types=1);

namespace App\Modules\Communication\Actions;

use App\Modules\Assessment\Models\Submission;
use App\Modules\Communication\Models\SentProjectClosingNotice;
use App\Modules\Communication\Notifications\ProjectClosingSoon;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Support\ProjectStudents;
use App\Modules\Shared\Support\SchoolClock;

/**
 * Avisa al autor que su proyecto publicado está por cerrar y cuántos faltan,
 * para que alcance a mover la fecha. Un borrador cuenta como pendiente; una
 * entrega devuelta no, porque se puede corregir después del cierre.
 */
final class SendProjectClosingNoticesAction
{
    /** @return int avisos enviados */
    public function execute(): int
    {
        $sent = 0;

        foreach (config('project.closing_notice_days') as $days) {
            $date = SchoolClock::today()->addDays($days)->toDateString();

            $projects = Project::query()
                ->where('status', 'published')
                ->whereDate('closes_on', $date)
                ->with(['createdBy', 'phases.expectedEvidences'])
                ->get();

            foreach ($projects as $project) {
                $author = $project->createdBy;

                if ($author === null || ! $author->is_active || SentProjectClosingNotice::query()
                    ->where('project_id', $project->id)->whereDate('closes_on', $date)->where('threshold_days', $days)->exists()) {
                    continue;
                }

                $pending = $this->pendingStudents($project);

                if ($pending === 0) {
                    continue;
                }

                $author->notify(new ProjectClosingSoon($project, $pending));

                SentProjectClosingNotice::create([
                    'project_id' => $project->id,
                    'closes_on' => $date,
                    'threshold_days' => $days,
                    'sent_at' => now(),
                ]);

                $sent++;
            }
        }

        return $sent;
    }

    private function pendingStudents(Project $project): int
    {
        $evidenceIds = $project->phases->flatMap->expectedEvidences->pluck('id');

        if ($evidenceIds->isEmpty()) {
            return 0;
        }

        $delivered = Submission::query()
            ->whereIn('expected_evidence_id', $evidenceIds)
            ->whereIn('status', ['submitted', 'evaluated', 'returned'])
            ->selectRaw('student_id, COUNT(*) as total')
            ->groupBy('student_id')
            ->pluck('total', 'student_id');

        return ProjectStudents::query($project)->pluck('id')
            ->filter(fn (int $id): bool => (int) $delivered->get($id, 0) < $evidenceIds->count())
            ->count();
    }
}
