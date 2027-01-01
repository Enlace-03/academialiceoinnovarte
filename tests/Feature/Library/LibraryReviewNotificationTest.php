<?php

namespace Tests\Feature\Library;

use App\Modules\Communication\Notifications\LibraryItemReviewedNotification;
use App\Modules\Library\Actions\ReviewLibraryItemAction;
use App\Modules\Library\Models\LibraryItem;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

class LibraryReviewNotificationTest extends LibraryTestCase
{
    public function test_only_the_author_is_told_without_email(): void
    {
        Notification::fake();
        $student = $this->user('student');
        $other = $this->user('student');
        $item = LibraryItem::factory()->fromStudent($student)->create();
        app(ReviewLibraryItemAction::class)->execute($this->user('teacher'), $item, true);

        Notification::assertSentTo($student, LibraryItemReviewedNotification::class, function ($notification, $channels) use ($student) {
            $data = $notification->toArray($student);

            return $channels === ['database'] && $data['type'] === 'library_item_approved' && str_contains($data['action_url'], '/biblioteca/recurso/');
        });
        Notification::assertNotSentTo($other, LibraryItemReviewedNotification::class);
    }

    public function test_nothing_for_a_deleted_item(): void
    {
        Notification::fake();
        Mail::fake();
        $item = LibraryItem::factory()->fromStudent($this->user('student'))->create();
        $item->delete();

        app(\App\Modules\Communication\Listeners\NotifyLibraryItemReviewed::class)
            ->handle(new \App\Modules\Library\Events\LibraryItemReviewed($item, $this->user('teacher')));

        Notification::assertNothingSent();
    }
}
