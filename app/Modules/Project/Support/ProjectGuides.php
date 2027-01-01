<?php

declare(strict_types=1);

namespace App\Modules\Project\Support;

use App\Modules\Institution\Models\Cycle;
use App\Modules\Library\Models\LibraryItem;
use Illuminate\Support\Collection;

/** PDF de la institución que pueden ser guía de un proyecto según su tipo y ciclo. */
final class ProjectGuides
{
    public static function options(string $type, ?Cycle $cycle): Collection
    {
        $prefix = match (true) {
            $type === 'catedra' => 'catedra:',
            $cycle !== null => "{$type}:{$cycle->order}:",
            default => null,
        };

        if ($prefix === null) {
            return collect();
        }

        return LibraryItem::query()
            ->where('slot', 'like', $prefix.'%')
            ->where('status', LibraryItem::PUBLISHED)
            ->where('mime_type', 'application/pdf')
            ->whereNotNull('file_path')
            ->orderBy('slot')
            ->get();
    }
}
