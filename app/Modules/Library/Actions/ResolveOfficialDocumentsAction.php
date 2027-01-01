<?php

declare(strict_types=1);

namespace App\Modules\Library\Actions;

use App\Models\User;
use App\Modules\Library\Models\LibraryItem;
use Illuminate\Support\Facades\Gate;

/**
 * Documentos institucionales y pedagógicos: los espacios con nombre (con o sin
 * PDF) y los demás subidos a la sección. Los espacios vacíos solo los ve quien
 * puede llenarlos.
 */
final class ResolveOfficialDocumentsAction
{
    /** @return array<string, array<int, array{slot: ?string, title: string, description: ?string, item: ?LibraryItem}>> */
    public function execute(User $user): array
    {
        $manages = Gate::forUser($user)->allows('manageOfficial', LibraryItem::class);
        $items = LibraryItem::query()->visibleTo($user)->whereIn('section', LibraryItem::OFFICIAL_SECTIONS)->orderBy('title')->get();
        $result = ['institucional' => [], 'pedagogico' => []];

        foreach (config('library.slots') as $slot => $info) {
            $item = $items->firstWhere('slot', $slot);

            if ($item !== null || $manages) {
                $result[$info['section']][] = ['slot' => $slot, 'title' => $item->title ?? $info['title'], 'description' => $item->description ?? $info['description'], 'item' => $item];
            }
        }

        foreach ($items->whereNull('slot') as $item) {
            $result[$item->section][] = ['slot' => null, 'title' => $item->title, 'description' => $item->description, 'item' => $item];
        }

        return $result;
    }
}
