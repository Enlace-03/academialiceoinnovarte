<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

use App\Models\User;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\Project;
use Illuminate\Database\Eloquent\Builder;

/**
 * Quién puede escribirle a quién en los mensajes de persona a persona. Única
 * regla: el buscador y la autorización salen de aquí.
 *
 * Nunca estudiante con estudiante, ni acudiente con acudiente o con un
 * estudiante, ni docente con docente.
 */
final class ContactDirectory
{
    public const KINDS = ['teachers', 'directors', 'students', 'parents'];

    public const DIRECTOR_ROLES = ['rector', 'coordinator'];

    /** Personas de un tipo a quienes $me puede escribirle. */
    public function contacts(User $me, string $kind): Builder
    {
        $query = User::query()->where('users.is_active', true)->whereKeyNot($me->id);

        if (! $me->is_active) {
            return $query->whereRaw('1 = 0');
        }

        $teacher = $me->hasRole('teacher');
        $director = $me->hasAnyRole(self::DIRECTOR_ROLES);
        $parent = $me->hasRole('parent');
        $student = $me->hasRole('student');
        $role = fn (Builder $q, array $names) => $q->whereHas('roles', fn (Builder $r) => $r->whereIn('name', $names));
        // Sin ninguna condición que aplique, la lista queda vacía.
        $any = fn (callable $conditions) => function (Builder $q) use ($conditions): void {
            $q->whereRaw('1 = 0');
            $conditions($q);
        };

        return match ($kind) {
            'teachers' => $role($query, ['teacher'])->where($any(function (Builder $q) use ($me, $director, $student, $parent): void {
                if ($director) {
                    $q->orWhereRaw('1 = 1');
                }

                $grades = [
                    ...($student ? array_filter([$me->school_grade_id]) : []),
                    ...($parent ? $this->childGradeIds($me) : []),
                ];

                if ($grades !== []) {
                    $q->orWhereIn('users.id', $this->teacherIdsFor($grades));
                }
            })),
            'directors' => $teacher || $parent ? $role($query, self::DIRECTOR_ROLES) : $query->whereRaw('1 = 0'),
            'students' => $role($query, ['student'])->where($any(function (Builder $q) use ($me, $teacher): void {
                if ($teacher) {
                    $q->orWhereIn('users.school_grade_id', $this->taughtGradeIds($me));
                }
            })),
            'parents' => $role($query, ['parent'])->where($any(function (Builder $q) use ($me, $teacher, $director): void {
                if ($director) {
                    $q->orWhereRaw('1 = 1');
                }

                if ($teacher) {
                    $grades = $this->taughtGradeIds($me);
                    $q->orWhereHas('children', fn (Builder $c) => $c->active()->whereIn('school_grade_id', $grades));
                }
            })),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function canTalk(User $one, User $other): bool
    {
        foreach (self::KINDS as $kind) {
            if ($this->contacts($one, $kind)->whereKey($other->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Grados de un docente: los asignados este año y los de sus proyectos publicados.
     *
     * @return array<int, int>
     */
    public function taughtGradeIds(User $teacher): array
    {
        $assigned = TeacherGradeAssignment::query()->current()->where('user_id', $teacher->id)->pluck('school_grade_id');
        $projects = Project::query()->where('created_by_user_id', $teacher->id)->where('status', 'published')->get(['cycle_id', 'school_grade_id']);
        $cycles = $projects->whereNull('school_grade_id')->pluck('cycle_id')->unique();
        $ofCycles = $cycles->isEmpty() ? collect() : SchoolGrade::query()->whereIn('cycle_id', $cycles)->pluck('id');

        return $assigned->concat($projects->pluck('school_grade_id'))->concat($ofCycles)
            ->filter()->unique()->map(fn ($id) => (int) $id)->values()->all();
    }

    /** @return array<int, int> */
    private function teacherIdsFor(array $gradeIds): array
    {
        $assigned = TeacherGradeAssignment::query()->current()->whereIn('school_grade_id', $gradeIds)->pluck('user_id');
        $cycles = SchoolGrade::query()->whereKey($gradeIds)->pluck('cycle_id')->filter();
        $creators = Project::query()->where('status', 'published')
            ->where(fn (Builder $q) => $q
                ->whereIn('school_grade_id', $gradeIds)
                ->orWhere(fn (Builder $whole) => $whole->whereNull('school_grade_id')->whereIn('cycle_id', $cycles)))
            ->pluck('created_by_user_id');

        return $assigned->concat($creators)->unique()->map(fn ($id) => (int) $id)->values()->all();
    }

    /** @return array<int, int> */
    private function childGradeIds(User $parent): array
    {
        return $parent->children()->active()->pluck('school_grade_id')->filter()->unique()->values()->all();
    }
}
