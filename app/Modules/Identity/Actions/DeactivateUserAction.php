<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\UserDeactivated;
use Illuminate\Support\Facades\Gate;

/** "Eliminar" en pantalla: solo desactiva, no borra nada. */
final class DeactivateUserAction
{
    public function execute(User $actor, User $target): void
    {
        Gate::forUser($actor)->authorize($target->hasRole('student') ? 'deactivateStudent' : 'deactivateTeacher', $target);

        $target->update(['is_active' => false]);

        UserDeactivated::dispatch($target);
    }
}
