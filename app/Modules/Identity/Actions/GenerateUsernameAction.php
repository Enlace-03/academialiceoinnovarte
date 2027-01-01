<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use Illuminate\Support\Str;

/** Primer nombre sin tildes, punto y cuatro cifras al azar (`juan.4821`). Nunca lleva apellido. */
final class GenerateUsernameAction
{
    public function execute(string $name): string
    {
        $first = preg_replace('/[^a-z]/', '', Str::lower(Str::ascii(Str::before(trim($name).' ', ' ')))) ?: 'estudiante';
        $first = substr($first, 0, 30);

        do {
            $username = $first.'.'.random_int(1000, 9999);
        } while (User::query()->where('username', $username)->exists());

        return $username;
    }
}
