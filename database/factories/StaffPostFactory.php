<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Database\Eloquent\Factories\Factory;

class StaffPostFactory extends Factory
{
    protected $model = StaffPost::class;

    public function definition(): array
    {
        return [
            'type' => 'publicacion',
            'title' => fake()->sentence(4),
            'message' => fake()->paragraph(),
            'closes_on' => SchoolClock::today()->addDays(10)->toDateString(),
            'created_by_user_id' => User::factory(),
        ];
    }
}
