<?php

declare(strict_types=1);

namespace App\Modules\Project\Support;

use App\Modules\Project\Actions\ResolveStudentActivitiesAction;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Resumen de las actividades de UN proyecto para su tarjeta y su encabezado,
 * a partir de ResolveStudentActivitiesAction.
 */
final class ProjectActivitySummary
{
    private function __construct(
        public readonly bool $finished,
        /** Fecha de la próxima actividad sin entregar. */
        public readonly ?Carbon $nextDue,
        /** Última fecha del estudiante en el proyecto. */
        public readonly ?Carbon $closingDate,
    ) {}

    public static function from(Collection $activities): self
    {
        $pending = $activities->reject(fn (array $a): bool => in_array($a['state'], ['delivered', 'graded'], true));

        return new self(
            finished: $activities->isNotEmpty() && $pending->isEmpty(),
            nextDue: $pending->pluck('due_date')->filter()->sort()->first(),
            closingDate: $activities->pluck('due_date')->filter()->sort()->last(),
        );
    }

    /**
     * El primero que se cumpla: terminado, vencido, vence hoy o mañana,
     * vence después. Sin fechas, sin chip.
     *
     * @return array{tone: string, label: string}|null
     */
    public function chip(): ?array
    {
        if ($this->finished) {
            return ['tone' => 'green', 'label' => 'Terminado'];
        }

        if ($this->nextDue === null) {
            return null;
        }

        $days = (int) Carbon::parse(SchoolClock::today()->toDateString())->diffInDays(Carbon::parse($this->nextDue->toDateString()));

        return match (app(ResolveStudentActivitiesAction::class)->dateState($this->nextDue)) {
            'overdue' => ['tone' => 'red', 'label' => 'Ya venció'],
            'immediate' => ['tone' => 'orange', 'label' => $days === 0 ? 'Vence hoy' : 'Vence mañana'],
            default => ['tone' => 'yellow', 'label' => "Vence en {$days} días"],
        };
    }
}
