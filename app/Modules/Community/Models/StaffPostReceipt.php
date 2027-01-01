<?php

declare(strict_types=1);

namespace App\Modules\Community\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lectura y asistencia: una fila por persona y publicación. */
#[Fillable(['staff_post_id', 'user_id', 'read_at', 'attendance', 'answered_at'])]
class StaffPostReceipt extends Model
{
    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'answered_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
