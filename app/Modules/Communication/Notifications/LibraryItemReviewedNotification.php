<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use App\Modules\Library\Models\LibraryItem;
use Illuminate\Notifications\Notification;

/** Solo en la campanita, sin correo. */
final class LibraryItemReviewedNotification extends Notification
{
    public function __construct(private readonly LibraryItem $item) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $approved = $this->item->status === LibraryItem::PUBLISHED;

        return [
            'type' => $approved ? 'library_item_approved' : 'library_item_rejected',
            'title' => $this->item->title,
            'note' => $approved ? null : $this->item->review_note,
            'action_url' => route('portal.library.show', $this->item->uuid),
        ];
    }
}
