<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** El documento del estudiante: es su usuario y su contraseña inicial. */
final class DocumentNumber
{
    /** Sin puntos, guiones ni espacios, en minúsculas. */
    public static function normalize(?string $value): string
    {
        return Str::lower(preg_replace('/[\s.\-]+/', '', (string) $value));
    }

    /** @throws ValidationException */
    public static function validFor(?string $value, ?User $student = null): string
    {
        $document = self::normalize($value);

        if (! preg_match('/^[a-z0-9]{5,20}$/', $document)) {
            throw ValidationException::withMessages(['document' => 'Escribe el documento: entre 5 y 20 números o letras.']);
        }

        $taken = User::query()
            ->where(fn ($query) => $query->where('username', $document)->orWhere('document_number', $document))
            ->when($student, fn ($query) => $query->whereKeyNot($student->id))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['document' => 'Ese documento ya está en otra cuenta.']);
        }

        return $document;
    }
}
