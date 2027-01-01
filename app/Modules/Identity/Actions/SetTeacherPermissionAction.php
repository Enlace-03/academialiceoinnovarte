<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Da o quita UN permiso directo de una lista cerrada, sin tocar los demás
 * (AssignPermissionsAction sincroniza todo). Nadie otorga lo que no tiene.
 */
final class SetTeacherPermissionAction
{
    public const ALLOWED = ['rubrics.update.all'];

    public function execute(User $actor, User $teacher, string $permission, bool $granted): void
    {
        Gate::forUser($actor)->authorize('updateTeacher', $teacher);

        abort_unless(
            in_array($permission, self::ALLOWED, true) && self::canGrant($actor, $permission),
            403,
        );

        // Lo que ya trae el rol no se da ni se quita persona por persona.
        if ($granted === $teacher->hasDirectPermission($permission)) {
            return;
        }

        $granted ? $teacher->givePermissionTo($permission) : $teacher->revokePermissionTo($permission);
    }

    public static function canGrant(User $actor, string $permission): bool
    {
        return $actor->canGrantPermissions() && in_array($permission, $actor->assignablePermissionNames(), true);
    }
}
