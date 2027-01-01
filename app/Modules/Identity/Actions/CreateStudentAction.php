<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\StudentCreated;
use App\Modules\Identity\Support\DocumentNumber;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Identity\Support\StudentPlacement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CreateStudentAction
{
    /**
     * @param  array{name: string, gradeId: int, email: ?string, document: string, guardianName: string, guardianEmail: string, relationship: string, authorizations: array<string, bool>}  $data
     * @return array{student: User, password: string, guardian: User, guardianPassword: ?string}
     */
    public function execute(User $actor, array $data): array
    {
        Gate::forUser($actor)->authorize('createStudent', User::class);

        if (empty($data['authorizations']['datos'])) {
            throw ValidationException::withMessages(['authorizations' => 'Sin la autorización de tratamiento de datos no se puede crear el estudiante.']);
        }

        $email = Str::lower(trim((string) $data['email'])) ?: null;

        if ($email !== null && $email === Str::lower(trim($data['guardianEmail']))) {
            throw ValidationException::withMessages(['email' => 'El estudiante y su acudiente necesitan correos distintos.']);
        }

        if ($email !== null && User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'Ese correo ya se usa en otra cuenta.']);
        }

        $document = DocumentNumber::validFor($data['document']);

        $grade = SchoolGrade::query()->where('is_active', true)->findOrFail($data['gradeId']);

        $result = DB::transaction(function () use ($actor, $data, $email, $grade, $document): array {
            $student = User::create([
                'name' => trim($data['name']),
                'email' => $email,
                'document_number' => $document,
                'password' => Str::random(40),
                'school_grade_id' => $grade->id,
                'group_id' => StudentPlacement::groupFor($grade),
            ]);
            $student->assignRole('student');
            $password = app(IssueTemporaryPasswordAction::class)->assign($student);

            [$guardian, $guardianPassword] = app(LinkGuardianAction::class)->execute($actor, $student, $data);

            // El tratamiento de datos queda en el consentimiento legal; aquí van las demás.
            $granted = array_filter(array_diff_key($data['authorizations'], ['datos' => true]));

            if ($granted !== []) {
                app(RecordAuthorizationsAction::class)->execute($student, $guardian, $granted, $actor);
            }

            return ['student' => $student, 'password' => $password, 'guardian' => $guardian, 'guardianPassword' => $guardianPassword];
        });

        StudentCreated::dispatch($result['student']);

        return $result;
    }
}
