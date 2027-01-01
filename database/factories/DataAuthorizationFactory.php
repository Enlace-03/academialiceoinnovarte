<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Identity\Models\DataAuthorization;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DataAuthorization> */
class DataAuthorizationFactory extends Factory
{
    protected $model = DataAuthorization::class;

    public function definition(): array
    {
        $subject = User::factory();

        return [
            'subject_user_id' => $subject,
            'granted_by_user_id' => User::factory(),
            'type' => 'imagen',
            'granted' => true,
            'policy_version' => config('legal.data_treatment_policy_version'),
        ];
    }
}
