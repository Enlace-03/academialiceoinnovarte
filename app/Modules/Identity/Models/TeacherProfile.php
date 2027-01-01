<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Models\User;
use App\Modules\Institution\Models\ThinkingField;
use Database\Factories\TeacherProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'title', 'bio', 'thinking_field_id'])]
class TeacherProfile extends Model
{
    use HasFactory;

    protected static function newFactory(): TeacherProfileFactory
    {
        return TeacherProfileFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function thinkingField(): BelongsTo
    {
        return $this->belongsTo(ThinkingField::class);
    }
}
