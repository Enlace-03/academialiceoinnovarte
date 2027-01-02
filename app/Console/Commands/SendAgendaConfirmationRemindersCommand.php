<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Communication\Actions\SendAgendaConfirmationRemindersAction;
use Illuminate\Console\Command;

/** Programado a diario; en producción depende del cron de schedule:run (TODO.md #22). */
class SendAgendaConfirmationRemindersCommand extends Command
{
    protected $signature = 'reminders:send-agenda-confirmations';

    protected $description = 'Recuerda al acudiente un llamado de atención sin confirmar';

    public function handle(SendAgendaConfirmationRemindersAction $action): int
    {
        $this->info("Recordatorios de la agenda enviados: {$action->execute()}");

        return self::SUCCESS;
    }
}
