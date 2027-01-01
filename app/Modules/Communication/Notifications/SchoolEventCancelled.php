<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

final class SchoolEventCancelled extends SchoolEventNotification
{
    protected function type(): string
    {
        return 'school_event_cancelled';
    }

    /** El evento ya no existe: lleva al calendario. */
    protected function actionUrl(): string
    {
        return route('portal.calendar');
    }
}
