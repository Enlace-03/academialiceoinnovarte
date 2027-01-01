<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

final class SchoolEventReminder extends SchoolEventNotification
{
    protected function type(): string
    {
        return 'school_event_reminder';
    }
}
