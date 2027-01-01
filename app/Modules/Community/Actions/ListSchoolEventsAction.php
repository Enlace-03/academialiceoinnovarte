<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Models\SchoolEvent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/** Eventos visibles para el usuario que se cruzan con el rango de fechas. */
final class ListSchoolEventsAction
{
    public function execute(User $user, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return SchoolEvent::query()
            ->visibleTo($user)
            ->where('start_date', '<=', $to->toDateString())
            ->where('end_date', '>=', $from->toDateString())
            ->with('grades.cycle.schoolGrades')
            ->orderBy('start_date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();
    }
}
