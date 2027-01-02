<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Communication\Notifications\StaffPostFamilyMail;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\StaffPostAudience;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * La autorización la hace quien llama, con StaffPostPolicy::cancel(). Si la
 * reunión no ha pasado, su evento se elimina y eso avisa a los docentes.
 */
final class CancelStaffMeetingAction
{
    public function execute(User $actor, StaffPost $post): void
    {
        $pending = $post->meeting_date->toDateString() >= SchoolClock::today()->toDateString();

        DB::transaction(function () use ($actor, $post): void {
            $post->update(['cancelled_at' => now()]);

            $event = $post->schoolEvent;

            if ($event !== null && ! $event->trashed() && $post->meeting_date->toDateString() >= SchoolClock::today()->toDateString()) {
                app(DeleteSchoolEventAction::class)->execute($actor, $event);
            }
        });

        if ($pending) {
            Notification::send(StaffPostAudience::parents($post)->whereKeyNot($actor->id)->get(), new StaffPostFamilyMail($post, 'cancelled'));
        }
    }
}
