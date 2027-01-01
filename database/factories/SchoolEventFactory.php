<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Community\Models\SchoolEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolEvent>
 */
class SchoolEventFactory extends Factory
{
    protected $model = SchoolEvent::class;

    public function definition(): array
    {
        $date = SchoolEvent::today()->addDays(10)->toDateString();

        return [
            'created_by_user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'type' => 'actividad',
            'start_date' => $date,
            'end_date' => $date,
            'for_teachers' => true,
            'for_families' => true,
            'for_students' => true,
        ];
    }

    public function on(string $start, ?string $end = null): static
    {
        return $this->state(['start_date' => $start, 'end_date' => $end ?? $start]);
    }
}
