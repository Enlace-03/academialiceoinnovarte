<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Modules\Community\Models\StaffPost;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Support\Facades\Validator;

/** La autorización la hace quien llama, con StaffPostPolicy::close(). */
final class ExtendStaffPostAction
{
    public function execute(StaffPost $post, string $closesOn): void
    {
        $rules = ['required', 'date_format:Y-m-d', 'after_or_equal:'.SchoolClock::today()->toDateString()];

        if ($post->isMeeting()) {
            $rules[] = 'before_or_equal:'.$post->meeting_date->toDateString();
        }

        Validator::make(['closes_on' => $closesOn], ['closes_on' => $rules], [
            'closes_on.before_or_equal' => 'No puede ser después de la reunión.',
            'closes_on.*' => 'La fecha debe ser hoy o después.',
        ])->validate();

        $post->update(['closes_on' => $closesOn, 'closed_at' => null]);
    }
}
