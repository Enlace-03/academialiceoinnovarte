<?php

declare(strict_types=1);

namespace App\Modules\Community\Concerns;

use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\StaffPostTypes;
use App\Modules\Shared\Support\SchoolClock;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Campos de una publicación, y cómo se refleja una reunión en el calendario. */
trait ValidatesStaffPost
{
    /** @return array<string, mixed> columnas de staff_posts */
    private function validated(array $data, string $type, ?StaffPost $post = null): array
    {
        $meeting = StaffPostTypes::isMeeting($type);
        $today = SchoolClock::today()->toDateString();

        // En una reunión, "Pueden participar hasta" viene con su fecha.
        if ($meeting && blank($data['closes_on'] ?? null)) {
            $data['closes_on'] = $data['meeting_date'] ?? null;
        }

        // Una fecha que ya pasó se puede conservar, no escoger.
        $future = fn (string $column, mixed $value): array => $post?->{$column}?->toDateString() === $value ? [] : ['after_or_equal:'.$today];

        $rules = [
            'type' => ['required', Rule::in(array_keys(StaffPostTypes::ALL))],
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
            'closes_on' => ['required', 'date_format:Y-m-d', ...$future('closes_on', $data['closes_on'] ?? null)],
        ];

        if ($meeting) {
            $rules['meeting_date'] = ['required', 'date_format:Y-m-d', ...$future('meeting_date', $data['meeting_date'] ?? null)];
            $rules['meeting_time'] = ['required', 'date_format:H:i'];
            $rules['closes_on'][] = 'before_or_equal:meeting_date';

            if ($type === 'reunion_presencial') {
                $rules['place'] = ['required', 'string', 'max:191'];
            } else {
                $rules['meeting_url'] = ['required', 'url:https', 'max:2000'];
            }
        }

        $valid = Validator::make(['type' => $type] + $data, $rules, [
            'type.*' => 'Elige el tipo de publicación.',
            'title.required' => 'Escribe el título.',
            'title.max' => 'El título puede tener máximo 150 caracteres.',
            'message.required' => 'Escribe el mensaje.',
            'closes_on.required' => 'Elige hasta cuándo se puede participar.',
            'closes_on.before_or_equal' => 'No puede ser después de la reunión.',
            'closes_on.*' => 'La fecha debe ser hoy o después.',
            'meeting_date.required' => 'Elige la fecha de la reunión.',
            'meeting_date.*' => 'La fecha de la reunión debe ser hoy o después.',
            'meeting_time.*' => 'Elige la hora.',
            'place.required' => 'Escribe el lugar.',
            'meeting_url.*' => 'Pega el enlace de la reunión, que empiece por https.',
        ])->validate();

        return [
            'type' => $type,
            'title' => trim($valid['title']),
            'message' => trim($valid['message']),
            'closes_on' => $valid['closes_on'],
            'meeting_date' => $valid['meeting_date'] ?? null,
            'meeting_time' => $valid['meeting_time'] ?? null,
            'place' => isset($valid['place']) ? trim($valid['place']) : null,
            'meeting_url' => $valid['meeting_url'] ?? null,
        ];
    }

    /** Datos para las Actions del calendario: solo docentes. */
    private function eventData(array $attributes): array
    {
        $where = (string) ($attributes['place'] ?? $attributes['meeting_url']);
        // El lugar del calendario admite 191 caracteres; un enlace largo va aparte.
        $fits = mb_strlen($where) <= 191;

        return [
            'title' => $attributes['title'],
            'type' => 'reunion',
            'start_date' => $attributes['meeting_date'],
            'start_time' => $attributes['meeting_time'],
            'place' => $fits ? $where : 'Reunión virtual',
            'link_url' => $fits ? null : $where,
            'description' => $attributes['message'],
            'for_teachers' => true,
        ];
    }
}
