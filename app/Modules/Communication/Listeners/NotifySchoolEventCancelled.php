<?php

declare(strict_types=1);

namespace App\Modules\Communication\Listeners;

use App\Modules\Community\Events\SchoolEventDeleted;
use App\Modules\Communication\Actions\NotifySchoolEventRecipientsAction;
use App\Modules\Communication\Notifications\SchoolEventCancelled;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

final class NotifySchoolEventCancelled implements ShouldQueueAfterCommit
{
    public function handle(SchoolEventDeleted $event): void
    {
        if ($event->event->hasEnded()) {
            return;
        }

        app(NotifySchoolEventRecipientsAction::class)->execute(new SchoolEventCancelled($event->event), $event->actor, true);
    }
}
