<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

use App\Models\User;

/** Quién entra a Foros y Mesas: estudiantes, docentes y directivos. */
final class CommunityAccess
{
    public static function allows(User $user): bool
    {
        return $user->hasRole('student')
            || $user->hasRole('teacher')
            || $user->hasRole('super_admin')
            || $user->checkPermissionTo('forums.create')
            || $user->checkPermissionTo('forums.moderate');
    }
}
