<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

use Illuminate\Support\HtmlString;

/** Texto de un mensaje: todo escapado, y solo las direcciones http(s) como enlace. */
final class MessageText
{
    public static function html(?string $text): HtmlString
    {
        $parts = preg_split('~(https?://[^\s<>"\']+[^\s<>"\'.,;:!?)\]])~iu', (string) $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $html = '';

        foreach ($parts as $i => $part) {
            $safe = e($part);
            // Las posiciones impares son las direcciones capturadas.
            $html .= $i % 2 === 1
                ? '<a href="'.$safe.'" target="_blank" rel="noopener noreferrer nofollow" class="underline">'.$safe.'</a>'
                : $safe;
        }

        return new HtmlString($html);
    }
}
