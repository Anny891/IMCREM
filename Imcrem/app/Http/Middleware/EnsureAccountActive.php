<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $authenticated = $request->user();
        $usuario = $authenticated
            ? User::withTrashed()->find($authenticated->getKey())
            : null;

        if ($usuario === null
            || $usuario->trashed()
            || ! (bool) $usuario->estado
            || ! in_array($usuario->rol, ['superadmin', 'admin', 'empleado'], true)) {
            return $this->denegado($request, 'La cuenta no está activa.');
        }

        $request->attributes->set('current_user', $usuario);

        return $next($request);
    }

    private function denegado(Request $request, string $message): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $message], 401);
        }

        return redirect()->route('login')->withErrors(['username' => $message]);
    }
}
