<?php

declare(strict_types=1);

namespace App\Modules\Community\Events;

use App\Models\User;
use App\Modules\Community\Models\SchoolEvent;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Cambió alguna fecha u hora. $hadEnded: ya había terminado antes del cambio. */
final class SchoolEventRescheduled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly SchoolEvent $event,
        public readonly User $actor,
        public readonly bool $hadEnded,
    ) {}
}
