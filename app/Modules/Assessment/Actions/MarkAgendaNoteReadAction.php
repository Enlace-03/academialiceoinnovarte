<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Models\Observation;
use Illuminate\Support\Facades\DB;

/** Solo cuentan como lectores el estudiante y sus acudientes. */
final class MarkAgendaNoteReadAction
{
    public function execute(Observation $note, User $reader): void
    {
        if (! $reader->hasAnyRole(['student', 'parent']) || ! $reader->can('view', $note)) {
            return;
        }

        DB::transaction(function () use ($note, $reader): void {
            // Con el mismo candado que usa retirar: una lectura y un retiro no se cruzan.
            if (Observation::query()->lockForUpdate()->find($note->id) === null) {
                return;
            }

            $note->reads()->firstOrCreate(['user_id' => $reader->id], ['read_at' => now()]);
        });

        $reader->unreadNotifications()->where('data->observation', $note->uuid)->update(['read_at' => now()]);
    }
}
