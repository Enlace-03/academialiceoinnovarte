<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\OwnPhotoChanged;
use App\Modules\Shared\Actions\CompressUploadedImageAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Guarda o quita la foto de perfil propia (disco privado, comprimida). */
final class UpdateOwnPhotoAction
{
    private const MAX_WIDTH = 500;

    private const DISK = 'local';

    public function execute(User $user, UploadedFile $file): void
    {
        Gate::forUser($user)->authorize('updateOwnPhoto', $user);

        // Misma carpeta que las fotos que sube el acudiente para los estudiantes.
        $folder = $user->hasRole('student') ? 'student-photos' : 'profile-photos';
        $target = "{$folder}/{$user->uuid}.jpg";

        app(CompressUploadedImageAction::class)->execute(self::DISK, $file->store("{$folder}/tmp", self::DISK), $target, self::MAX_WIDTH);

        $user->forceFill(['photo_disk' => self::DISK, 'photo_path' => $target])->save();

        OwnPhotoChanged::dispatch($user);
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
