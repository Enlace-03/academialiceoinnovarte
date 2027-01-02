<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Título de un video, con el oEmbed público de YouTube: solo se envía la
 * dirección del video. Si no responde, el link queda sin título.
 */
final class FetchYoutubeTitleAction
{
    public function execute(string $url): ?string
    {
        try {
            $title = Http::timeout(3)->get('https://www.youtube.com/oembed', ['url' => $url, 'format' => 'json'])->json('title');
        } catch (Throwable) {
            return null;
        }

        return is_string($title) && trim($title) !== '' ? mb_substr(trim($title), 0, 191) : null;
    }
}
