<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Support\Facades\DB;

/**
 * La autorización la hace quien llama, con StaffPostPolicy::delete(). Borrado
 * suave: las respuestas y los archivos se conservan.
 */
final class DeleteStaffPostAction
{
    public function execute(User $actor, StaffPost $post): void
    {
        DB::transaction(function () use ($actor, $post): void {
            $event = $post->schoolEvent;

            $post->delete();

            if ($event !== null && ! $event->trashed() && $post->meeting_date?->toDateString() >= SchoolClock::today()->toDateString()) {
                app(DeleteSchoolEventAction::class)->execute($actor, $event);
            }
        });
    }
}
