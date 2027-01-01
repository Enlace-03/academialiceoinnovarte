<?php

declare(strict_types=1);

namespace App\Modules\Library\Actions;

use App\Models\User;
use App\Modules\Library\Events\LibraryItemReviewed;
use App\Modules\Library\Models\LibraryItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** La autorización la hace quien llama, con LibraryItemPolicy::review(). */
final class ReviewLibraryItemAction
{
    public function execute(User $reviewer, LibraryItem $item, bool $approved, ?string $note = null): void
    {
        DB::transaction(function () use ($reviewer, $item, $approved, $note): void {
            $locked = LibraryItem::whereKey($item->id)->lockForUpdate()->first();

            if ($locked === null || $locked->status !== LibraryItem::IN_REVIEW) {
                throw ValidationException::withMessages(['review' => 'Otra persona ya revisó este recurso.']);
            }

            $locked->update([
                'status' => $approved ? LibraryItem::PUBLISHED : LibraryItem::REJECTED,
                'review_note' => $approved ? null : mb_substr(trim((string) $note), 0, 300),
                'reviewed_by_user_id' => $reviewer->id,
                'reviewed_at' => now(),
            ]);
            $item->refresh();
        });

        LibraryItemReviewed::dispatch($item, $reviewer);
    }
}
