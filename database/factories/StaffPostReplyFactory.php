<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Models\StaffPostReply;
use Illuminate\Database\Eloquent\Factories\Factory;

class StaffPostReplyFactory extends Factory
{
    protected $model = StaffPostReply::class;

    public function definition(): array
    {
        return [
            'staff_post_id' => StaffPost::factory(),
            'user_id' => User::factory(),
            'content' => fake()->sentence(),
        ];
    }
}
