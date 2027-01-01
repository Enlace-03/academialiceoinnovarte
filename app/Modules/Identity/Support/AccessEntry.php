<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

use App\Models\User;

/** Datos de una cuenta para la ventana "Datos de acceso" (vive solo en la respuesta que la crea). */
final class AccessEntry
{
    /** @return array{name: string, login: string, password: string, sentTo: ?string, mustChange: bool} */
    public static function make(User $user, string $password, ?User $recipient, bool $sent): array
    {
        return [
            'name' => $user->name,
            'login' => $user->username ?? (string) $user->email,
            'password' => $password,
            'sentTo' => $sent ? self::mask((string) $recipient?->email) : null,
            'mustChange' => $user->hasTemporaryPassword(),
        ];
    }

    public static function mask(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1).'***@'.$domain;
    }
}
