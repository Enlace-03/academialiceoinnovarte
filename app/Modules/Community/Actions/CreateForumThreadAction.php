<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Concerns\ValidatesForumThread;
use App\Modules\Community\Events\ForumThreadCreated;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Support\ForumKinds;
use App\Modules\Project\Models\Project;
use Illuminate\Support\Facades\DB;

/**
 * La autorización la hace quien llama, con ForumThreadPolicy::create(). Con
 * proyecto, la audiencia es la del proyecto. Sin él, la de cycle_id o
 * school_grade_id (ninguno de los dos: todos).
 */
final class CreateForumThreadAction
{
    use ValidatesForumThread;

    /** @param  array<int, array{type: string, file?: \Illuminate\Http\UploadedFile, url?: string}>  $files */
    public function execute(User $creator, array $data, ?Project $project = null, array $files = []): ForumThread
    {
        $kind = $project !== null
            ? ForumKinds::PROJECT
            : (($data['kind'] ?? null) === ForumKinds::TABLE ? ForumKinds::TABLE : ForumKinds::OPEN);

        $attributes = [
            'kind' => $kind,
            'project_id' => $project?->id,
            'phase_id' => $project === null ? null : $project->phases()->whereKey($data['phase_id'] ?? 0)->value('id'),
            'cycle_id' => $project === null ? ($data['cycle_id'] ?? null) : null,
            'school_grade_id' => $project === null ? ($data['school_grade_id'] ?? null) : null,
            'category' => $this->assertCategory($data['category'] ?? null, $kind),
            'created_by' => $creator->id,
            'title' => trim($data['title']),
            'description' => ($data['description'] ?? null) ?: null,
            'closes_on' => $this->assertClosingDate($data['closes_on'] ?? null, $kind),
        ];

        $thread = app(StoreCommunityAttachmentsAction::class)->within(
            fn (StoreCommunityAttachmentsAction $store) => DB::transaction(function () use ($attributes, $files, $store): ForumThread {
                $thread = ForumThread::create($attributes);
                $store->execute($thread, $files);

                return $thread;
            })
        );

        ForumThreadCreated::dispatch($thread, $creator);

        return $thread;
    }
}
