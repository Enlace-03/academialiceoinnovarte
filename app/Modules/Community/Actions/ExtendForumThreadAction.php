<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Concerns\ValidatesForumThread;
use App\Modules\Community\Events\ForumThreadUpdated;
use App\Modules\Community\Models\ForumThread;

/** Ampliar la fecha reabre un hilo cerrado a mano o por fecha. */
final class ExtendForumThreadAction
{
    use ValidatesForumThread;

    public function execute(User $actor, ForumThread $thread, string $closesOn): void
    {
        $thread->update([
            'closes_on' => $this->assertClosingDate($closesOn, $thread->kind, true),
            'closed_at' => null,
        ]);

        ForumThreadUpdated::dispatch($thread, $actor);
    }
}
