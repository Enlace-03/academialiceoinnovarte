<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Communication\Notifications\AccessCredentials;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Envía los datos de acceso en el momento (nunca por cola). Devuelve si salió. */
final class SendAccessCredentialsAction
{
    /** @param  array<int, array{name: string, login: string, password: string, mustChange?: bool}>  $accounts */
    public function execute(?User $recipient, array $accounts): bool
    {
        if ($recipient?->email === null || $this->writesToLog()) {
            return false;
        }

        try {
            $recipient->notifyNow(new AccessCredentials($accounts, IssueTemporaryPasswordAction::DAYS));
        } catch (Throwable $e) {
            // Solo la clase: el mensaje podría incluir el contenido del correo.
            Log::warning('No se pudo enviar el correo de acceso.', ['error' => $e::class]);

            return false;
        }

        return true;
    }

    /** Con el transporte `log` la contraseña quedaría escrita en el archivo de registro. */
    private function writesToLog(): bool
    {
        $mailer = config('mail.default');
        $config = config("mail.mailers.{$mailer}", []);

        if (($config['transport'] ?? null) === 'log') {
            return true;
        }

        foreach ($config['mailers'] ?? [] as $member) {
            if (config("mail.mailers.{$member}.transport") === 'log') {
                return true;
            }
        }

        return false;
    }
}
