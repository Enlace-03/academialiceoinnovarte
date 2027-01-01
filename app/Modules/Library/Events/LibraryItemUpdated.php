<?php

declare(strict_types=1);

namespace App\Modules\Library\Events;

use App\Models\User;
use App\Modules\Library\Models\LibraryItem;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Un recurso editado o reemplazado. */
final class LibraryItemUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly LibraryItem $item, public readonly User $actor) {}
}
