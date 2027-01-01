<?php

declare(strict_types=1);

namespace App\Modules\Community\Events;

use App\Models\User;
use App\Modules\Community\Models\SchoolEvent;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** El evento se eliminó (borrado suave). */
final class SchoolEventDeleted
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly SchoolEvent $event, public readonly User $actor) {}
}
