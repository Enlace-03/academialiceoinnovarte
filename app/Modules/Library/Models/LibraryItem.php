<?php

declare(strict_types=1);

namespace App\Modules\Library\Models;

use App\Models\User;
use App\Modules\Institution\Models\Cycle;
use Database\Factories\LibraryItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'type', 'section', 'slot', 'topic', 'cycle_id', 'school_year', 'title', 'description', 'performer', 'lyrics', 'url',
    'file_disk', 'file_path', 'original_filename', 'mime_type', 'file_size',
    'for_teachers', 'for_students', 'for_families', 'created_by_user_id', 'author_kind',
    'status', 'review_note', 'reviewed_by_user_id', 'reviewed_at',
])]
class LibraryItem extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public const TYPES = ['documento', 'video', 'cancion', 'imagen', 'link'];

    public const SECTIONS = ['general', 'institucional', 'pedagogico', 'abp', 'taller', 'catedra', 'meta'];

    public const OFFICIAL_SECTIONS = ['institucional', 'pedagogico', 'meta'];

    public const PUBLISHED = 'publicado';

    public const IN_REVIEW = 'en_revision';

    public const REJECTED = 'no_aprobado';

    protected function casts(): array
    {
        return [
            'for_teachers' => 'boolean',
            'for_students' => 'boolean',
            'for_families' => 'boolean',
            'file_size' => 'integer',
            'school_year' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function newFactory(): LibraryItemFactory
    {
        return LibraryItemFactory::new();
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    /** Documento del colegio: lo administran los directivos, no su autor. */
    public function isOfficial(): bool
    {
        return $this->slot !== null || in_array($this->section, self::OFFICIAL_SECTIONS, true);
    }

    public function isPublished(): bool
    {
        return $this->status === self::PUBLISHED;
    }

    /** Solo los PDF se pueden ver en la página; Office se descarga. */
    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    /** Misma regla que LibraryItemPolicy::view(); un test compara las dos. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->hasRole('super_admin') || $user->checkPermissionTo('library.official.manage')) {
            return;
        }

        $query->where(function (Builder $any) use ($user): void {
            $any->where('created_by_user_id', $user->id);

            if ($user->checkPermissionTo('library.review')) {
                $any->orWhere('author_kind', 'estudiante');
            }

            foreach (['teacher' => 'for_teachers', 'student' => 'for_students', 'parent' => 'for_families'] as $role => $column) {
                if ($user->hasRole($role)) {
                    $any->orWhere(fn (Builder $q) => $q->where('status', self::PUBLISHED)->where($column, true)
                        ->when($role !== 'teacher', fn (Builder $r) => $r->where('section', '!=', 'meta')));
                }
            }
        });
    }

    /** Cambia si cambia algo de lo que revisa el docente. */
    public function contentVersion(): string
    {
        return sha1(json_encode($this->only([
            'title', 'description', 'performer', 'lyrics', 'url', 'file_path', 'for_teachers', 'for_students', 'for_families',
        ])));
    }

    /** Trabajo de un estudiante que no es hijo de este acudiente. */
    private function hidesAuthorFrom(User $viewer): bool
    {
        return $this->author_kind === 'estudiante' && $this->created_by_user_id !== $viewer->id
            && $viewer->hasRole('parent') && ! $viewer->children()->whereKey($this->created_by_user_id)->exists();
    }

    /** El nombre del archivo suele llevar el del estudiante: a otras familias les llega el título. */
    public function fileNameFor(User $viewer): string
    {
        return $this->hidesAuthorFrom($viewer)
            ? $this->title.'.'.pathinfo((string) $this->file_path, PATHINFO_EXTENSION)
            : (string) $this->original_filename;
    }

    /** Un acudiente nunca recibe el nombre de un estudiante que no sea su hijo. */
    public function authorLabel(User $viewer): string
    {
        if ($this->created_by_user_id === $viewer->id) {
            return 'tú';
        }

        $author = $this->createdBy;

        if ($author === null) {
            return 'el colegio';
        }

        if ($this->hidesAuthorFrom($viewer)) {
            $grade = $author->schoolGrade?->name;

            return $grade !== null ? "Estudiante de {$grade}" : 'un estudiante';
        }

        return $author->name;
    }

    public function host(): string
    {
        return preg_replace('/^www\./', '', (string) parse_url((string) $this->url, PHP_URL_HOST));
    }
}
