<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Models\Observation;
use App\Modules\Assessment\Support\AgendaNoteTypes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Las notas enviadas que una persona puede ver, con sus filtros. */
final class ListAgendaNotesAction
{
    /**
     * @param  array{student?: string, grade?: string, type?: string, teacher?: string, month?: string}  $filters
     * @param  ?User  $child  El hijo elegido, cuando mira un acudiente.
     */
    public function execute(User $viewer, array $filters = [], ?User $child = null): Builder
    {
        $query = $this->visible($viewer, $child);

        if (($filters['student'] ?? '') !== '') {
            $query->whereHas('student', fn (Builder $q) => $q->where('uuid', $filters['student']));
        }

        if (($filters['teacher'] ?? '') !== '') {
            $query->whereHas('teacher', fn (Builder $q) => $q->where('uuid', $filters['teacher']));
        }

        if (ctype_digit((string) ($filters['grade'] ?? ''))) {
            $query->where('school_grade_id', (int) $filters['grade']);
        }

        if (($filters['type'] ?? '') !== '') {
            $query->where('type', $filters['type']);
        }

        if (preg_match('/^\d{4}-\d{2}$/', (string) ($filters['month'] ?? '')) === 1) {
            // El mes es el de Colombia; lo guardado está en UTC.
            $start = Carbon::createFromFormat('Y-m-d', $filters['month'].'-01', config('innovartec.timezone'))->startOfMonth();
            $query->whereBetween('shared_at', [$start->copy()->utc(), $start->copy()->endOfMonth()->utc()]);
        }

        return $query->orderByDesc('shared_at')->orderByDesc('id');
    }

    /** Cuántas notas le faltan por leer, o por confirmar, a un estudiante o acudiente. */
    public function pending(User $viewer, ?User $child = null): int
    {
        $mine = fn (Builder $q) => $q->where('user_id', $viewer->id);

        return $this->visible($viewer, $child)
            ->where(fn (Builder $q) => $q
                ->whereDoesntHave('reads', $mine)
                ->orWhere(fn (Builder $call) => $call->where('type', AgendaNoteTypes::CALL)
                    ->whereDoesntHave('reads', fn (Builder $r) => $mine($r)->whereNotNull('confirmed_at'))))
            ->count();
    }

    public function visible(User $viewer, ?User $child = null): Builder
    {
        $query = Observation::query()->shared();

        if ($viewer->hasRole('student')) {
            return $query->where('student_id', $viewer->id);
        }

        if ($viewer->hasRole('parent')) {
            $ids = $viewer->children()->active()->pluck('users.id');

            return $query->whereIn('student_id', $child === null ? $ids : $ids->intersect([$child->id]));
        }

        if ($viewer->checkPermissionTo('observations.view.all') || $viewer->checkPermissionTo('observations.write.all')) {
            return $query;
        }

        return $viewer->checkPermissionTo('observations.write.own')
            ? $query->where('teacher_id', $viewer->id)
            : $query->whereRaw('1 = 0');
    }
}
