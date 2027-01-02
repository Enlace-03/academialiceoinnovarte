<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

use App\Models\User;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\Group;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Support\AcademicYear;
use Illuminate\Database\Eloquent\Collection;

/**
 * Los chats de grupo: uno por ciclo (Group) y uno por grado (SchoolGrade).
 * Cualquiera se apaga en config('innovartec.chat_groups') sin borrar nada.
 */
final class GroupChats
{
    public static function enabled(Group|SchoolGrade|string $room): bool
    {
        $kind = is_string($room) ? $room : ($room instanceof Group ? 'cycle' : 'grade');

        return in_array($kind, config('innovartec.chat_groups', []), true);
    }

    public static function moderates(User $user): bool
    {
        return $user->checkPermissionTo('chat.moderate');
    }

    public static function canRead(User $user, Group|SchoolGrade $room): bool
    {
        return self::enabled($room) && ($user->is_active && (self::isMember($user, $room) || self::moderates($user)));
    }

    public static function canWrite(User $user, Group|SchoolGrade $room): bool
    {
        return self::enabled($room) && $user->is_active && self::isMember($user, $room);
    }

    /** El estudiante en los suyos; el docente en los grados que tiene este año y en sus ciclos. */
    public static function isMember(User $user, Group|SchoolGrade $room): bool
    {
        if ($user->hasRole('student')) {
            return $room->id === ($room instanceof Group ? $user->group_id : $user->school_grade_id);
        }

        if (! $user->hasRole('teacher')) {
            return false;
        }

        $grades = self::assignedGradeIds($user);

        return $room instanceof Group
            ? SchoolGrade::query()->whereKey($grades)->where('cycle_id', $room->cycle_id)->exists()
            : in_array($room->id, $grades, true);
    }

    /**
     * Los chats que aparecen en la lista. Quien modera ve todos.
     *
     * @return array{grade: Collection, cycle: Collection}
     */
    public static function rooms(User $user): array
    {
        $groups = Group::query()->where('year', AcademicYear::current())->with('cycle');
        $grades = SchoolGrade::query()->where('is_active', true)->with('cycle')->orderBy('level');

        if ($user->hasRole('student')) {
            $groups->whereKey($user->group_id ?? 0);
            $grades->whereKey($user->school_grade_id ?? 0);
        } elseif (! self::moderates($user)) {
            $assigned = $user->hasRole('teacher') ? self::assignedGradeIds($user) : [];
            $groups->whereIn('cycle_id', SchoolGrade::query()->whereKey($assigned)->select('cycle_id'));
            $grades->whereKey($assigned);
        }

        return [
            'grade' => self::enabled('grade') ? $grades->get() : new Collection(),
            'cycle' => self::enabled('cycle') ? $groups->get() : new Collection(),
        ];
    }

    /** @return array<int, int> */
    private static function assignedGradeIds(User $teacher): array
    {
        return TeacherGradeAssignment::query()->current()->where('user_id', $teacher->id)
            ->pluck('school_grade_id')->map(fn ($id) => (int) $id)->all();
    }
}
