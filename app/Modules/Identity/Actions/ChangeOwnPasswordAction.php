<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\OwnPasswordChanged;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Cambia la contraseña de quien está autenticado y cierra sus demás sesiones. */
final class ChangeOwnPasswordAction
{
    public function execute(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages(['currentPassword' => 'La contraseña actual no es correcta.']);
        }

        $user->forceFill(['password' => Hash::make($newPassword)])->save();

        Auth::logoutOtherDevices($newPassword);

        OwnPasswordChanged::dispatch($user);
    }
}
