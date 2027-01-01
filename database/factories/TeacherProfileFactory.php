<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Identity\Models\TeacherProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TeacherProfile> */
class TeacherProfileFactory extends Factory
{
    protected $model = TeacherProfile::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'title' => 'Licenciatura en Artes', 'bio' => fake()->sentence()];
    }
}
