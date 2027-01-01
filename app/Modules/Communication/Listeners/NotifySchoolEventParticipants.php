<?php

declare(strict_types=1);

namespace App\Modules\Communication\Listeners;

use App\Modules\Community\Events\SchoolEventCreated;
use App\Modules\Communication\Actions\NotifySchoolEventRecipientsAction;
use App\Modules\Communication\Notifications\SchoolEventAnnounced;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

final class NotifySchoolEventParticipants implements ShouldQueueAfterCommit
{
    public function handle(SchoolEventCreated $event): void
    {
        if ($event->event->trashed()) {
            return;
        }

        app(NotifySchoolEventRecipientsAction::class)->execute(new SchoolEventAnnounced($event->event), $event->actor, false);
    }
}
