<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Models\User;
use Database\Factories\DataAuthorizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['subject_user_id', 'granted_by_user_id', 'type', 'granted', 'recorded_by_user_id', 'policy_version'])]
class DataAuthorization extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    public const TYPES = ['imagen', 'informacion', 'datos', 'publicacion'];

    protected function casts(): array
    {
        return ['granted' => 'boolean'];
    }

    protected static function newFactory(): DataAuthorizationFactory
    {
        return DataAuthorizationFactory::new();
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_user_id');
    }

    /**
     * La respuesta vigente por tipo de $grantedBy sobre $subject. Un tipo sin
     * respuesta no aparece en el arreglo ("Pendiente").
     *
     * @return array<string, self>
     */
    public static function current(User $subject, User $grantedBy): array
    {
        return self::query()
            ->where('subject_user_id', $subject->id)
            ->where('granted_by_user_id', $grantedBy->id)
            ->orderBy('id')
            ->get()
            ->keyBy('type')
            ->all();
    }
}
