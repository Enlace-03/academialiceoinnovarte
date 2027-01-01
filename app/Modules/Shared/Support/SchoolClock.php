<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support;

use Carbon\CarbonImmutable;

/**
 * Hoy en el colegio. La app corre en UTC: de noche ya sería mañana. Las fechas
 * guardadas están en UTC: compara siempre con toDateString(), nunca objetos.
 */
final class SchoolClock
{
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config('innovartec.timezone'))->startOfDay();
    }
}
