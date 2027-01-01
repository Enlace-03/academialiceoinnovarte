<?php

declare(strict_types=1);

namespace App\Modules\Community\Concerns;

use App\Modules\Community\Support\ForumKinds;
use App\Modules\Shared\Support\SchoolClock;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

trait ValidatesForumThread
{
    /** Fecha de hoy en adelante; en las mesas, máximo 7 días desde hoy. */
    private function assertClosingDate(?string $date, string $kind, bool $required = false): ?string
    {
        if ($date === null || $date === '') {
            if ($required || $kind === ForumKinds::TABLE) {
                throw ValidationException::withMessages(['closes_on' => 'Elige la fecha de cierre.']);
            }

            return null;
        }

        $day = CarbonImmutable::parse($date)->toDateString();
        $today = SchoolClock::today();

        if ($day < $today->toDateString()) {
            throw ValidationException::withMessages(['closes_on' => 'La fecha de cierre no puede ser anterior a hoy.']);
        }

        if ($kind === ForumKinds::TABLE && $day > $today->addDays(ForumKinds::MAX_TABLE_DAYS)->toDateString()) {
            throw ValidationException::withMessages(['closes_on' => 'Una mesa dura como máximo 7 días.']);
        }

        return $day;
    }

    private function assertCategory(?string $category, string $kind): ?string
    {
        if ($kind === ForumKinds::PROJECT) {
            return null;
        }

        $allowed = $kind === ForumKinds::TABLE ? ForumKinds::TABLE_CATEGORIES : ForumKinds::FORUM_CATEGORIES;

        if ($category !== null && ! array_key_exists($category, $allowed)) {
            throw ValidationException::withMessages(['category' => 'Elige un tipo de la lista.']);
        }

        return $category;
    }
}
