<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Vincula al acudiente principal según su correo: cuenta nueva o una de
 * acudiente que ya existe (a la que no se le cambia nada). Registra el
 * consentimiento legal. Se llama dentro de una transacción ya autorizada.
 */
final class LinkGuardianAction
{
    /**
     * @param  array{guardianName: string, guardianEmail: string, relationship: string}  $data
     * @return array{0: User, 1: ?string}  el acudiente y su contraseña (null si ya tenía cuenta)
     */
    public function execute(User $actor, User $student, array $data): array
    {
        $email = Str::lower(trim($data['guardianEmail']));
        $guardian = User::query()->where('email', $email)->first();
        $password = null;

        if ($guardian !== null && ($guardian->isStaff() || $guardian->hasRole('student') || ! $guardian->hasRole('parent'))) {
            throw ValidationException::withMessages(['guardianEmail' => 'Ese correo ya se usa en otra cuenta. La familia necesita uno distinto.']);
        }

        if ($guardian !== null && ! $guardian->is_active) {
            throw ValidationException::withMessages(['guardianEmail' => 'Esa cuenta está desactivada. Pide a administración que la reactive.']);
        }

        if ($guardian === null) {
            if (trim($data['guardianName']) === '') {
                throw ValidationException::withMessages(['guardianName' => 'Escribe el nombre del acudiente.']);
            }

            $guardian = User::create(['name' => trim($data['guardianName']), 'email' => $email, 'password' => Str::random(40)]);
            $guardian->assignRole('parent');
            $password = app(IssueTemporaryPasswordAction::class)->assign($guardian);
        }

        app(RecordDataTreatmentConsentAction::class)->execute(
            $student->guardians(),
            $guardian,
            ['relationship' => $data['relationship'], 'is_primary_contact' => true],
            $actor,
        );

        return [$guardian, $password];
    }
}
