<?php

declare(strict_types=1);

namespace App\Modules\Library\Actions;

use App\Models\User;
use App\Modules\Library\Models\LibraryItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filtros: type, from (institucion|docente|estudiante|mios), q, section.
 * Lo pendiente de otros no aparece aquí: va en "Por revisar".
 */
final class ListLibraryItemsAction
{
    public const PER_PAGE = 12;

    public function execute(User $user, array $filters = [], int $perPage = self::PER_PAGE): LengthAwarePaginator
    {
        return $this->query($user, $filters)->with('createdBy.schoolGrade')->paginate($perPage, ['*'], 'pagina', 1);
    }

    public function query(User $user, array $filters = []): Builder
    {
        $query = LibraryItem::query()
            ->visibleTo($user)
            ->where(fn (Builder $q) => $q->where('status', LibraryItem::PUBLISHED)->orWhere('created_by_user_id', $user->id))
            ->when($filters['type'] ?? null, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($filters['section'] ?? null, fn (Builder $q, string $section) => $q->where('section', $section)->whereNull('slot'))
            ->latest()
            ->latest('id');

        match ($filters['from'] ?? null) {
            'institucion', 'docente', 'estudiante' => $query->where('author_kind', $filters['from']),
            'mios' => $query->where('created_by_user_id', $user->id),
            default => null,
        };

        if (filled($filters['q'] ?? null)) {
            $like = '%'.addcslashes(trim($filters['q']), '\\%_').'%';
            $query->where(fn (Builder $q) => $q->where('title', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('performer', 'like', $like));
        }

        return $query;
    }
}
