<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Con contraseña temporal toda página lleva a cambiarla. No aplica con una sesión
 * entregada (ahí nadie puede cambiar la clave). Vencida, se cierra la sesión.
 */
class RequirePasswordChange
{
    private const ALLOWED = ['profile.show', 'profile.photo', 'logout', '*livewire*', 'filament.*.auth.logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user === null || ! $user->hasTemporaryPassword() || $request->session()->get('active_grant_id') !== null) {
            return $next($request);
        }

        if ($user->temporaryPasswordExpired()) {
            if ($request->routeIs('logout')) {
                return $next($request);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        if ($request->routeIs(...self::ALLOWED) || $request->is('livewire*')) {
            return $next($request);
        }

        return redirect()->route('profile.show', ['ventana' => 'clave']);
    }
}
