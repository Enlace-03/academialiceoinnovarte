<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Events;

use App\Modules\Assessment\Models\Rubric;
use Illuminate\Foundation\Events\Dispatchable;

final class RubricDeleted
{
    use Dispatchable;

    public function __construct(public readonly Rubric $rubric) {}
}
