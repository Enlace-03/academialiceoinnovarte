<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Communication\Actions\SendProjectClosingNoticesAction;
use Illuminate\Console\Command;

/** Programado a diario; en producción depende del cron de schedule:run (TODO.md #22). */
class SendProjectClosingNoticesCommand extends Command
{
    protected $signature = 'reminders:send-project-closings';

    protected $description = 'Avisa al docente que su proyecto está por cerrar y cuántos estudiantes faltan';

    public function handle(SendProjectClosingNoticesAction $action): int
    {
        $this->info("Avisos de cierre enviados: {$action->execute()}");

        return self::SUCCESS;
    }
}
