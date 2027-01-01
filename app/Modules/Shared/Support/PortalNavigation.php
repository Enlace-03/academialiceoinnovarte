<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support;

use App\Models\User;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Support\ProjectTypes;
use Illuminate\Support\Facades\Route;

/** Resuelve el menú del portal (config/portal.php) para un usuario. */
final class PortalNavigation
{
    /** 'student', 'parent', 'teacher', 'director' o null (roles sin escritorio propio). */
    public function roleKey(User $user): ?string
    {
        return match (true) {
            $user->hasRole('student') => 'student',
            $user->hasRole('parent') => 'parent',
            $user->hasAnyRole(['rector', 'coordinator']) => 'director',
            $user->hasRole('teacher') => 'teacher',
            default => null,
        };
    }

    /**
     * @return array<int, array{title: ?string, items: array<int, array{label: string, icon: string, url: string, active: bool, navigate: bool}>}>
     */
    public function sections(User $user): array
    {
        $sections = [];

        foreach (config('portal.menus.'.$this->roleKey($user), []) as $section) {
            $items = array_values(array_filter(array_map(fn (array $item) => $this->resolve($item), $section['items'])));

            if ($items !== []) {
                $sections[] = ['title' => $section['title'], 'loose' => $section['loose'] ?? false, 'items' => $items];
            }
        }

        return $sections;
    }

    /** URL de una pantalla de /academia, o null si la Policy no la permite. */
    public function academicUrl(string $class, string $page = 'index'): ?string
    {
        if (! class_exists($class) || ! $class::canAccess()) {
            return null;
        }

        return method_exists($class, 'getPages')
            ? $class::getUrl($page, panel: 'academic')
            : $class::getUrl(panel: 'academic');
    }

    private function onProjectsOfType(?string $type): bool
    {
        if ($type === null || ! request()->routeIs('portal.projects*')) {
            return false;
        }

        $project = request()->route('project');

        if ($project instanceof Project) {
            return $project->type === $type;
        }

        $asked = request()->query('tipo') ?: request()->query('ver');

        return (array_key_exists((string) $asked, ProjectTypes::ALL) ? $asked : 'abp') === $type;
    }

    private function resolve(array $item): ?array
    {
        if (isset($item['resource'])) {
            $url = $this->academicUrl($item['resource']);

            return $url === null ? null : ['label' => $item['label'], 'icon' => $item['icon'], 'url' => $url, 'active' => false, 'navigate' => false];
        }

        if (! Route::has($item['route'])) {
            return null;
        }

        $params = $item['params'] ?? [];
        $current = collect($params)->every(fn (string $value, string $key) => request()->route($key) === $value);

        return [
            'label' => $item['label'],
            'icon' => $item['icon'],
            'url' => route($item['route'], $params),
            'active' => ($current && request()->routeIs(...($item['active'] ?? [$item['route']])))
                || $this->onProjectsOfType($item['project_type'] ?? null),
            'navigate' => true,
        ];
    }
}
