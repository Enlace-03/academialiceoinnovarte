<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\StaffPostAudience;

/** Se cuenta la lectura de los destinatarios, no la de quien publicó ni la de quien administra. */
final class MarkStaffPostReadAction
{
    public function execute(StaffPost $post, User $reader): void
    {
        $counts = StaffPostAudience::includes($reader, $post)
            && ($post->audience === 'directors' || ! StaffPostAudience::manages($reader));

        if (! $counts || $reader->id === $post->created_by_user_id) {
            return;
        }

        $receipt = $post->receipts()->firstOrNew(['user_id' => $reader->id]);

        if ($receipt->read_at === null) {
            $receipt->read_at = now();
            $receipt->save();
        }
    }
}
