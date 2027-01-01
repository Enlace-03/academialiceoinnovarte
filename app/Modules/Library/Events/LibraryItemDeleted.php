<?php

declare(strict_types=1);

namespace App\Modules\Library\Events;

use App\Models\User;
use App\Modules\Library\Models\LibraryItem;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Un recurso eliminado. */
final class LibraryItemDeleted
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly LibraryItem $item, public readonly User $actor) {}
}
