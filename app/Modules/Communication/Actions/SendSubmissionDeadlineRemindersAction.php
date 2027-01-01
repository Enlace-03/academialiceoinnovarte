<?php

declare(strict_types=1);

namespace App\Modules\Communication\Actions;

use App\Modules\Assessment\Models\Submission;
use App\Models\User;
use App\Modules\Communication\Models\SentActivityReminder;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Phase;
use App\Modules\Project\Support\ActivityDueDate;
use App\Modules\Project\Support\ProjectStudents;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Support\Collection;
use App\Modules\Communication\Models\SentDeadlineReminder;
use App\Modules\Communication\Notifications\SubmissionDeadlineReminder;
use App\Modules\Project\Models\StudentPhaseSchedule;
use Illuminate\Support\Carbon;

/**
 * Corazón del Hito 5b. Umbrales fijos (3 y 1 día antes de
 * student_phase_schedules.end_date), pensado para correr una vez al día vía
 * el scheduler (routes/console.php). Idempotente por diseño:
 * SentDeadlineReminder(schedule, threshold) es único en BD, así que una
 * segunda corrida el mismo día no reenvía nada aunque el comando en sí no
 * sepa si ya corrió hoy.
 *
 * Ruteo (decisión confirmada): estudiante en ciclos 3-4 (Cycle::order >= 3)
 * recibe directo (correo + plataforma); en ciclos 1-2, cada acudiente
 * vinculado recibe en su lugar (solo correo, ver docblock de
 * SubmissionDeadlineReminder::via()). Criterio extraído a
 * ResolveStudentNotificationRecipientsAction (segunda vuelta del Hito 5),
 * reutilizado también por la notificación de evaluación recibida.
 *
 * Salta el envío si el estudiante ya entregó TODAS las evidencias esperadas
 * de la fase -- recordarle una entrega que ya hizo sería un defecto visible
 * del propio recordatorio, no un caso hipotético a evitar por exceso de
 * cautela.
 */
final class SendSubmissionDeadlineRemindersAction
{
    private const THRESHOLDS = [3, 1];

    public function execute(?Carbon $today = null): int
    {
        $today = Carbon::parse(($today ?? SchoolClock::today())->toDateString());
        $sentCount = 0;

        foreach (self::THRESHOLDS as $thresholdDays) {
            $targetDate = $today->copy()->addDays($thresholdDays)->toDateString();
            $sentCount += $this->fromSchedules($targetDate, $thresholdDays);
            $sentCount += $this->fromActivityDates($targetDate, $thresholdDays);
        }

        return $sentCount;
    }

    /** Fases cuyas actividades no tienen fecha propia: manda el cronograma. */
    private function fromSchedules(string $targetDate, int $thresholdDays): int
    {
        $sentCount = 0;

        $schedules = StudentPhaseSchedule::query()
            ->whereDate('end_date', $targetDate)
            ->whereHas('student', fn ($student) => $student->active())
            ->with(['student.schoolGrade.cycle', 'student.guardians', 'phase.expectedEvidences'])
            ->get();

        foreach ($schedules as $schedule) {
            $evidences = $schedule->phase->expectedEvidences;
            $undated = $evidences->whereNull('due_date');

            if ($evidences->isNotEmpty() && $this->allSubmitted($undated, $schedule->student_id)) {
                continue;
            }

            $alreadySent = SentDeadlineReminder::query()
                ->where('student_phase_schedule_id', $schedule->id)
                ->where('threshold_days', $thresholdDays)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $this->notifyRecipients($schedule->phase, $schedule->student, $targetDate, $thresholdDays);

            SentDeadlineReminder::create([
                'student_phase_schedule_id' => $schedule->id,
                'threshold_days' => $thresholdDays,
                'sent_at' => now(),
            ]);

            $sentCount++;
        }

        return $sentCount;
    }

    /** Actividades con fecha: a quien le toque esa fecha efectiva y no haya entregado. */
    private function fromActivityDates(string $targetDate, int $thresholdDays): int
    {
        $sentCount = 0;
        $extendedPhases = StudentPhaseSchedule::query()->whereDate('end_date', $targetDate)->pluck('phase_id');

        $evidences = ExpectedEvidence::query()
            ->whereNotNull('due_date')
            ->where(fn ($q) => $q
                ->whereDate('due_date', $targetDate)
                ->orWhere(fn ($w) => $w->whereDate('due_date', '<', $targetDate)->whereIn('phase_id', $extendedPhases)))
            ->whereHas('phase.project', fn ($q) => $q->where('status', 'published'))
            ->with('phase.project')
            ->get();

        foreach ($evidences as $evidence) {
            $students = ProjectStudents::query($evidence->phase->project)
                ->with(['schoolGrade.cycle', 'guardians'])
                ->get();

            foreach ($students as $student) {
                $due = ActivityDueDate::forStudent($evidence, $student->id)?->toDateString();

                if ($due !== $targetDate
                    || $this->allSubmitted(collect([$evidence]), $student->id)
                    || SentActivityReminder::query()
                        ->where('expected_evidence_id', $evidence->id)
                        ->where('student_id', $student->id)
                        ->whereDate('due_date', $targetDate)
                        ->where('threshold_days', $thresholdDays)
                        ->exists()) {
                    continue;
                }

                $this->notifyRecipients($evidence->phase, $student, $targetDate, $thresholdDays);

                SentActivityReminder::create([
                    'expected_evidence_id' => $evidence->id,
                    'student_id' => $student->id,
                    'due_date' => $targetDate,
                    'threshold_days' => $thresholdDays,
                    'sent_at' => now(),
                ]);

                $sentCount++;
            }
        }

        return $sentCount;
    }

    private function allSubmitted(Collection $evidences, int $studentId): bool
    {
        $ids = $evidences->pluck('id');

        return Submission::query()
            ->where('student_id', $studentId)
            ->whereIn('expected_evidence_id', $ids)
            ->whereIn('status', ['submitted', 'evaluated'])
            ->pluck('expected_evidence_id')
            ->pipe(fn ($done) => $ids->diff($done)->isEmpty());
    }

    private function notifyRecipients(Phase $phase, User $student, string $dueDate, int $thresholdDays): void
    {
        foreach (app(ResolveStudentNotificationRecipientsAction::class)->execute($student) as $recipient) {
            $recipient->notify(new SubmissionDeadlineReminder($phase, $student, $dueDate, $thresholdDays));
        }
    }
}
