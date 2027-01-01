<?php

declare(strict_types=1);

namespace App\Modules\Library\Policies;

use App\Models\User;
use App\Modules\Library\Models\LibraryItem;

/**
 * Lo oficial (espacios fijos y documentos del colegio) lo administra quien tiene
 * library.official.manage. El resto solo lo edita su autor. LibraryItem::visibleTo()
 * es la misma regla de view().
 */
class LibraryItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('student') || $user->hasRole('parent') || $user->checkPermissionTo('library.upload');
    }

    public function view(User $user, LibraryItem $item): bool
    {
        if ($item->trashed()) {
            return false;
        }

        if ($item->created_by_user_id === $user->id || $this->manageOfficial($user)) {
            return true;
        }

        if ($item->author_kind === 'estudiante' && $user->checkPermissionTo('library.review')) {
            return true;
        }

        if (! $item->isPublished()) {
            return false;
        }

        return ($user->hasRole('teacher') && $item->for_teachers)
            || ($item->section !== 'meta' && $user->hasRole('student') && $item->for_students)
            || ($item->section !== 'meta' && $user->hasRole('parent') && $item->for_families);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('library.upload') || $user->hasRole('student');
    }

    public function manageOfficial(User $user): bool
    {
        return $user->checkPermissionTo('library.official.manage');
    }

    public function update(User $user, LibraryItem $item): bool
    {
        return $item->isOfficial()
            ? $this->manageOfficial($user)
            : $this->create($user) && $item->created_by_user_id === $user->id;
    }

    public function delete(User $user, LibraryItem $item): bool
    {
        return $item->isOfficial()
            ? $this->manageOfficial($user)
            : ($this->create($user) && $item->created_by_user_id === $user->id) || $user->checkPermissionTo('library.delete.all');
    }

    public function review(User $user, LibraryItem $item): bool
    {
        return $user->checkPermissionTo('library.review')
            && $item->author_kind === 'estudiante'
            && $item->status === LibraryItem::IN_REVIEW;
    }
}
