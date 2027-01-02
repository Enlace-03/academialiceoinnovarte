<?php

declare(strict_types=1);

namespace App\Modules\Communication\Listeners;

use App\Modules\Communication\Notifications\StaffPostAnnounced;
use App\Modules\Communication\Notifications\StaffPostFamilyMail;
use App\Modules\Community\Events\StaffPostPublished;
use App\Modules\Community\Support\StaffPostAudience;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Support\Facades\Notification;

/**
 * Avisa a los destinatarios de una publicación nueva: campanita (de las
 * reuniones avisa el calendario) y correo a los acudientes. Con onlyUserIds,
 * solo a quienes entraron al cambiar los destinatarios.
 */
final class NotifyTeachersOfStaffPost implements ShouldQueueAfterCommit
{
    public function handle(StaffPostPublished $event): void
    {
        $post = $event->post;

        if ($post->trashed()) {
            return;
        }

        $only = fn ($query) => $event->onlyUserIds === null ? $query : $query->whereKey($event->onlyUserIds);

        // De una reunión nueva avisa el calendario; a quien entra después, este aviso.
        if (! $post->isMeeting() || $event->onlyUserIds !== null) {
            Notification::send($only(StaffPostAudience::recipients($post))->whereKeyNot($event->actor->id)->get(), new StaffPostAnnounced($post));
        }

        Notification::send($only(StaffPostAudience::parents($post))->whereKeyNot($event->actor->id)->get(), new StaffPostFamilyMail($post));
    }
}
