<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\TeacherCreated;
use App\Modules\Identity\Models\TeacherProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CreateTeacherAction
{
    /**
     * @param  array{name: string, email: string, title: ?string, bio: ?string, thinkingFieldId: ?int, gradeIds: array, directorGradeId: ?int}  $data
     * @return array{0: User, 1: string}  la cuenta y su contraseña temporal
     */
    public function execute(User $actor, array $data): array
    {
        Gate::forUser($actor)->authorize('createTeacher', User::class);

        $email = Str::lower(trim($data['email']));

        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'Ese correo ya se usa en otra cuenta.']);
        }

        [$teacher, $password] = DB::transaction(function () use ($data, $email): array {
            $teacher = User::create(['name' => trim($data['name']), 'email' => $email, 'password' => Str::random(40)]);
            // El rol lo fija la Action: nunca llega del formulario.
            $teacher->assignRole('teacher');

            TeacherProfile::create([
                'user_id' => $teacher->id,
                'title' => $data['title'] ?: null,
                'bio' => $data['bio'] ?: null,
                'thinking_field_id' => $data['thinkingFieldId'],
            ]);

            app(SyncTeacherAssignmentsAction::class)->execute($teacher, $data['gradeIds'], $data['directorGradeId']);

            return [$teacher, app(IssueTemporaryPasswordAction::class)->assign($teacher)];
        });

        TeacherCreated::dispatch($teacher);

        return [$teacher, $password];
    }
}
