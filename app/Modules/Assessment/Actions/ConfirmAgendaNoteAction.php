<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Events\AgendaNoteConfirmed;
use App\Modules\Assessment\Models\Observation;
use Illuminate\Support\Facades\Gate;

final class ConfirmAgendaNoteAction
{
    public function execute(Observation $note, User $user): void
    {
        Gate::forUser($user)->authorize('confirm', $note);

        app(MarkAgendaNoteReadAction::class)->execute($note, $user);

        // Repetirlo no cambia la primera fecha.
        $changed = $note->reads()->where('user_id', $user->id)->whereNull('confirmed_at')->update(['confirmed_at' => now()]);

        if ($changed > 0) {
            AgendaNoteConfirmed::dispatch($note);
        }
    }
}
