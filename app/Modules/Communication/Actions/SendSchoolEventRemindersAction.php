<?php

declare(strict_types=1);

namespace App\Modules\Communication\Actions;

use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Communication\Notifications\SchoolEventReminder;

/** Recordatorio dos días antes de que empiece el evento, una sola vez. */
final class SendSchoolEventRemindersAction
{
    public function execute(): int
    {
        $events = SchoolEvent::query()
            ->where('start_date', SchoolEvent::today()->addDays(2)->toDateString())
            ->whereNull('reminded_at')
            ->get();

        foreach ($events as $event) {
            app(NotifySchoolEventRecipientsAction::class)->execute(new SchoolEventReminder($event));
            $event->update(['reminded_at' => now()]);
        }

        return $events->count();
    }
}
