<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Modules\Community\Models\StaffPost;

/** La autorización la hace quien llama, con StaffPostPolicy::close(). */
final class CloseStaffPostAction
{
    public function execute(StaffPost $post): void
    {
        $post->update(['closed_at' => now()]);
    }
}
