<?php

declare(strict_types=1);

namespace App\Modules\Communication\Actions;

use App\Modules\Assessment\Models\Observation;
use App\Modules\Assessment\Support\AgendaNoteTypes;
use App\Modules\Communication\Notifications\AgendaNoteMail;
use Illuminate\Database\Eloquent\Builder;

/** Un solo recordatorio si a los 3 días ningún acudiente confirmó un llamado de atención. */
final class SendAgendaConfirmationRemindersAction
{
    private const DAYS = 3;

    public function execute(): int
    {
        $sent = 0;

        $notes = Observation::query()->shared()
            ->where('type', AgendaNoteTypes::CALL)
            ->where('shared_at', '<=', now()->subDays(self::DAYS))
            ->whereNull('confirm_reminded_at')
            ->whereDoesntHave('reads', fn (Builder $r) => $r->whereNotNull('confirmed_at')
                ->whereHas('user', fn (Builder $u) => $u->role('parent')))
            ->with(['student', 'teacher'])
            ->get();

        foreach ($notes as $note) {
            // Se marca antes de enviar: dos corridas a la vez no repiten el correo.
            $claimed = Observation::query()->whereKey($note->id)->whereNull('confirm_reminded_at')->update(['confirm_reminded_at' => now()]);

            if ($claimed === 0 || ! $note->student->is_active) {
                continue;
            }

            foreach ($note->student->guardians()->active()->get() as $guardian) {
                $guardian->notify(new AgendaNoteMail(
                    $note->teacher->name,
                    explode(' ', trim($note->student->name))[0],
                    route('portal.agenda.show', $note->uuid),
                    true,
                    reminder: true,
                ));
                $sent++;
            }
        }

        return $sent;
    }
}
