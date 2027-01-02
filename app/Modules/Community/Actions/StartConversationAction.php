<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Concerns\ValidatesChatMessage;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Support\ContactDirectory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;

/** Abre (o reutiliza) la conversación entre dos personas con su primer mensaje. No crea conversaciones vacías. */
final class StartConversationAction
{
    use ValidatesChatMessage;

    public function execute(User $from, User $to, array $data): DirectConversation
    {
        if (! app(ContactDirectory::class)->canTalk($from, $to)) {
            throw new AuthorizationException('No puedes escribirle a esta persona.');
        }

        $this->validatedMessage($data);

        $pair = ['user_one_id' => min($from->id, $to->id), 'user_two_id' => max($from->id, $to->id)];

        try {
            $conversation = DirectConversation::firstOrCreate($pair);
        } catch (UniqueConstraintViolationException) {
            // Los dos escribieron a la vez: la otra petición ya la creó.
            $conversation = DirectConversation::where($pair)->firstOrFail();
        }

        app(SendDirectMessageAction::class)->execute($conversation, $from, $data);

        return $conversation;
    }
}
