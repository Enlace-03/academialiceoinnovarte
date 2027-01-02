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

        $post = DB::transaction(function () use ($author, $attributes): StaffPost {
            $eventId = StaffPostTypes::isMeeting($attributes['type'])
                ? app(CreateSchoolEventAction::class)->execute($author, $this->eventData($attributes))->id
                : null;

            return StaffPost::create($attributes + ['school_event_id' => $eventId, 'created_by_user_id' => $author->id]);
        });

        StaffPostPublished::dispatch($post, $author);

        return $post;
    }
}
