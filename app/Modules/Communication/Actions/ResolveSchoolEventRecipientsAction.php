<?php

declare(strict_types=1);

namespace App\Modules\Communication\Actions;

use App\Models\User;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Community\Support\StaffPostAudience;
use Illuminate\Database\Eloquent\Builder;

/**
 * Usuarios activos a los que va dirigido el evento. Los grados limitan a
 * estudiantes y familias, no a docentes.
 */
final class ResolveSchoolEventRecipientsAction
{
    public function execute(SchoolEvent $event, ?User $actor = null, bool $includeAuthor = false): Builder
    {
        $post = $event->meetingPost()->first();

        if ($post !== null) {
            return StaffPostAudience::recipients($post)
                ->when($actor, fn (Builder $q) => $q->whereKeyNot($actor->id));
        }

        $grades = $event->grades()->pluck('school_grades.id')->all();
        $role = fn (Builder $q, string $name) => $q->whereHas('roles', fn (Builder $r) => $r->where('name', $name));

        return User::query()
            ->where('is_active', true)
            ->when($actor, fn (Builder $q) => $q->whereKeyNot($actor->id))
            ->where(function (Builder $any) use ($event, $grades, $role, $includeAuthor): void {
                $any->whereRaw('1 = 0');

                if ($event->for_teachers) {
                    $any->orWhere(fn (Builder $q) => $role($q, 'teacher'));
                }

                if ($event->for_families) {
                    $any->orWhere(fn (Builder $q) => $role($q, 'parent')->when(
                        $grades !== [],
                        fn (Builder $p) => $p->whereHas('children', fn (Builder $c) => $c->active()->whereIn('school_grade_id', $grades)),
                    ));
                }

                if ($event->for_students) {
                    $any->orWhere(fn (Builder $q) => $role($q, 'student')->when(
                        $grades !== [],
                        fn (Builder $s) => $s->whereIn('school_grade_id', $grades),
                    ));
                }

                if ($includeAuthor && $event->created_by_user_id !== null) {
                    $any->orWhereKey($event->created_by_user_id);
                }
            });
    }
}
