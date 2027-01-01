<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Actions;

use App\Modules\Assessment\Events\SubmissionWithdrawn;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Project\Support\ActivityDueDate;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * "Anular entrega": vuelve a borrador, conservando texto y adjuntos. Solo si
 * está entregada, sin evaluación del docente, no viene del foro y la fecha
 * límite del estudiante no ha pasado (el mismo día todavía cuenta; sin
 * fecha, siempre se puede).
 */
final class WithdrawSubmissionAction
{
    public function allows(Submission $submission): bool
    {
        if ($submission->status !== 'submitted' || $submission->forum_post_id !== null) {
            return false;
        }

        if ($submission->evaluations()->where('evaluator_type', 'teacher')->exists()) {
            return false;
        }

        if ($submission->expectedEvidence->phase->project->isClosed()) {
            return false;
        }

        $dueDate = ActivityDueDate::forStudent($submission->expectedEvidence, $submission->student_id);

        return $dueDate === null || $dueDate->toDateString() >= SchoolClock::today()->toDateString();
    }

    public function execute(Submission $submission): Submission
    {
        $withdrawn = DB::transaction(function () use ($submission) {
            $locked = Submission::query()->lockForUpdate()->findOrFail($submission->id);

            if (! $this->allows($locked)) {
                throw ValidationException::withMessages(['submission' => 'Ya no se puede anular esta entrega.']);
            }

            $locked->update(['status' => 'draft', 'submitted_at' => null]);

            return $locked;
        });

        event(new SubmissionWithdrawn($withdrawn));

        return $withdrawn;
    }
}
