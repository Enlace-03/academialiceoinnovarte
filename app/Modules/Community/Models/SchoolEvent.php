<?php

declare(strict_types=1);

namespace App\Modules\Community\Models;

use App\Models\User;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Community\Support\StaffPostAudience;
use App\Modules\Shared\Support\SchoolClock;
use Carbon\CarbonImmutable;
use Database\Factories\SchoolEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Evento del calendario escolar. Fechas y horas son la hora de reloj del
 * colegio. Sin grados asociados, aplica a todos.
 */
#[Fillable([
    'created_by_user_id', 'title', 'type', 'start_date', 'end_date', 'start_time', 'end_time',
    'place', 'description', 'for_teachers', 'for_families', 'for_students',
    'file_type', 'file_disk', 'file_path', 'original_filename', 'link_url', 'reminded_at',
])]
class SchoolEvent extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public const TYPES = ['reunion', 'actividad', 'fecha_clave'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'for_teachers' => 'boolean',
            'for_families' => 'boolean',
            'for_students' => 'boolean',
            'reminded_at' => 'datetime',
        ];
    }

    protected static function newFactory(): SchoolEventFactory
    {
        return SchoolEventFactory::new();
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** La reunión de directivos que creó este evento, si la hay. */
    public function staffPost(): HasOne
    {
        return $this->hasOne(StaffPost::class);
    }

    /** La reunión de directivos de la que salió, aunque ya esté eliminada: su audiencia manda. */
    public function meetingPost(): HasOne
    {
        return $this->hasOne(StaffPost::class)->withTrashed();
    }

    public function grades(): BelongsToMany
    {
        return $this->belongsToMany(SchoolGrade::class, 'school_event_grade')->orderBy('level');
    }

    /** Misma regla que SchoolEventPolicy::view(); un test compara las dos. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->hasRole('super_admin') || StaffPostAudience::manages($user)) {
            return;
        }

        if ($user->checkPermissionTo('events.create') || $user->checkPermissionTo('events.update.all')) {
            $query->where(fn (Builder $all) => $all->whereDoesntHave('meetingPost')
                ->orWhereHas('meetingPost', fn (Builder $post) => StaffPostAudience::scope($post, $user)));

            return;
        }

        // Las reuniones de directivos obedecen a su audiencia; lo demás, a los participantes.
        $query->where(fn (Builder $all) => $all
            ->where(fn (Builder $meeting) => $meeting->whereHas('meetingPost', fn (Builder $post) => StaffPostAudience::scope($post, $user)))
            ->orWhere(fn (Builder $plain) => $plain->whereDoesntHave('meetingPost')->where(function (Builder $any) use ($user): void {
            $any->whereRaw('1 = 0');

            if ($user->hasRole('teacher')) {
                $any->orWhere('for_teachers', true);
            }

            if ($user->hasRole('parent')) {
                $grades = $user->children()->active()->pluck('school_grade_id')->filter()->all();
                $any->orWhere(fn (Builder $q) => $q->where('for_families', true)->forGrades($grades));
            }

            if ($user->hasRole('student')) {
                $grades = array_filter([$user->school_grade_id]);
                $any->orWhere(fn (Builder $q) => $q->where('for_students', true)->forGrades($grades));
            }
        })));
    }

    /** Eventos para todos los grados o para alguno de los dados. */
    public function scopeForGrades(Builder $query, array $gradeIds): void
    {
        $query->where(fn (Builder $q) => $q
            ->whereDoesntHave('grades')
            ->orWhereHas('grades', fn (Builder $g) => $g->whereIn('school_grades.id', $gradeIds)));
    }

    /** Hoy en el colegio. La app corre en UTC: de noche ya sería mañana. */
    public static function today(): CarbonImmutable
    {
        return SchoolClock::today();
    }

    public function isMultiDay(): bool
    {
        return $this->start_date->toDateString() !== $this->end_date->toDateString();
    }

    public function hasEnded(): bool
    {
        return $this->end_date->toDateString() < self::today()->toDateString();
    }

    public function countdownLabel(): string
    {
        $today = self::today()->toDateString();
        $start = $this->start_date->toDateString();

        if ($this->hasEnded()) {
            return 'Ya pasó';
        }

        if ($start <= $today) {
            return $this->isMultiDay() ? 'En curso' : 'Es hoy';
        }

        $days = (int) CarbonImmutable::parse($today)->diffInDays(CarbonImmutable::parse($start));

        return $days === 1 ? 'Es mañana' : "Faltan {$days} días";
    }

    public function dateLabel(): string
    {
        $start = $this->start_date->copy()->locale('es');
        $end = $this->end_date->copy()->locale('es');
        $day = 'j \d\e F';

        if (! $this->isMultiDay()) {
            return $start->translatedFormat($day);
        }

        if ($start->year !== $end->year) {
            return $start->translatedFormat($day.' \d\e Y').' al '.$end->translatedFormat($day.' \d\e Y');
        }

        return $start->translatedFormat($start->month === $end->month ? 'j' : $day).' al '.$end->translatedFormat($day);
    }

    public function timeLabel(): string
    {
        if ($this->start_time === null) {
            return 'Todo el día';
        }

        $label = collect([$this->start_time, $this->end_time])->filter()
            ->map(fn (string $time): string => self::clock($time))
            ->join(' a ');

        return $this->isMultiDay() ? "{$label} cada día" : $label;
    }

    private static function clock(string $time): string
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return sprintf('%d:%02d %s', $hour % 12 ?: 12, $minute, $hour < 12 ? 'a. m.' : 'p. m.');
    }

    public function participantsLabel(): string
    {
        $post = $this->meetingPost;

        if ($post !== null) {
            return StaffPostAudience::label($post);
        }

        $families = $this->for_families;
        $students = $this->for_students;
        $grades = $families || $students ? $this->gradesLabel() : '';

        if ($grades === '') {
            $names = array_keys(array_filter([
                'docentes' => $this->for_teachers,
                'estudiantes' => $students && ! $this->for_teachers,
                'familias' => $families,
            ]));

            if ($students && $this->for_teachers) {
                $names[] = 'estudiantes';
            }

            return Str::ucfirst(self::join($names));
        }

        $audience = Str::ucfirst(self::join(array_keys(array_filter(['familias' => $families, 'estudiantes' => $students]))));

        return ($this->for_teachers ? 'Docentes · ' : '')."{$audience} de {$grades}";
    }

    /** Los grados que completan un ciclo se nombran por el ciclo. */
    private function gradesLabel(): string
    {
        $this->loadMissing('grades.cycle.schoolGrades');
        $selected = $this->grades->pluck('id');
        $names = [];

        foreach ($this->grades->groupBy('cycle_id') as $grades) {
            $cycle = $grades->first()->cycle;
            $all = $cycle?->schoolGrades->where('is_active', true)->pluck('id');

            if ($all !== null && $all->isNotEmpty() && $all->diff($selected)->isEmpty()) {
                $names[] = $cycle->name;

                continue;
            }

            array_push($names, ...$grades->pluck('name')->all());
        }

        return self::join($names);
    }

    private static function join(array $names): string
    {
        return collect($names)->join(', ', ' y ');
    }

    public function placeIsUrl(): bool
    {
        return Str::startsWith(Str::lower((string) $this->place), ['http://', 'https://']);
    }

    public function summary(): string
    {
        return collect([
            $this->timeLabel(),
            $this->placeIsUrl() ? 'En línea' : $this->place,
            $this->participantsLabel(),
        ])->filter()->join(' · ');
    }
}
