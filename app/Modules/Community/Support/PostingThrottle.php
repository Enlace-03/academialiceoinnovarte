<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** 10 mensajes por minuto y por persona, sumando foros, mesas y publicaciones. */
final class PostingThrottle
{
    public const MAX_PER_MINUTE = 10;

    public static function hit(User $user, string $errorField): void
    {
        $key = 'forum-post:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_MINUTE)) {
            throw ValidationException::withMessages([
                $errorField => 'Estás publicando muy rápido. Espera un momento e inténtalo de nuevo.',
            ]);
        }

        RateLimiter::hit($key, 60);
    }
}
