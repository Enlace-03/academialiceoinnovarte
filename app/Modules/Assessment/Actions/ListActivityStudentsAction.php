<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Support\ProjectStudents;
use Illuminate\Support\Collection;

/**
 * Estudiantes de una actividad: los activos con acceso, más los que ya
 * entregaron aunque hayan cambiado de grado. Un borrador no se distingue de no
 * tener nada.
 */
final class ListActivityStudentsAction
{
    /**
     * @return Collection<int, array{student: User, submission: ?Submission, state: string, level: ?\App\Modules\Assessment\Models\RubricLevel}>
     */
    public function execute(ExpectedEvidence $evidence): Collection
    {
        $submissions = Submission::query()
            ->where('expected_evidence_id', $evidence->id)
            ->where('status', '!=', 'draft')
            ->with(['evaluations' => fn ($q) => $q->where('evaluator_type', 'teacher')->with(['overallLevel', 'results'])])
            ->get()
            ->keyBy('student_id');

        $withAccess = ProjectStudents::query($evidence->phase->project)->pluck('users.id');

        return User::query()
            ->whereKey($withAccess->merge($submissions->keys())->unique()->all())
            ->with('schoolGrade')
            ->orderBy('name')
            ->get()
            ->map(function (User $student) use ($submissions): array {
                $submission = $submissions->get($student->id);

                return [
                    'student' => $student,
                    'submission' => $submission,
                    'state' => $submission?->status ?? 'missing',
                    'level' => $submission?->status === 'evaluated' ? $submission->evaluations->first()?->consolidatedLevel() : null,
                ];
            });
    }
}
