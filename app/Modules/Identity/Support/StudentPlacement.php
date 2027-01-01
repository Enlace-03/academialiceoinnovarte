<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

use App\Modules\Institution\Models\Group;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Support\AcademicYear;

/** El grupo se asigna solo si el ciclo del grado tiene exactamente uno este año. */
final class StudentPlacement
{
    public static function groupFor(SchoolGrade $grade): ?int
    {
        $groups = Group::query()->where('cycle_id', $grade->cycle_id)->where('year', AcademicYear::current())->limit(2)->pluck('id');

        return $groups->count() === 1 ? (int) $groups->first() : null;
    }
}
