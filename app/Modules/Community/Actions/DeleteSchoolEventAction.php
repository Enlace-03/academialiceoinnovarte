<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Events\SchoolEventDeleted;
use App\Modules\Community\Models\SchoolEvent;

/** Borrado suave: la fila y el archivo se conservan. */
final class DeleteSchoolEventAction
{
    public function execute(User $actor, SchoolEvent $event): void
    {
        $event->delete();

        SchoolEventDeleted::dispatch($event, $actor);
    }
}
