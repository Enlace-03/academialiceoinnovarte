<?php

declare(strict_types=1);

namespace App\Modules\Library\Policies;

use App\Models\User;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Support\ProjectVisibility;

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

        // La guía de un proyecto se abre desde él, aunque no sea para estudiantes
        // ni familias en la biblioteca (scopeVisibleTo no la lista).
        if ($item->isPdf() && $this->isGuideOfVisibleProject($user, $item)) {
            return true;
        }

        return ($user->hasRole('teacher') && $item->for_teachers)
            || ($item->section !== 'meta' && $user->hasRole('student') && $item->for_students)
            || ($item->section !== 'meta' && $user->hasRole('parent') && $item->for_families);
    }

    private function isGuideOfVisibleProject(User $user, LibraryItem $item): bool
    {
        if (! $user->hasRole(['student', 'parent'])) {
            return false;
        }

        return Project::query()->where('guide_item_id', $item->id)->where('status', 'published')->get()
            ->contains(fn (Project $project): bool => ProjectVisibility::allows($user, $project));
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
