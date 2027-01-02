<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

use App\Models\User;
use App\Modules\Community\Models\ChatMessage;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Models\DirectMessage;
use App\Modules\Community\Models\PrivateChatMessage;
use App\Modules\Community\Models\PrivateChatThread;
use App\Modules\Institution\Models\Group;
use App\Modules\Institution\Models\SchoolGrade;
use Illuminate\Support\Facades\Gate;

/**
 * Lee, escribe y modera, igual para las tres fuentes de mensajes. Cada
 * respuesta sale de la Policy de su fuente.
 */
final class ChatAccess
{
    /** Quien participa o, en los grupos, quien modera. La supervisión va aparte. */
    public static function reads(User $user, DirectConversation|PrivateChatThread|Group|SchoolGrade $chat): bool
    {
        return match (true) {
            $chat instanceof DirectConversation => Gate::forUser($user)->allows('view', $chat),
            $chat instanceof PrivateChatThread => self::writes($user, $chat),
            default => Gate::forUser($user)->allows('readRoom', [ChatMessage::class, $chat]),
        };
    }

    public static function writes(User $user, DirectConversation|PrivateChatThread|Group|SchoolGrade $chat): bool
    {
        return match (true) {
            $chat instanceof DirectConversation => Gate::forUser($user)->allows('send', $chat),
            $chat instanceof PrivateChatThread => $user->is_active && $chat->project !== null
                && Gate::forUser($user)->allows('create', [PrivateChatThread::class, $chat->project, $chat->type, $chat->student, $chat->team]),
            default => Gate::forUser($user)->allows('participate', [ChatMessage::class, $chat]),
        };
    }

    public static function moderates(User $user, DirectConversation|PrivateChatThread|Group|SchoolGrade $chat): bool
    {
        return match (true) {
            $chat instanceof DirectConversation => Gate::forUser($user)->allows('moderate', $chat),
            $chat instanceof PrivateChatThread => $user->checkPermissionTo('private_chats.moderate'),
            default => GroupChats::moderates($user),
        };
    }

    /** Un adjunto se ve si se ve su mensaje; el de un mensaje oculto, solo quien modera. */
    public static function seesMessage(User $user, DirectMessage|ChatMessage|PrivateChatMessage $message): bool
    {
        $chat = match (true) {
            $message instanceof DirectMessage => $message->conversation,
            $message instanceof PrivateChatMessage => $message->thread,
            default => $message->group ?? $message->schoolGrade,
        };

        if ($chat === null) {
            return false;
        }

        $supervises = match (true) {
            $chat instanceof DirectConversation => Gate::forUser($user)->allows('supervise', $chat),
            $chat instanceof PrivateChatThread => $user->checkPermissionTo('private_chats.view.all'),
            default => false,
        };

        if (! $supervises && ! self::reads($user, $chat)) {
            return false;
        }

        return ! $message->is_hidden || self::moderates($user, $chat);
    }
}
