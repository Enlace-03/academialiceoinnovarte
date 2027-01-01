<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Events\RubricUpdated;
use App\Modules\Assessment\Models\Rubric;
use App\Modules\Assessment\Support\RubricData;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Con evaluaciones guardadas se corrigen los textos, pero no se agregan ni
 * quitan criterios: cambiaría el sentido de lo ya evaluado.
 */
final class UpdateRubricAction
{
    public function execute(User $actor, Rubric $rubric, array $data): void
    {
        Gate::forUser($actor)->authorize('update', $rubric);

        $attributes = RubricData::attributes($data);
        $criteria = RubricData::criteria($data['criteria'] ?? []);

        DB::transaction(function () use ($rubric, $attributes, $criteria): void {
            $current = $rubric->criteria()->lockForUpdate()->get()->keyBy('id');
            $kept = collect($criteria)->pluck('id')->filter()->map(fn ($id) => (int) $id)->unique();

            if ($kept->diff($current->keys())->isNotEmpty()) {
                throw ValidationException::withMessages(['criteria' => 'Un criterio no es de esta rúbrica.']);
            }

            $changesSet = $kept->count() !== $current->count() || count($criteria) !== $current->count();

            if ($changesSet && $rubric->hasEvaluations()) {
                throw ValidationException::withMessages([
                    'criteria' => 'Esta rúbrica ya tiene evaluaciones: puedes corregir los textos, pero no agregar ni quitar criterios.',
                ]);
            }

            $rubric->update($attributes);

            foreach ($criteria as $criterion) {
                $values = Arr::except($criterion, 'id');

                if ($criterion['id'] === null) {
                    $rubric->criteria()->create($values);
                } else {
                    $current[(int) $criterion['id']]->update($values);
                }
            }

            $current->except($kept->all())->each->delete();
        });

        RubricUpdated::dispatch($rubric);
    }
}
