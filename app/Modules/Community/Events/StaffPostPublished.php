<?php

declare(strict_types=1);

namespace App\Modules\Community\Events;

use App\Models\User;
use App\Modules\Community\Models\StaffPost;
use Illuminate\Foundation\Events\Dispatchable;

final class StaffPostPublished
{
    use Dispatchable;

    public function __construct(public readonly StaffPost $post, public readonly User $actor) {}
}
