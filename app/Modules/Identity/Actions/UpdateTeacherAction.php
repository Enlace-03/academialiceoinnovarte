<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\TeacherUpdated;
use App\Modules\Identity\Models\TeacherProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** El correo no se edita aquí. */
final class UpdateTeacherAction
{
    /** @param  array{name: string, title: ?string, bio: ?string, thinkingFieldId: ?int, gradeIds: array, directorGradeId: ?int}  $data */
    public function execute(User $actor, User $teacher, array $data): void
    {
        Gate::forUser($actor)->authorize('updateTeacher', $teacher);

        DB::transaction(function () use ($teacher, $data): void {
            $teacher->update(['name' => trim($data['name'])]);

            TeacherProfile::updateOrCreate(['user_id' => $teacher->id], [
                'title' => $data['title'] ?: null,
                'bio' => $data['bio'] ?: null,
                'thinking_field_id' => $data['thinkingFieldId'],
            ]);

            app(SyncTeacherAssignmentsAction::class)->execute($teacher, $data['gradeIds'], $data['directorGradeId']);
        });

        TeacherUpdated::dispatch($teacher);
    }
}
