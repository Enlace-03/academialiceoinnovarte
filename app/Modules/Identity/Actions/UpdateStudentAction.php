<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\StudentUpdated;
use App\Modules\Identity\Support\DocumentNumber;
use App\Modules\Identity\Models\DataAuthorization;
use App\Modules\Identity\Models\DataTreatmentConsent;
use App\Modules\Identity\Support\StudentPlacement;
use App\Modules\Institution\Models\SchoolGrade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** No cambia correos ni contraseñas. Si no tiene acudiente, lo crea o vincula. */
final class UpdateStudentAction
{
    /**
     * @param  array{name: string, gradeId: int, document: string, guardianName: string, guardianEmail: string, relationship: string, authorizations: array<string, bool>}  $data
     * @return array{guardian: ?User, guardianPassword: ?string}
     */
    public function execute(User $actor, User $student, array $data): array
    {
        Gate::forUser($actor)->authorize('updateStudent', $student);

        $grade = SchoolGrade::query()->where('is_active', true)->findOrFail($data['gradeId']);

        // Vacío solo se admite en quien todavía no tiene documento.
        $document = trim($data['document']) === '' && $student->document_number === null
            ? null
            : DocumentNumber::validFor($data['document'], $student);

        $result = DB::transaction(function () use ($actor, $student, $data, $grade, $document): array {
            $changesCycle = $student->schoolGrade?->cycle_id !== $grade->cycle_id;

            $student->update([
                'name' => trim($data['name']),
                'school_grade_id' => $grade->id,
            ] + ($changesCycle ? ['group_id' => StudentPlacement::groupFor($grade)] : [])
              // El usuario sigue al documento; la contraseña no cambia aquí.
              + ($document !== null && $document !== $student->document_number ? ['document_number' => $document, 'username' => $document] : []));

            $guardian = $student->primaryGuardian();
            $password = null;

            if ($guardian === null) {
                if (trim($data['guardianEmail']) === '') {
                    return ['guardian' => null, 'guardianPassword' => null];
                }

                [$guardian, $password] = app(LinkGuardianAction::class)->execute($actor, $student, $data);
            } else {
                if (trim($data['guardianName']) !== '') {
                    $guardian->update(['name' => trim($data['guardianName'])]);
                }

                $student->guardians()->updateExistingPivot($guardian->id, ['relationship' => $data['relationship']]);

                if (! empty($data['authorizations']['datos'])) {
                    DataTreatmentConsent::firstOrCreate([
                        'parent_id' => $guardian->id,
                        'student_id' => $student->id,
                        'policy_version' => config('legal.data_treatment_policy_version'),
                    ], ['method' => 'admin_confirmed', 'confirmed_by_user_id' => $actor->id, 'accepted_at' => now()]);
                }
            }

            $current = DataAuthorization::current($student, $guardian);
            // Lo marcado se autoriza; lo desmarcado solo cambia si antes estaba autorizado.
            $answers = array_filter(
                array_diff_key($data['authorizations'], ['datos' => true]),
                fn (bool $granted, string $type): bool => $granted || ($current[$type] ?? null)?->granted === true,
                ARRAY_FILTER_USE_BOTH,
            );

            if ($answers !== []) {
                app(RecordAuthorizationsAction::class)->execute($student, $guardian, $answers, $actor);
            }

            return ['guardian' => $guardian, 'guardianPassword' => $password];
        });

        StudentUpdated::dispatch($student);

        return $result;
    }
}
