<?php

declare(strict_types=1);

namespace App\Livewire\Assessment\Concerns;

use App\Modules\Assessment\Actions\DeleteRubricAction;
use App\Modules\Assessment\Models\Rubric;
use Livewire\Attributes\Locked;

/** Ventana de eliminar una rúbrica. */
trait DeletesRubrics
{
    #[Locked]
    public ?string $deleting = null;

    private function deletableRubric(string $uuid): Rubric
    {
        $rubric = Rubric::query()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('delete', $rubric);

        return $rubric;
    }

    public function askDelete(string $uuid): void
    {
        $this->deletableRubric($uuid);
        $this->deleting = $uuid;
    }

    public function close(): void
    {
        $this->deleting = null;
    }

    public function delete(): void
    {
        app(DeleteRubricAction::class)->execute(auth()->user(), $this->deletableRubric((string) $this->deleting));
        $this->deleting = null;
        $this->afterRubricDeleted();
    }

    protected function afterRubricDeleted(): void {}
}
