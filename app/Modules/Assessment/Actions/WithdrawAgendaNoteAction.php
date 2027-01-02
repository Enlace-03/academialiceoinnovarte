<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Events\AgendaNoteWithdrawn;
use App\Modules\Assessment\Models\Observation;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class WithdrawAgendaNoteAction
{
    public function execute(Observation $note, User $user): void
    {
        DB::transaction(function () use ($note, $user): void {
            $locked = Observation::query()->lockForUpdate()->findOrFail($note->id);
            // Se comprueba con la nota bloqueada: alguien pudo leerla hace un instante.
            Gate::forUser($user)->authorize('withdraw', $locked);
            $locked->delete();
        });

        DatabaseNotification::query()->where('data->observation', $note->uuid)->update(['archived_at' => now()]);

        AgendaNoteWithdrawn::dispatch($note);
    }
}
