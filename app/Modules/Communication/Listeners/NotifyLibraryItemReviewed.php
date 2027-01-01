<?php

declare(strict_types=1);

namespace App\Modules\Communication\Listeners;

use App\Modules\Communication\Notifications\LibraryItemReviewedNotification;
use App\Modules\Library\Events\LibraryItemReviewed;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

final class NotifyLibraryItemReviewed implements ShouldQueueAfterCommit
{
    public function handle(LibraryItemReviewed $event): void
    {
        $author = $event->item->createdBy;

        if ($event->item->trashed() || $author === null || ! $author->is_active) {
            return;
        }

        $author->notify(new LibraryItemReviewedNotification($event->item));
    }
}
