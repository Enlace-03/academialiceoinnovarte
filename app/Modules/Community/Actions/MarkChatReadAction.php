<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Models\ChatRead;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Models\PrivateChatThread;
use App\Modules\Institution\Models\Group;
use App\Modules\Institution\Models\SchoolGrade;

final class MarkChatReadAction
{
    public function execute(User $reader, DirectConversation|PrivateChatThread|Group|SchoolGrade $chat): void
    {
        $messages = match (true) {
            $chat instanceof DirectConversation, $chat instanceof PrivateChatThread => $chat->messages(),
            $chat instanceof Group => $chat->chatMessages(),
            default => $chat->chatMessages(),
        };
        $last = (int) $messages->max('id');

        if ($last === 0) {
            return;
        }

        ChatRead::updateOrCreate(
            ['user_id' => $reader->id, 'readable_type' => $chat->getMorphClass(), 'readable_id' => $chat->getKey()],
            ['last_read_id' => $last],
        );
    }
}
