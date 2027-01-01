<?php

declare(strict_types=1);

namespace App\Modules\Library\Support;

/** Colores y nombres de cada tipo de recurso. Las clases van completas para que Tailwind las vea. */
final class LibraryPalette
{
    public const TYPES = [
        'documento' => ['label' => 'Documento', 'plural' => 'Documentos', 'slug' => 'documentos', 'icon' => 'doc', 'open' => 'Abrir',
            'tile' => 'border-innov-orange bg-innov-orange-soft', 'text' => 'text-innov-orange', 'button' => 'bg-innov-orange text-innov-ink', 'soft' => 'bg-innov-orange-soft',
            'search' => 'Buscar documento', 'empty' => 'Todavía no hay documentos.', 'emptyOwn' => 'Todavía no has subido documentos.'],
        'video' => ['label' => 'Video', 'plural' => 'Videos', 'slug' => 'videos', 'icon' => 'video', 'open' => 'Ver video',
            'tile' => 'border-innov-blue bg-innov-blue-soft', 'text' => 'text-innov-blue', 'button' => 'bg-innov-blue-ink text-white', 'soft' => 'bg-innov-blue-soft',
            'search' => 'Buscar video', 'empty' => 'Todavía no hay videos.', 'emptyOwn' => 'Todavía no has subido videos.'],
        'cancion' => ['label' => 'Canción', 'plural' => 'Canciones', 'slug' => 'canciones', 'icon' => 'music', 'open' => 'Escuchar',
            'tile' => 'border-innov-green bg-innov-green-soft', 'text' => 'text-innov-green-ink', 'button' => 'bg-innov-green text-innov-ink', 'soft' => 'bg-innov-green-soft',
            'search' => 'Buscar canción', 'empty' => 'Todavía no hay canciones.', 'emptyOwn' => 'Todavía no has subido canciones.'],
        'imagen' => ['label' => 'Imagen', 'plural' => 'Imágenes', 'slug' => 'imagenes', 'icon' => 'image', 'open' => 'Abrir',
            'tile' => 'border-innov-purple bg-innov-purple-soft', 'text' => 'text-innov-purple', 'button' => 'bg-innov-purple text-white', 'soft' => 'bg-innov-purple-soft',
            'search' => 'Buscar imagen', 'empty' => 'Todavía no hay imágenes.', 'emptyOwn' => 'Todavía no has subido imágenes.'],
        'link' => ['label' => 'Link', 'plural' => 'Links', 'slug' => 'links', 'icon' => 'link', 'open' => 'Abrir',
            'tile' => 'border-innov-red bg-innov-red-soft', 'text' => 'text-innov-red', 'button' => 'bg-innov-red text-white', 'soft' => 'bg-innov-red-soft',
            'search' => 'Buscar link', 'empty' => 'Todavía no hay links.', 'emptyOwn' => 'Todavía no has subido links.'],
    ];

    public const SECTIONS = ['general' => 'General', 'abp' => 'ABP', 'taller' => 'Talleres de tiempo libre', 'catedra' => 'Cátedra de desarrollo'];

    public static function typeForSlug(string $slug): ?string
    {
        foreach (self::TYPES as $type => $info) {
            if ($info['slug'] === $slug) {
                return $type;
            }
        }

        return null;
    }
}
