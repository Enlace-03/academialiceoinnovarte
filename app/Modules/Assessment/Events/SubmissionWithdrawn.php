<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Events;

use App\Modules\Assessment\Models\Submission;
use Illuminate\Queue\SerializesModels;

/** El estudiante anuló su entrega: vuelve a ser un borrador. */
final class SubmissionWithdrawn
{
    use SerializesModels;

    public function __construct(public readonly Submission $submission) {}
}
