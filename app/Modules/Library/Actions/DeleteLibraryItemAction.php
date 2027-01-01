<?php

declare(strict_types=1);

namespace App\Modules\Library\Actions;

use App\Models\User;
use App\Modules\Library\Concerns\StoresLibraryFile;
use App\Modules\Library\Events\LibraryItemDeleted;
use App\Modules\Library\Models\LibraryItem;

/** La fila se conserva; el archivo se borra (el hosting es pequeño) y el espacio queda libre. */
final class DeleteLibraryItemAction
{
    use StoresLibraryFile;

    public function execute(User $actor, LibraryItem $item): void
    {
        $path = $item->file_path;

        $item->forceFill(['slot' => null, 'file_size' => 0])->save();
        $item->delete();
        $this->deleteFile($path);

        LibraryItemDeleted::dispatch($item, $actor);
    }
}
