<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Events\ChatMessageSent;
use App\Modules\Community\Models\ChatMessage;
use App\Modules\Institution\Models\Group;
use App\Modules\Institution\Models\SchoolGrade;

final class SendChatMessageAction
{
    /** De un ciclo (Group) o de un grado (SchoolGrade), nunca de los dos. */
    public function execute(Group|SchoolGrade $room, User $author, string $content): ChatMessage
    {
        $message = ChatMessage::create([
            'group_id' => $room instanceof Group ? $room->id : null,
            'school_grade_id' => $room instanceof SchoolGrade ? $room->id : null,
            'user_id' => $author->id,
            'content' => $content,
        ]);

        event(new ChatMessageSent($message));

        return $message;
    }
}
