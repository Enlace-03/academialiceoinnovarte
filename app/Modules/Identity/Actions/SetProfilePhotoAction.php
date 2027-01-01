<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\OwnPhotoChanged;
use App\Modules\Identity\Models\DataAuthorization;
use App\Modules\Shared\Actions\CompressUploadedImageAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Foto de perfil de otra persona, puesta por quien gestiona su cuenta. */
final class SetProfilePhotoAction
{
    private const MAX_WIDTH = 500;

    private const DISK = 'local';

    public function execute(User $actor, User $target, UploadedFile $file): void
    {
        Gate::forUser($actor)->authorize($target->hasRole('student') ? 'updateStudent' : 'updateTeacher', $target);

        if ($target->hasRole('student')) {
            if ($target->photo_upload_blocked) {
                throw ValidationException::withMessages(['photo' => 'La subida de fotos para este estudiante está deshabilitada.']);
            }

            $guardian = $target->primaryGuardian();

            if ($guardian === null || ! (DataAuthorization::current($target, $guardian)['imagen']->granted ?? false)) {
                throw ValidationException::withMessages(['photo' => 'Para subir la foto falta autorizar el uso de imagen.']);
            }
        }

        $this->store($target, $file);
    }

    /** Guarda el archivo comprimido. Quien llama ya autorizó. */
    public function store(User $target, UploadedFile $file): void
    {
        // Misma carpeta que las fotos que sube el acudiente para los estudiantes.
        $folder = $target->hasRole('student') ? 'student-photos' : 'profile-photos';
        $path = "{$folder}/{$target->uuid}.jpg";

        app(CompressUploadedImageAction::class)->execute(self::DISK, $file->store("{$folder}/tmp", self::DISK), $path, self::MAX_WIDTH);

        $target->forceFill(['photo_disk' => self::DISK, 'photo_path' => $path])->save();

        OwnPhotoChanged::dispatch($target);
    }
}
