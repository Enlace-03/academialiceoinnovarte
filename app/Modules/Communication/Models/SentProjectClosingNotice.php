<?php

declare(strict_types=1);

namespace App\Modules\Communication\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Marca de envío: evita repetir el aviso; si la fecha cambia, vuelve a salir. */
#[Fillable(['project_id', 'closes_on', 'threshold_days', 'sent_at'])]
class SentProjectClosingNotice extends Model
{
    protected function casts(): array
    {
        return ['closes_on' => 'date', 'sent_at' => 'datetime'];
    }
}
