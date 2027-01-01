<?php

declare(strict_types=1);

namespace App\Modules\Community\Events;

use App\Models\User;
use App\Modules\Community\Models\ForumThread;
use Illuminate\Foundation\Events\Dispatchable;

final class ForumThreadDeleted
{
    use Dispatchable;

    public function __construct(public readonly ForumThread $thread, public readonly User $actor) {}
}
