<?php

declare(strict_types=1);

namespace App\Modules\Community\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Un docente o estudiante elegido (user_id), o un grado (school_grade_id). */
#[Fillable(['staff_post_id', 'user_id', 'school_grade_id'])]
class StaffPostTarget extends Model
{
    public $timestamps = false;
}
