<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Models\User;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Support\AcademicYear;
use Database\Factories\TeacherGradeAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'school_grade_id', 'year', 'is_director'])]
class TeacherGradeAssignment extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['is_director' => 'boolean', 'year' => 'integer'];
    }

    protected static function newFactory(): TeacherGradeAssignmentFactory
    {
        return TeacherGradeAssignmentFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schoolGrade(): BelongsTo
    {
        return $this->belongsTo(SchoolGrade::class);
    }

    /** Asignaciones del año actual de docentes que siguen activos. */
    public function scopeCurrent(Builder $query): void
    {
        $query->where('year', AcademicYear::current())
            ->whereHas('user', fn (Builder $user) => $user->where('is_active', true)->role('teacher'));
    }

    public static function directorOf(?int $schoolGradeId): ?User
    {
        if ($schoolGradeId === null) {
            return null;
        }

        return self::query()->current()->where('school_grade_id', $schoolGradeId)
            ->where('is_director', true)->with('user')->first()?->user;
    }
}
