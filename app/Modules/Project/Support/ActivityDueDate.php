<?php

declare(strict_types=1);

namespace App\Modules\Project\Support;

use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\StudentPhaseSchedule;
use Illuminate\Support\Carbon;

/**
 * Único cálculo de la fecha de una actividad para un estudiante: la de la
 * actividad, salvo que tenga una prórroga personal (cronograma) posterior. Sin
 * fecha en la actividad, la del cronograma.
 */
final class ActivityDueDate
{
    public static function for(ExpectedEvidence $evidence, ?Carbon $scheduleEnd): ?Carbon
    {
        $common = $evidence->due_date;

        if ($common === null) {
            return $scheduleEnd;
        }

        return $scheduleEnd !== null && $scheduleEnd->toDateString() > $common->toDateString() ? $scheduleEnd : $common;
    }

    public static function forStudent(ExpectedEvidence $evidence, int $studentId): ?Carbon
    {
        $end = StudentPhaseSchedule::query()
            ->where('student_id', $studentId)
            ->where('phase_id', $evidence->phase_id)
            ->first()
            ?->end_date;

        return self::for($evidence, $end);
    }
}
