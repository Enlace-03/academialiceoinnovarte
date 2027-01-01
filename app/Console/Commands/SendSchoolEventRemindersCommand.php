<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Communication\Actions\SendSchoolEventRemindersAction;
use Illuminate\Console\Command;

/** Programado a diario en routes/console.php; usa el mismo cron de schedule:run. */
class SendSchoolEventRemindersCommand extends Command
{
    protected $signature = 'reminders:send-school-events';

    protected $description = 'Avisa dos días antes de cada evento del calendario escolar';

    public function handle(SendSchoolEventRemindersAction $action): int
    {
        $this->info("Eventos recordados: {$action->execute()}");

        return self::SUCCESS;
    }
}
