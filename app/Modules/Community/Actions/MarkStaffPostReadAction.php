<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Models\StaffPost;

/** Solo se cuenta la lectura de los docentes, y no la de quien publicó. */
final class MarkStaffPostReadAction
{
    public function execute(StaffPost $post, User $reader): void
    {
        if (! $reader->hasRole('teacher') || $reader->id === $post->created_by_user_id) {
            return;
        }

        $receipt = $post->receipts()->firstOrNew(['user_id' => $reader->id]);

        if ($receipt->read_at === null) {
            $receipt->read_at = now();
            $receipt->save();
        }
    }
}
