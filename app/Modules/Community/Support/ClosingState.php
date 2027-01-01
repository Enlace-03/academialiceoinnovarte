<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

use App\Modules\Shared\Support\SchoolClock;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Abierto, por cerrar o cerrado, según la hora de Colombia. */
final class ClosingState
{
    public static function isClosed(?CarbonInterface $closesOn, ?CarbonInterface $closedAt, ?CarbonInterface $cancelledAt = null): bool
    {
        return $closedAt !== null
            || $cancelledAt !== null
            || ($closesOn !== null && $closesOn->toDateString() < SchoolClock::today()->toDateString());
    }

    /** @return array{key: string, label: string} */
    public static function describe(?CarbonInterface $closesOn, ?CarbonInterface $closedAt, ?CarbonInterface $cancelledAt = null): array
    {
        if ($cancelledAt !== null) {
            return ['key' => 'cancelled', 'label' => 'Cancelada'];
        }

        if (self::isClosed($closesOn, $closedAt)) {
            return ['key' => 'closed', 'label' => 'Cerrado'];
        }

        if ($closesOn !== null) {
            $days = (int) CarbonImmutable::parse(SchoolClock::today()->toDateString())
                ->diffInDays(CarbonImmutable::parse($closesOn->toDateString()));

            if ($days <= 3) {
                return ['key' => 'closing', 'label' => match ($days) {
                    0 => 'Cierra hoy',
                    1 => 'Cierra mañana',
                    default => "Cierra en {$days} días",
                }];
            }
        }

        return ['key' => 'open', 'label' => 'Abierto'];
    }
}
