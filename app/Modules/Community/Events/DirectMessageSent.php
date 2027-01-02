<?php

declare(strict_types=1);

namespace App\Modules\Community\Events;

use App\Modules\Community\Models\DirectMessage;
use Illuminate\Foundation\Events\Dispatchable;

final class DirectMessageSent
{
    use Dispatchable;

    public function __construct(public readonly DirectMessage $message) {}
}
