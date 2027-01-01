<?php

declare(strict_types=1);

namespace App\Modules\Library\Actions;

use App\Models\User;
use App\Modules\Library\Concerns\StoresLibraryFile;
use App\Modules\Library\Events\LibraryItemUpdated;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibraryUploadRules;
use Illuminate\Http\UploadedFile;

/**
 * El tipo no cambia. Lo de un estudiante vuelve a revisión: si no, se podría
 * aprobar un archivo y cambiarlo después.
 */
final class UpdateLibraryItemAction
{
    use StoresLibraryFile;

    public function execute(User $actor, LibraryItem $item, array $data, ?UploadedFile $file = null): LibraryItem
    {
        $stored = $file !== null && LibraryUploadRules::usesFile($item->type) ? $this->storeFile($item->type, $file, $item->file_size) : [];
        $previous = $item->file_path;

        $this->savingFile($stored, function () use ($item, $data, $stored): void {
            $values = $this->attributes($data) + $stored;

            if (! $item->isOfficial()) {
                $values['section'] = $item->author_kind === 'estudiante' ? 'general' : $this->personalSection($data['section'] ?? $item->section);
            }

            if ($item->author_kind === 'estudiante') {
                $values += ['status' => LibraryItem::IN_REVIEW, 'review_note' => null, 'reviewed_by_user_id' => null, 'reviewed_at' => null];
            }

            $item->update($values);
        });

        if ($stored !== []) {
            $this->deleteFile($previous);
        }

        LibraryItemUpdated::dispatch($item, $actor);

        return $item;
    }
}
