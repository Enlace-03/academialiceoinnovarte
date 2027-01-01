<?php

declare(strict_types=1);

namespace App\Modules\Project\Support;

use App\Modules\Project\Models\Project;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Support\Carbon;

/** Estado de un proyecto para el personal. */
final class ProjectState
{
    /** @return array{tone: string, label: string} */
    public static function of(Project $project): array
    {
        if ($project->status !== 'published') {
            return ['tone' => 'gray', 'label' => 'Borrador'];
        }

        if ($project->isClosed()) {
            return ['tone' => 'gray', 'label' => 'Cerrado'];
        }

        if ($project->closes_on === null) {
            return ['tone' => 'green', 'label' => 'Abierto'];
        }

        $days = (int) Carbon::parse(SchoolClock::today()->toDateString())->diffInDays(Carbon::parse($project->closes_on->toDateString()));

        return match (true) {
            $days === 0 => ['tone' => 'orange', 'label' => 'Cierra hoy'],
            $days <= 3 => ['tone' => 'yellow', 'label' => 'Cierra en '.$days.($days === 1 ? ' día' : ' días')],
            default => ['tone' => 'green', 'label' => 'Abierto'],
        };
    }
}
