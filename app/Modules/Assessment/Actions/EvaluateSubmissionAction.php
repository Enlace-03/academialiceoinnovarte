<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Events\SubmissionEvaluated;
use App\Modules\Assessment\Models\Evaluation;
use App\Modules\Assessment\Models\EvaluationAttachment;
use App\Modules\Assessment\Models\EvaluationResult;
use App\Modules\Assessment\Models\RubricLevel;
use App\Modules\Assessment\Models\Submission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * unique(submission_id, evaluator_type) permite reevaluar (actualiza la
 * misma Evaluation de ese tipo) sin crear duplicados, y deja espacio para
 * auto/coevaluación futura sin volver a migrar — hoy solo se usa 'teacher'.
 *
 * $feedbackDocument (opcional): documento de retroalimentación del docente,
 * ligado a la Evaluation (EvaluationAttachment), nunca a la Submission.
 * Forma: ['stored_path'=>string,'original_filename'=>?string] (Filament
 * FileUpload ya lo guardó en disco, dentro de 'evaluation-feedback/') o
 * ['file'=>UploadedFile]. Si llega uno nuevo reemplaza al existente (el
 * archivo viejo se borra del disco una vez confirmada la transacción); si
 * no llega ninguno, el existente se conserva tal cual.
 */
final class EvaluateSubmissionAction
{
    public const FEEDBACK_DIRECTORY = 'evaluation-feedback';

    /**
     * @param  array<int, int>  $criteriaResults  ['rubric_criterion_id' => 'rubric_level_id']
     * @param  array{stored_path?: string, original_filename?: ?string, file?: UploadedFile}|null  $feedbackDocument
     */
    public function execute(
        User $evaluator,
        Submission $submission,
        array $criteriaResults,
        ?string $feedback = null,
        string $evaluatorType = 'teacher',
        ?array $feedbackDocument = null,
        ?int $overallLevelId = null,
        ?string $observation = null,
        ?string $seenSubmittedAt = null,
    ): Evaluation {
        // stored_path viene del cliente (Filament): nunca se confía en una
        // ruta fuera del directorio propio de esta función -- evita apuntar
        // el adjunto a un archivo privado ajeno (p. ej. de otra entrega).
        if (isset($feedbackDocument['stored_path'])
            && (! str_starts_with($feedbackDocument['stored_path'], self::FEEDBACK_DIRECTORY.'/')
                || str_contains($feedbackDocument['stored_path'], '..'))) {
            throw ValidationException::withMessages([
                'feedbackDocument' => 'El documento de retroalimentación no es válido.',
            ]);
        }

        $this->assertBelongsToRubric($submission, $criteriaResults, $overallLevelId);

        $replacedFile = null;

        $evaluation = DB::transaction(function () use ($evaluator, $submission, $criteriaResults, $feedback, $evaluatorType, $feedbackDocument, $overallLevelId, $observation, $seenSubmittedAt, &$replacedFile) {
            // Con bloqueo: el estudiante puede estar anulando la entrega.
            $current = Submission::query()->lockForUpdate()->findOrFail($submission->id);

            if ($current->status === 'draft') {
                throw ValidationException::withMessages([
                    'submission' => 'La entrega fue anulada y no se puede evaluar.',
                ]);
            }

            if ($seenSubmittedAt !== null && (string) $current->submitted_at !== $seenSubmittedAt) {
                throw ValidationException::withMessages([
                    'submission' => 'El estudiante cambió su entrega. Revísala de nuevo antes de guardar.',
                ]);
            }

            $evaluation = Evaluation::updateOrCreate(
                [
                    'submission_id' => $submission->id,
                    'evaluator_type' => $evaluatorType,
                ],
                [
                    'evaluated_by' => $evaluator->id,
                    'feedback' => $feedback,
                    'evaluated_at' => now(),
                    // Sin elegirla, vuelve a valer el cálculo sobre los criterios nuevos.
                    'overall_level_id' => $overallLevelId,
                    // null conserva la observación; cadena vacía la borra.
                    ...($observation === null ? [] : ['observation' => trim($observation) ?: null]),
                ],
            );

            foreach ($criteriaResults as $criterionId => $rubricLevelId) {
                EvaluationResult::updateOrCreate(
                    [
                        'evaluation_id' => $evaluation->id,
                        'rubric_criterion_id' => $criterionId,
                    ],
                    ['rubric_level_id' => $rubricLevelId],
                );
            }

            if ($feedbackDocument !== null) {
                $replacedFile = $this->storeFeedbackDocument($evaluation, $feedbackDocument);
            }

            $submission->update(['status' => 'evaluated']);

            event(new SubmissionEvaluated($evaluation));

            return $evaluation;
        });

        if ($replacedFile !== null) {
            Storage::disk($replacedFile['disk'])->delete($replacedFile['path']);
        }

        return $evaluation;
    }

    private function assertBelongsToRubric(Submission $submission, array $criteriaResults, ?int $overallLevelId): void
    {
        $rubric = $submission->expectedEvidence->rubric;
        $criterionIds = $rubric?->criteria()->pluck('id') ?? collect();
        $levelIds = RubricLevel::query()->pluck('id');
        $chosen = collect($criteriaResults)->values()->when($overallLevelId !== null, fn ($c) => $c->push($overallLevelId));

        if (collect(array_keys($criteriaResults))->diff($criterionIds)->isNotEmpty() || $chosen->map(fn ($id) => (int) $id)->diff($levelIds)->isNotEmpty()) {
            throw ValidationException::withMessages(['criteria' => 'Los criterios no corresponden a la rúbrica de esta actividad.']);
        }
    }

    /**
     * Actualiza en el lugar la fila existente (unique(evaluation_id)) y
     * devuelve el archivo viejo para borrarlo del disco solo si la
     * transacción termina bien.
     *
     * @param  array{stored_path?: string, original_filename?: ?string, file?: UploadedFile}  $document
     * @return array{disk: string, path: string}|null
     */
    private function storeFeedbackDocument(Evaluation $evaluation, array $document): ?array
    {
        if (isset($document['stored_path'])) {
            $path = $document['stored_path'];
            $originalName = $document['original_filename'] ?? null;
        } elseif (isset($document['file'])) {
            $path = $document['file']->store(self::FEEDBACK_DIRECTORY, 'local');
            $originalName = $document['file']->getClientOriginalName();
        } else {
            return null;
        }

        $existing = $evaluation->attachment()->first();

        if ($existing === null) {
            EvaluationAttachment::create([
                'evaluation_id' => $evaluation->id,
                'file_disk' => 'local',
                'file_path' => $path,
                'original_filename' => $originalName,
            ]);

            return null;
        }

        $old = ['disk' => $existing->file_disk, 'path' => $existing->file_path];

        $existing->update([
            'file_disk' => 'local',
            'file_path' => $path,
            'original_filename' => $originalName,
        ]);

        return $old['path'] === $path ? null : $old;
    }
}
