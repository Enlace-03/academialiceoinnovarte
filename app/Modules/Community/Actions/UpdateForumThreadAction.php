<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Concerns\ValidatesForumThread;
use App\Modules\Community\Events\ForumThreadUpdated;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Support\ForumKinds;
use Illuminate\Support\Facades\DB;

/** El tipo de hilo y el proyecto no cambian. La audiencia de un hilo sin proyecto, sí. */
final class UpdateForumThreadAction
{
    use ValidatesForumThread;

    /**
     * @param  array<int, array{type: string, file?: \Illuminate\Http\UploadedFile, url?: string}>  $files
     * @param  array<int, int>  $removeIds  adjuntos de este hilo que se quitan
     */
    public function execute(User $actor, ForumThread $thread, array $data, array $files = [], array $removeIds = []): ForumThread
    {
        $closesOn = $data['closes_on'] ?? null;
        $unchanged = $closesOn === $thread->closes_on?->toDateString();

        $attributes = [
            'title' => trim($data['title']),
            'description' => ($data['description'] ?? null) ?: null,
            'category' => $this->assertCategory($data['category'] ?? $thread->category, $thread->kind),
            // Una fecha ya guardada no se vuelve a validar contra hoy.
            'closes_on' => $unchanged ? $thread->closes_on : $this->assertClosingDate($closesOn, $thread->kind),
        ];

        if ($thread->kind !== ForumKinds::PROJECT) {
            $attributes['cycle_id'] = $data['cycle_id'] ?? null;
            $attributes['school_grade_id'] = $data['school_grade_id'] ?? null;
        }

        app(StoreCommunityAttachmentsAction::class)->within(
            fn (StoreCommunityAttachmentsAction $store) => DB::transaction(function () use ($thread, $attributes, $files, $removeIds, $store): void {
                $thread->update($attributes);

                // Una portada nueva reemplaza a la anterior. Los archivos se conservan en disco.
                $replacesCover = collect($files)->contains(fn (array $f) => $f['type'] === 'cover');
                $thread->attachments()
                    ->where(fn ($q) => $q->whereIn('id', $removeIds)->when($replacesCover, fn ($c) => $c->orWhere('type', 'cover')))
                    ->delete();

                $store->execute($thread, $files, (int) $thread->attachments()->max('order') + 1);
            })
        );

        ForumThreadUpdated::dispatch($thread, $actor);

        return $thread;
    }
}
