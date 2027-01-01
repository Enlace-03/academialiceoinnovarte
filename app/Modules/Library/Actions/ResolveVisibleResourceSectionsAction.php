<?php

declare(strict_types=1);

namespace App\Modules\Library\Actions;

use App\Models\User;
use App\Modules\Library\Models\LibraryItem;
use Illuminate\Support\Facades\Gate;

/** Qué tarjetas de "Recursos pedagógicos" tienen sentido para una persona. */
final class ResolveVisibleResourceSectionsAction
{
    public const SECTIONS = [
        'abp' => ['section' => 'abp', 'label' => 'ABP'],
        'talleres' => ['section' => 'taller', 'label' => 'Talleres de tiempo libre'],
        'catedra' => ['section' => 'catedra', 'label' => 'Cátedra de desarrollo'],
    ];

    /** @return array<string, string> ruta => nombre */
    public function execute(User $user): array
    {
        $all = Gate::forUser($user)->allows('manageOfficial', LibraryItem::class);
        $found = $all ? [] : LibraryItem::query()->visibleTo($user)->where('status', LibraryItem::PUBLISHED)
            ->whereIn('section', ['abp', 'taller', 'catedra'])->distinct()->pluck('section')->all();

        return collect(self::SECTIONS)
            ->filter(fn (array $info) => $all || in_array($info['section'], $found, true))
            ->map(fn (array $info) => $info['label'])->all();
    }
}
