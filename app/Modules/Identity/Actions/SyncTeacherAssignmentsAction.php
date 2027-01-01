<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Support\AcademicYear;
use Illuminate\Validation\ValidationException;

/** Grados a cargo y dirección de grupo del año actual. Se llama dentro de una transacción. */
final class SyncTeacherAssignmentsAction
{
    /** @param  array<int, int|string>  $gradeIds */
    public function execute(User $teacher, array $gradeIds, ?int $directorGradeId): void
    {
        $ids = collect($gradeIds)->map(fn ($id) => (int) $id);

        if ($directorGradeId !== null) {
            $ids->push($directorGradeId);
        }

        $ids = SchoolGrade::query()->where('is_active', true)->whereIn('id', $ids->unique())->pluck('id');

        if ($ids->isEmpty()) {
            throw ValidationException::withMessages(['gradeIds' => 'Marca al menos un grado.']);
        }

        if ($directorGradeId !== null) {
            $this->freeDirection($teacher, $directorGradeId);
        }

        $year = AcademicYear::current();

        TeacherGradeAssignment::query()->where('user_id', $teacher->id)->where('year', $year)->whereNotIn('school_grade_id', $ids)->delete();

        foreach ($ids as $id) {
            TeacherGradeAssignment::updateOrCreate(
                ['user_id' => $teacher->id, 'school_grade_id' => $id, 'year' => $year],
                ['is_director' => $id === $directorGradeId],
            );
        }
    }

    private function freeDirection(User $teacher, int $gradeId): void
    {
        // Bloquea el grado: dos guardados a la vez no dejan dos directores.
        SchoolGrade::query()->whereKey($gradeId)->lockForUpdate()->first();

        $others = TeacherGradeAssignment::query()->with('user')
            ->where('school_grade_id', $gradeId)->where('year', AcademicYear::current())
            ->where('is_director', true)->where('user_id', '!=', $teacher->id)->get();

        foreach ($others as $other) {
            if ($other->user->is_active) {
                throw ValidationException::withMessages(['directorGradeId' => "Este grado ya tiene director: {$other->user->name}."]);
            }

            $other->update(['is_director' => false]);
        }
    }
}
