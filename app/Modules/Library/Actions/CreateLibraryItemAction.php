<?php

declare(strict_types=1);

namespace App\Modules\Library\Actions;

use App\Models\User;
use App\Modules\Library\Concerns\StoresLibraryFile;
use App\Modules\Library\Events\LibraryItemCreated;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibraryUploadRules;
use Illuminate\Http\UploadedFile;

/** La autorización la hace quien llama, con LibraryItemPolicy::create(). */
final class CreateLibraryItemAction
{
    use StoresLibraryFile;

    public function execute(User $author, array $data, ?UploadedFile $file = null): LibraryItem
    {
        $type = $data['type'];
        $isStudent = $author->hasRole('student');
        $stored = $file !== null && LibraryUploadRules::usesFile($type) ? $this->storeFile($type, $file) : [];

        $item = $this->savingFile($stored, fn (): LibraryItem => LibraryItem::create(
            $this->attributes($data) + $stored + [
                'type' => $type,
                'section' => $isStudent ? 'general' : $this->personalSection($data['section'] ?? null),
                'created_by_user_id' => $author->id,
                'author_kind' => match (true) {
                    $isStudent => 'estudiante',
                    $author->checkPermissionTo('library.official.manage') => 'institucion',
                    default => 'docente',
                },
                'status' => $isStudent ? LibraryItem::IN_REVIEW : LibraryItem::PUBLISHED,
            ]
        ));

        LibraryItemCreated::dispatch($item, $author);

        return $item;
    }
}
