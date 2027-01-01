<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Models\StaffPost;
use Illuminate\Validation\ValidationException;

/** La autorización la hace quien llama, con StaffPostPolicy::answer(). */
final class AnswerMeetingAction
{
    public function execute(StaffPost $post, User $teacher, string $attendance): void
    {
        if (! in_array($attendance, ['yes', 'no'], true) || $post->isClosed()) {
            throw ValidationException::withMessages(['attendance' => 'Ya no se puede responder.']);
        }

        $receipt = $post->receipts()->firstOrNew(['user_id' => $teacher->id]);
        $receipt->fill(['attendance' => $attendance, 'answered_at' => now()]);
        $receipt->read_at ??= now();
        $receipt->save();
    }
}
