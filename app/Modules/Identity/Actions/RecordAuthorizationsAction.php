<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\AuthorizationsRecorded;
use App\Modules\Identity\Models\DataAuthorization;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * La única que escribe en `data_authorizations`. Cada cambio es una fila nueva:
 * queda el historial y la vigente es la última. Un docente solo responde por sí
 * mismo; para un estudiante la llaman las Actions de crear y editar.
 */
final class RecordAuthorizationsAction
{
    /** @param  array<string, bool>  $answers  tipo => autoriza */
    public function execute(User $subject, User $grantedBy, array $answers, User $recordedBy): void
    {
        $isOwnTeacher = $subject->hasRole('teacher') && $recordedBy->is($subject) && $grantedBy->is($subject);
        $isStudent = $subject->hasRole('student') && $grantedBy->isGuardianOf($subject)
            && ($recordedBy->can('students.update') || $recordedBy->can('students.create'));

        abort_unless($isOwnTeacher || $isStudent, 403);

        DB::transaction(function () use ($subject, $grantedBy, $answers, $recordedBy): void {
            $current = DataAuthorization::current($subject, $grantedBy);

            foreach (array_intersect_key($answers, array_flip(DataAuthorization::TYPES)) as $type => $granted) {
                if (($current[$type] ?? null)?->granted === (bool) $granted) {
                    continue;
                }

                // Retirar el tratamiento de datos es un trámite legal: no se hace desde la app.
                if ($type === 'datos' && ($current[$type] ?? null)?->granted === true) {
                    throw ValidationException::withMessages(['authorizations' => 'El tratamiento de datos se retira hablando con rectoría.']);
                }

                DataAuthorization::create([
                    'subject_user_id' => $subject->id,
                    'granted_by_user_id' => $grantedBy->id,
                    'type' => $type,
                    'granted' => (bool) $granted,
                    'recorded_by_user_id' => $recordedBy->id,
                    'policy_version' => config('legal.data_treatment_policy_version'),
                ]);
            }
        });

        AuthorizationsRecorded::dispatch($subject);
    }
}
