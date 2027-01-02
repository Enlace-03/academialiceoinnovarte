<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Events\StaffPostReplyCreated;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Models\StaffPostReply;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** La autorización la hace quien llama, con StaffPostPolicy::reply(). */
final class ReplyToStaffPostAction
{
    private const MAX_ATTACHMENTS = 4;

    /** @param  array{content?: ?string, photos?: array, documents?: array, parent_reply_id?: ?int}  $data */
    public function execute(StaffPost $post, User $author, array $data): StaffPostReply
    {
        if ($post->isClosed()) {
            throw ValidationException::withMessages(['content' => 'Esta publicación ya cerró.']);
        }

        $content = trim((string) ($data['content'] ?? ''));
        $files = [];

        foreach (['photos' => 'photo', 'documents' => 'document'] as $key => $type) {
            foreach ($data[$key] ?? [] as $file) {
                $files[] = ['type' => $type, 'file' => $file];
            }
        }

        if ($content === '' && $files === []) {
            throw ValidationException::withMessages(['content' => 'Escribe un mensaje o agrega un archivo.']);
        }

        if (mb_strlen($content) > 2000) {
            throw ValidationException::withMessages(['content' => 'Máximo 2000 caracteres.']);
        }

        if (count($files) > self::MAX_ATTACHMENTS) {
            throw ValidationException::withMessages(['files' => 'Máximo '.self::MAX_ATTACHMENTS.' adjuntos.']);
        }

        $parentId = $data['parent_reply_id'] ?? null;

        if ($parentId !== null) {
            // Un solo nivel, y siempre dentro de esta publicación.
            $parent = $post->replies()->where('is_hidden', false)->whereNull('parent_reply_id')->find($parentId);

            if ($parent === null) {
                throw ValidationException::withMessages(['parent_reply_id' => 'No puedes responder a ese mensaje.']);
            }
        }

        $reply = app(StoreCommunityAttachmentsAction::class)->within(
            fn (StoreCommunityAttachmentsAction $store) => DB::transaction(function () use ($post, $author, $content, $parentId, $files, $store): StaffPostReply {
                $reply = $post->replies()->create([
                    'user_id' => $author->id,
                    'parent_reply_id' => $parentId,
                    'content' => $content !== '' ? $content : null,
                ]);
                $store->execute($reply, $files);

                return $reply;
            })
        );

        StaffPostReplyCreated::dispatch($reply);

        return $reply;
    }
}
