<?php

declare(strict_types=1);

namespace App\Modules\Community\Events;

use App\Models\User;
use App\Modules\Community\Models\StaffPost;
use Illuminate\Foundation\Events\Dispatchable;

final class StaffPostPublished
{
    use Dispatchable;

    /**
     * Solo quienes entraron al cambiar destinatarios. Con valor por defecto para
     * que los trabajos encolados antes de existir esta propiedad no fallen.
     *
     * @var array<int, int>|null
     */
    public ?array $onlyUserIds = null;

    /** @param  array<int, int>|null  $onlyUserIds */
    public function __construct(public readonly StaffPost $post, public readonly User $actor, ?array $onlyUserIds = null)
    {
        $this->onlyUserIds = $onlyUserIds;
    }
}
