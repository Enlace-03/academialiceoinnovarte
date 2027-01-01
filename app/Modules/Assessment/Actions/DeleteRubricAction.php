<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Events\RubricDeleted;
use App\Modules\Assessment\Models\Rubric;
use Illuminate\Support\Facades\Gate;

/** Borrado lógico: donde ya se usaba sigue sirviendo para evaluar. */
final class DeleteRubricAction
{
    public function execute(User $actor, Rubric $rubric): void
    {
        Gate::forUser($actor)->authorize('delete', $rubric);

        $rubric->delete();

        RubricDeleted::dispatch($rubric);
    }
}
