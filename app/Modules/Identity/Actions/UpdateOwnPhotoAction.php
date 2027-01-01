<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\OwnPhotoChanged;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Guarda o quita la foto de perfil propia (disco privado, comprimida). */
final class UpdateOwnPhotoAction
{
    public function execute(User $user, UploadedFile $file): void
    {
        Gate::forUser($user)->authorize('updateOwnPhoto', $user);

        app(SetProfilePhotoAction::class)->store($user, $file);
    }

    public function remove(User $user): void
    {
        Gate::forUser($user)->authorize('updateOwnPhoto', $user);

        if ($user->photo_path !== null) {
            Storage::disk($user->photo_disk)->delete($user->photo_path);
        }

        $user->forceFill(['photo_disk' => null, 'photo_path' => null])->save();

        OwnPhotoChanged::dispatch($user);
    }
}
