<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Concerns\ValidatesStaffPost;
use App\Modules\Community\Events\StaffPostPublished;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\StaffPostTypes;
use Illuminate\Support\Facades\DB;

/**
 * La autorización la hace quien llama, con StaffPostPolicy::create(). Una
 * reunión crea además su evento del calendario, que es el que avisa.
 */
final class CreateStaffPostAction
{
    use ValidatesStaffPost;

    public function execute(User $author, array $data): StaffPost
    {
        $attributes = $this->validated($data, (string) ($data['type'] ?? ''));

        $targets = $this->validatedTargets($data, $attributes['audience']);

        $post = DB::transaction(function () use ($author, $attributes, $targets): StaffPost {
            $eventId = StaffPostTypes::isMeeting($attributes['type'])
                ? app(CreateSchoolEventAction::class)->execute($author, $this->eventData($attributes))->id
                : null;

            $post = StaffPost::create($attributes + ['school_event_id' => $eventId, 'created_by_user_id' => $author->id]);
            $post->targets()->createMany($targets);

            return $post;
        });

        StaffPostPublished::dispatch($post, $author);

        return $post;
    }
}
