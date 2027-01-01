<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Community\Support\SchoolEventPresentation;

/** Puntos de eventos del mes actual para el mini calendario: 'Y-m-d' => [['class', 'text']]. */
final class ResolveMonthEventMarksAction
{
    public function execute(User $user, ?string $roleKey): array
    {
        $first = SchoolEvent::today()->startOfMonth();
        $last = $first->endOfMonth();
        $types = SchoolEventPresentation::for($roleKey);
        $marks = [];

        foreach (app(ListSchoolEventsAction::class)->execute($user, $first, $last) as $event) {
            $from = max($event->start_date->toDateString(), $first->toDateString());
            $to = min($event->end_date->toDateString(), $last->toDateString());

            for ($day = $first->setDateFrom($from); $day->toDateString() <= $to; $day = $day->addDay()) {
                $class = $types[$event->type]['dot'];
                $marks[$day->toDateString()][$class] = ['class' => $class, 'text' => 'tiene evento'];
            }
        }

        return array_map('array_values', $marks);
    }
}
