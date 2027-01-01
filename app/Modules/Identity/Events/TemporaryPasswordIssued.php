<?php

declare(strict_types=1);

namespace App\Modules\Identity\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/** Sin la contraseña a propósito: nunca sale de quien la generó. */
final class TemporaryPasswordIssued
{
    use Dispatchable;

    public function __construct(public readonly User $user) {}
}
