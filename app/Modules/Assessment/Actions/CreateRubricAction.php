<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Events\RubricCreated;
use App\Modules\Assessment\Models\Rubric;
use App\Modules\Assessment\Support\RubricData;
use App\Modules\Institution\Models\Institution;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CreateRubricAction
{
    public function execute(User $actor, array $data): Rubric
    {
        Gate::forUser($actor)->authorize('create', Rubric::class);

        $attributes = RubricData::attributes($data);
        $criteria = RubricData::criteria($data['criteria'] ?? []);

        $rubric = DB::transaction(function () use ($actor, $attributes, $criteria): Rubric {
            $rubric = Rubric::create([
                ...$attributes,
                'institution_id' => Institution::query()->value('id'),
                'created_by_user_id' => $actor->id,
            ]);

            foreach ($criteria as $criterion) {
                $rubric->criteria()->create(Arr::except($criterion, 'id'));
            }

            return $rubric;
        });

        RubricCreated::dispatch($rubric);

        return $rubric;
    }
}
