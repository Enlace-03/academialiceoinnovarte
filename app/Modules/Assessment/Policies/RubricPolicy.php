<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Policies;

use App\Models\User;
use App\Modules\Assessment\Models\Rubric;

/**
 * Banco de rúbricas reutilizable: ver y crear con rubrics.manage; cambiar o
 * eliminar, solo el autor o quien tenga rubrics.update.all.
 */
class RubricPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('rubrics.manage');
    }

    public function view(User $user, Rubric $rubric): bool
    {
        return $user->hasPermissionTo('rubrics.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('rubrics.manage');
    }

    public function update(User $user, Rubric $rubric): bool
    {
        return $this->owns($user, $rubric);
    }

    public function delete(User $user, Rubric $rubric): bool
    {
        return $this->owns($user, $rubric);
    }

    /** El autor, o quien tenga el permiso; una rúbrica sin autor, solo este. */
    private function owns(User $user, Rubric $rubric): bool
    {
        return $user->hasPermissionTo('rubrics.manage')
            && ($rubric->created_by_user_id === $user->id || $user->hasPermissionTo('rubrics.update.all'));
    }
}
