<?php

declare(strict_types=1);

namespace App\Modules\Communication\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Marca de envío: evita repetir el aviso; si la fecha cambia, vuelve a salir. */
#[Fillable(['expected_evidence_id', 'student_id', 'due_date', 'threshold_days', 'sent_at'])]
class SentActivityReminder extends Model
{
    protected function casts(): array
    {
        return ['due_date' => 'date', 'sent_at' => 'datetime'];
    }
}
