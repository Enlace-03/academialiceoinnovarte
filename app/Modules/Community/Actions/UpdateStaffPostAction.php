<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Concerns\ValidatesStaffPost;
use App\Modules\Communication\Notifications\StaffPostFamilyMail;
use App\Modules\Community\Events\StaffPostPublished;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\StaffPostAudience;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * La autorización la hace quien llama, con StaffPostPolicy::update(). El tipo
 * no cambia. Si cambia la fecha o la hora de una reunión, las confirmaciones
 * se vacían: quien dijo que sí lo dijo para otro momento.
 */
final class UpdateStaffPostAction
{
    use ValidatesStaffPost;

    /**
     * @param  array<int, array{type: string, file?: \Illuminate\Http\UploadedFile, url?: string}>  $files
     * @param  array<int, int>  $removeAttachmentIds
     */
    public function execute(User $actor, StaffPost $post, array $data, array $files = [], array $removeAttachmentIds = []): StaffPost
    {
        $attributes = $this->validated($data, $post->type, $post);
        // Sin audiencia en $data se conserva la que tiene, con sus elegidos.
        $targets = array_key_exists('audience', $data) ? $this->validatedTargets($data, $attributes['audience']) : null;
        $recipientsBefore = StaffPostAudience::recipients($post)->pluck('users.id')->all();
        $audienceBefore = [$post->audience, StaffPostAudience::targetIds($post)];
        $before = [$post->meeting_date?->toDateString(), substr((string) $post->meeting_time, 0, 5)];
        $eventBefore = [$post->title, ...$before, $post->place, $post->meeting_url, $post->message];

        app(StoreCommunityAttachmentsAction::class)->within(
            fn (StoreCommunityAttachmentsAction $store) => DB::transaction(function () use ($actor, $post, $attributes, $files, $removeAttachmentIds, $before, $eventBefore, $targets, $audienceBefore, $recipientsBefore, $store): void {
                $post->update($attributes);

                if ($targets !== null) {
                    $post->targets()->delete();
                    $post->targets()->createMany($targets);
                }

                $audienceChanged = [$post->audience, StaffPostAudience::targetIds($post)] !== $audienceBefore;

                if ($audienceChanged) {
                    // Quien queda fuera ya no cuenta como confirmado.
                    $post->receipts()->whereNotIn('user_id', StaffPostAudience::recipients($post)->pluck('users.id'))
                        ->update(['attendance' => null, 'answered_at' => null]);
                }
                $post->attachments()->whereKey($removeAttachmentIds)->get()->each->delete();
                $store->execute($post, $files, (int) $post->attachments()->max('order') + 1);

                if (! $post->isMeeting()) {
                    return;
                }

                $after = [$attributes['meeting_date'], $attributes['meeting_time']];

                if ($after !== $before) {
                    $post->receipts()->update(['attendance' => null, 'answered_at' => null]);
                }

                $event = $post->schoolEvent;
                $changed = $audienceChanged
                    || [$attributes['title'], ...$after, $attributes['place'], $attributes['meeting_url'], $attributes['message']] !== $eventBefore;

                if ($changed && $event !== null && ! $event->trashed()) {
                    app(UpdateSchoolEventAction::class)->execute($actor, $event, $this->eventData($attributes));
                }
            })
        );

        $entered = array_values(array_diff(StaffPostAudience::recipients($post)->pluck('users.id')->all(), $recipientsBefore));

        if ($entered !== []) {
            StaffPostPublished::dispatch($post, $actor, $entered);
        }

        $moved = [$post->meeting_date?->toDateString(), substr((string) $post->meeting_time, 0, 5)] !== $before
            || [$post->place, $post->meeting_url] !== [$eventBefore[3], $eventBefore[4]];

        if ($post->isMeeting() && $moved) {
            Notification::send(StaffPostAudience::parents($post)->whereKeyNot([$actor->id, ...$entered])->get(), new StaffPostFamilyMail($post, 'changed'));
        }

        return $post;
    }
}
