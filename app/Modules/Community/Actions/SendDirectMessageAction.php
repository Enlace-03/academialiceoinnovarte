<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Concerns\ValidatesChatMessage;
use App\Modules\Community\Events\DirectMessageSent;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Models\DirectMessage;
use Illuminate\Support\Facades\DB;

/** La autorización la hace quien llama, con DirectConversationPolicy::send(). */
final class SendDirectMessageAction
{
    use ValidatesChatMessage;

    public function execute(DirectConversation $conversation, User $author, array $data): DirectMessage
    {
        [$content, $files] = $this->validatedMessage($data);

        $message = app(StoreCommunityAttachmentsAction::class)->within(
            fn (StoreCommunityAttachmentsAction $store) => DB::transaction(function () use ($conversation, $author, $content, $files, $store): DirectMessage {
                $message = $conversation->messages()->create(['user_id' => $author->id, 'content' => $content !== '' ? $content : null]);
                $store->execute($message, $files);
                $conversation->update(['last_message_at' => $message->created_at]);

                return $message;
            })
        );

        DirectMessageSent::dispatch($message);

        return $message;
    }
}
