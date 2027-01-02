<?php

declare(strict_types=1);

namespace App\Modules\Communication\Listeners;

use App\Modules\Assessment\Events\AgendaNoteSent;
use App\Modules\Assessment\Models\Observation;
use App\Modules\Communication\Notifications\AgendaNoteMail;
use App\Modules\Communication\Notifications\AgendaNoteReceived;
use Illuminate\Contracts\Queue\ShouldQueue;

final class NotifyAgendaNoteRecipients implements ShouldQueue
{
    /** Si la nota ya no existe cuando corre la cola, no es un fallo. */
    public bool $deleteWhenMissingModels = true;

    public function handle(AgendaNoteSent $event): void
    {
        // Retirada antes de que corriera la cola: no se avisa.
        $note = Observation::query()->shared()->with(['student', 'teacher'])->find($event->note->id);

        if ($note === null) {
            return;
        }

        $student = $note->student;

        if ($student->is_active) {
            $student->notify(new AgendaNoteReceived($note));
        }

        $mail = new AgendaNoteMail(
            $note->teacher->name,
            explode(' ', trim($student->name))[0],
            route('portal.agenda.show', $note->uuid),
            $note->isCall(),
        );

        foreach ($student->guardians()->active()->get() as $guardian) {
            $guardian->notify(new AgendaNoteReceived($note));
            $guardian->notify($mail);
        }
    }
}
