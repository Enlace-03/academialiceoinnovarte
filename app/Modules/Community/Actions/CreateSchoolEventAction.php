<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Concerns\StoresSchoolEventFile;
use App\Modules\Community\Events\SchoolEventCreated;
use App\Modules\Community\Models\SchoolEvent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** La autorización la hace quien llama, con SchoolEventPolicy::create(). */
final class CreateSchoolEventAction
{
    use StoresSchoolEventFile;

    public function execute(User $author, array $data, ?UploadedFile $file = null): SchoolEvent
    {
        $stored = $file !== null ? $this->storeFile($file) : [];

        $event = DB::transaction(function () use ($author, $data, $stored): SchoolEvent {
            $event = SchoolEvent::create($this->attributes($data) + $stored + ['created_by_user_id' => $author->id]);
            $event->grades()->sync($this->gradeIds($data));

            return $event;
        });

        SchoolEventCreated::dispatch($event, $author);

        return $event;
    }
}
