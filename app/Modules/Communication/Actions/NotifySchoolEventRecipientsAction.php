<?php

declare(strict_types=1);

namespace App\Modules\Communication\Actions;

use App\Models\User;
use App\Modules\Communication\Notifications\SchoolEventNotification;
use Illuminate\Support\Facades\Notification;

/** Envía un aviso de evento por bloques. */
final class NotifySchoolEventRecipientsAction
{
    public function execute(SchoolEventNotification $notification, ?User $actor = null, bool $includeAuthor = false): void
    {
        app(ResolveSchoolEventRecipientsAction::class)
            ->execute($notification->event, $actor, $includeAuthor)
            ->chunkById(200, fn ($users) => Notification::send($users, $notification));
    }
}
