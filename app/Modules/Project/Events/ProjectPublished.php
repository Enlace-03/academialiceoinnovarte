<?php

declare(strict_types=1);

namespace App\Modules\Project\Events;

use App\Modules\Project\Models\Project;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ProjectPublished
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Project $project) {}
}
