<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Concerns\StoresSchoolEventFile;
use App\Modules\Community\Events\SchoolEventRescheduled;
use App\Modules\Community\Events\SchoolEventUpdated;
use App\Modules\Community\Models\SchoolEvent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** La autorización la hace quien llama, con SchoolEventPolicy::update(). */
final class UpdateSchoolEventAction
{
    use StoresSchoolEventFile;

    public function execute(User $actor, SchoolEvent $event, array $data, ?UploadedFile $file = null, bool $removeFile = false): SchoolEvent
    {
        $before = $this->schedule($event);
        $startBefore = $event->start_date->toDateString();
        $hadEnded = $event->hasEnded();
        $oldFile = $event->file_path === null ? null : [$event->file_disk, $event->file_path];

        $stored = match (true) {
            $file !== null => $this->storeFile($file),
            $removeFile => ['file_type' => null, 'file_disk' => null, 'file_path' => null, 'original_filename' => null],
            default => [],
        };

        DB::transaction(function () use ($event, $data, $stored, $startBefore): void {
            $event->fill($this->attributes($data) + $stored);

            if ($event->start_date->toDateString() !== $startBefore) {
                $event->reminded_at = null;
            }

            $event->save();
            $event->grades()->sync($this->gradeIds($data));
        });

        $event->unsetRelation('grades');

        // El archivo anterior se borra solo después de guardar bien el cambio.
        if ($stored !== [] && $oldFile !== null) {
            Storage::disk($oldFile[0])->delete($oldFile[1]);
        }

        SchoolEventUpdated::dispatch($event, $actor);

        if ($this->schedule($event->fresh()) !== $before) {
            SchoolEventRescheduled::dispatch($event, $actor, $hadEnded);
        }

        return $event;
    }

    private function schedule(SchoolEvent $event): array
    {
        return [
            $event->start_date->toDateString(),
            $event->end_date->toDateString(),
            substr((string) $event->start_time, 0, 5),
            substr((string) $event->end_time, 0, 5),
        ];
    }
}
