<?php

declare(strict_types=1);

namespace App\Modules\Communication\Listeners;

use App\Models\User;
use App\Modules\Communication\Notifications\StaffPostAnnounced;
use App\Modules\Community\Events\StaffPostPublished;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Support\Facades\Notification;

/** De las reuniones avisa el calendario, no esto: un solo aviso por cada cosa. */
final class NotifyTeachersOfStaffPost implements ShouldQueueAfterCommit
{
    public function handle(StaffPostPublished $event): void
    {
        if ($event->post->trashed() || $event->post->isMeeting()) {
            return;
        }

        Notification::send(
            User::role('teacher')->where('is_active', true)->whereKeyNot($event->actor->id)->get(),
            new StaffPostAnnounced($event->post),
        );
    }
}
