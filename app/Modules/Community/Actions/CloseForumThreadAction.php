<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Events\ForumThreadClosed;
use App\Modules\Community\Models\ForumThread;

final class CloseForumThreadAction
{
    public function execute(User $actor, ForumThread $thread): void
    {
        $thread->update(['closed_at' => now()]);

        ForumThreadClosed::dispatch($thread, $actor);
    }
}
