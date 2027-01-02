<?php

declare(strict_types=1);

namespace App\Modules\Community\Models;

use Database\Factories\CommunityAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Portadas, material de foros y mesas, documentos y links de una respuesta, y
 * todo lo de las publicaciones. Las fotos de una respuesta de foro siguen en
 * forum_post_photos.
 */
#[Fillable(['attachable_type', 'attachable_id', 'type', 'file_disk', 'file_path', 'original_filename', 'url', 'is_youtube', 'order'])]
class CommunityAttachment extends Model
{
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return ['is_youtube' => 'boolean'];
    }

    protected static function newFactory(): CommunityAttachmentFactory
    {
        return CommunityAttachmentFactory::new();
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    /** Lo que se muestra como nombre del adjunto. Un link dice a qué dominio lleva. */
    public function label(): string
    {
        if ($this->type === 'link') {
            return (string) (parse_url((string) $this->url, PHP_URL_HOST) ?: $this->url);
        }

        return $this->original_filename ?? 'Archivo';
    }
}
