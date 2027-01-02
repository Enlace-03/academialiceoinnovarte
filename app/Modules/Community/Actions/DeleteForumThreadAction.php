<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Events\ForumThreadDeleted;
use App\Modules\Community\Models\ForumThread;

/** Borrado suave: el hilo, sus respuestas y sus archivos se conservan. */
final class DeleteForumThreadAction
{
    public function execute(User $actor, ForumThread $thread): void
    {
        $thread->delete();

        ForumThreadDeleted::dispatch($thread, $actor);
    }
}
