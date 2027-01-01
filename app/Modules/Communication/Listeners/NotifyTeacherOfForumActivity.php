<?php

declare(strict_types=1);

namespace App\Modules\Communication\Listeners;

use App\Models\User;
use App\Modules\Communication\Notifications\ForumActivity;
use App\Modules\Communication\Support\FormatsStudentLabel;
use App\Modules\Community\Events\ForumPostCreated;

/**
 * Campanita para quien abrió el foro y para quien tiene autoridad sobre el
 * proyecto, si son personal y no quien escribió. En las mesas no: serían
 * decenas. Una sola sin leer por foro.
 */
final class NotifyTeacherOfForumActivity
{
    use FormatsStudentLabel;

    public function handle(ForumPostCreated $event): void
    {
        $post = $event->post;
        $thread = $post->thread;

        if ($thread === null || $thread->isTable()) {
            return;
        }

        collect([$thread->creator, $thread->project?->createdBy])
            ->filter()
            ->unique('id')
            ->filter(fn (User $user): bool => $user->isStaff() && $user->id !== $post->user_id)
            ->reject(fn (User $user): bool => $user->unreadNotifications()
                ->where('data->type', 'forum_activity')
                ->where('data->forum_thread_id', $thread->id)
                ->exists())
            ->each(fn (User $user) => $user->notify(new ForumActivity($thread, $this->studentLabel($post->user))));
    }
}
