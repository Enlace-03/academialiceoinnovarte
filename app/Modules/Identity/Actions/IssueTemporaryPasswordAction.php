<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\TemporaryPasswordIssued;
use App\Modules\Identity\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Pone una contraseña temporal (la del estudiante es su documento). El texto solo se devuelve: en la base queda
 * el hash, y nunca va a un log, la sesión, la URL ni el estado de Livewire.
 */
final class IssueTemporaryPasswordAction
{
    public const DAYS = 15;

    /** Hasta 5° de primaria el documento es la contraseña definitiva: no se obliga a cambiarla. */
    private const LAST_GRADE_WITHOUT_CHANGE = 5;

    public function execute(User $actor, User $target): string
    {
        Gate::forUser($actor)->authorize('resetPassword', $target);

        return $this->assign($target);
    }

    /** Sin autorización: solo para las Actions que crean cuentas, ya autorizadas. */
    public function assign(User $target): string
    {
        $isStudent = $target->hasRole('student');
        $document = $isStudent ? DocumentNumber::normalize($target->document_number) : '';

        // El estudiante entra con su documento; sin documento registrado, con datos al azar.
        $password = $document !== '' ? $document : Str::password(12, symbols: false);

        if ($document !== '') {
            $target->username = $document;
        } elseif ($isStudent && $target->username === null) {
            $target->username = app(GenerateUsernameAction::class)->execute($target->name);
        }

        $target->password = $password;
        $keepsDocument = $document !== '' && $target->schoolGrade !== null
            && $target->schoolGrade->level <= self::LAST_GRADE_WITHOUT_CHANGE;
        // Sin fecha de vencimiento no se pide cambiarla.
        $target->temporary_password_expires_at = $keepsDocument ? null : now()->addDays(self::DAYS);
        $target->setRememberToken(Str::random(60));
        $target->save();

        // Cierra las sesiones abiertas de esa persona.
        DB::table(config('session.table', 'sessions'))->where('user_id', $target->id)->delete();

        TemporaryPasswordIssued::dispatch($target);

        return $password;
    }
}
