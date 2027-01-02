<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Models\ChatSupervisionView;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Models\PrivateChatThread;

final class RecordSupervisionViewAction
{
    public function execute(User $viewer, DirectConversation|PrivateChatThread $chat): void
    {
        ChatSupervisionView::create([
            'user_id' => $viewer->id,
            'readable_type' => $chat->getMorphClass(),
            'readable_id' => $chat->getKey(),
            'viewed_at' => now(),
        ]);
    }
}
