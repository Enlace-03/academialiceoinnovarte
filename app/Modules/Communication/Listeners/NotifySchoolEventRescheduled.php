<?php

declare(strict_types=1);

namespace App\Modules\Communication\Listeners;

use App\Modules\Community\Events\SchoolEventRescheduled;
use App\Modules\Communication\Actions\NotifySchoolEventRecipientsAction;
use App\Modules\Communication\Notifications\SchoolEventMoved;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

final class NotifySchoolEventRescheduled implements ShouldQueueAfterCommit
{
    public function handle(SchoolEventRescheduled $event): void
    {
        if ($event->event->trashed() || $event->hadEnded) {
            return;
        }

        app(NotifySchoolEventRecipientsAction::class)->execute(new SchoolEventMoved($event->event), $event->actor, true);
    }
}
