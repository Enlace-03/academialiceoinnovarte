<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

final class SchoolEventMoved extends SchoolEventNotification
{
    protected function type(): string
    {
        return 'school_event_updated';
    }
}
