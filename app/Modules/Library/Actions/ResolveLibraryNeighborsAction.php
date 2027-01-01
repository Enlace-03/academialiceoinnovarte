<?php

declare(strict_types=1);

namespace App\Modules\Library\Actions;

use App\Models\User;
use App\Modules\Library\Models\LibraryItem;

/** Anterior y siguiente del mismo tipo, en el orden de la lista. */
final class ResolveLibraryNeighborsAction
{
    public function __construct(private readonly ListLibraryItemsAction $list) {}

    /** @return array{previous: ?string, next: ?string} uuids */
    public function execute(User $user, LibraryItem $item): array
    {
        $uuids = $this->list->query($user, ['type' => $item->type])->pluck('uuid')->values();
        $position = $uuids->search($item->uuid);

        return [
            'previous' => $position === false || $position === 0 ? null : $uuids[$position - 1],
            'next' => $position === false ? null : $uuids->get($position + 1),
        ];
    }
}
