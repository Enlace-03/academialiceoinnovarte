<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Modules\Identity\Events\TeacherProfileUpdated;
use App\Modules\Identity\Models\TeacherProfile;

/** Título y descripción propios. El nombre y los grados no. */
final class UpdateOwnTeacherProfileAction
{
    public function execute(User $teacher, ?string $title, ?string $bio): void
    {
        abort_unless($teacher->hasRole('teacher'), 403);

        TeacherProfile::updateOrCreate(['user_id' => $teacher->id], [
            'title' => trim((string) $title) ?: null,
            'bio' => trim((string) $bio) ?: null,
        ]);

        TeacherProfileUpdated::dispatch($teacher);
    }
}
