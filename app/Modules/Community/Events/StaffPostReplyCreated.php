<?php

declare(strict_types=1);

namespace App\Modules\Community\Events;

use App\Modules\Community\Models\StaffPostReply;
use Illuminate\Foundation\Events\Dispatchable;

final class StaffPostReplyCreated
{
    use Dispatchable;

    public function __construct(public readonly StaffPostReply $reply) {}
}
