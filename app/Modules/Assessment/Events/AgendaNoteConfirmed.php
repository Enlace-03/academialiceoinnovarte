<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Events;

use App\Modules\Assessment\Models\Observation;
use Illuminate\Foundation\Events\Dispatchable;

final class AgendaNoteConfirmed
{
    use Dispatchable;

    public function __construct(public readonly Observation $note) {}
}
