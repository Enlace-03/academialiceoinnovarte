<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\TemporaryPasswordIssued;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Genera una contraseña temporal. El texto solo se devuelve: en la base queda
 * el hash, y nunca va a un log, la sesión, la URL ni el estado de Livewire.
 */
final class IssueTemporaryPasswordAction
{
    public const DAYS = 15;

    public function execute(User $actor, User $target): string
    {
        Gate::forUser($actor)->authorize('resetPassword', $target);

        return $this->assign($target);
    }

    /** Sin autorización: solo para las Actions que crean cuentas, ya autorizadas. */
    public function assign(User $target): string
    {
        $password = Str::password(12, symbols: false);

        // Un estudiante sin usuario lo recibe ahora.
        if ($target->username === null && $target->hasRole('student')) {
            $target->username = app(GenerateUsernameAction::class)->execute($target->name);
        }

        $target->password = $password;
        $target->temporary_password_expires_at = now()->addDays(self::DAYS);
        $target->setRememberToken(Str::random(60));
        $target->save();

        // Cierra las sesiones abiertas de esa persona.
        DB::table(config('session.table', 'sessions'))->where('user_id', $target->id)->delete();

        TemporaryPasswordIssued::dispatch($target);

        return $password;
    }
}
