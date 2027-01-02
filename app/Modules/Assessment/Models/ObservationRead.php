<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lectura y confirmación de una nota de la agenda: una fila por persona. */
#[Fillable(['observation_id', 'user_id', 'read_at', 'confirmed_at'])]
class ObservationRead extends Model
{
    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'confirmed_at' => 'datetime'];
    }

    public function observation(): BelongsTo
    {
        return $this->belongsTo(Observation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
