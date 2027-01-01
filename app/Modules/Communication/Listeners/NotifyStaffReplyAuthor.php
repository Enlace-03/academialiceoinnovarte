<?php

declare(strict_types=1);

namespace App\Modules\Communication\Listeners;

use App\Modules\Communication\Notifications\StaffReplyReceived;
use App\Modules\Community\Events\StaffPostReplyCreated;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Support\Facades\Gate;

final class NotifyStaffReplyAuthor implements ShouldQueueAfterCommit
{
    public function handle(StaffPostReplyCreated $event): void
    {
        $reply = $event->reply;

        if ($reply->parent_reply_id === null || $reply->is_hidden || $reply->post === null) {
            return;
        }

        $author = $reply->post->replies()->find($reply->parent_reply_id)?->user;

        if ($author === null || $author->id === $reply->user_id || ! Gate::forUser($author)->check('view', $reply->post)) {
            return;
        }

        $author->notify(new StaffReplyReceived($reply));
    }
}
