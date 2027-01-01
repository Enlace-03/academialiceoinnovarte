<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Support\AccessEntry;

/** Restablece la contraseña de una cuenta y la envía (la del estudiante, siempre al acudiente). */
final class ResetAccessAction
{
    /** @return array{name: string, login: string, password: string, sentTo: ?string, mustChange: bool} */
    public function execute(User $actor, User $target): array
    {
        $password = app(IssueTemporaryPasswordAction::class)->execute($actor, $target);
        $recipient = $target->hasRole('student') ? $target->primaryGuardian() : $target;

        $entry = AccessEntry::make($target, $password, $recipient, false);
        $sent = app(SendAccessCredentialsAction::class)->execute($recipient, [
            ['name' => $entry['name'], 'login' => $entry['login'], 'password' => $password, 'mustChange' => $entry['mustChange']],
        ]);

        return AccessEntry::make($target, $password, $recipient, $sent);
    }
}
