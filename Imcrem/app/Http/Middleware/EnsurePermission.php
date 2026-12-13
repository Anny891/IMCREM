<?php

namespace App\Http\Middleware;

use App\Services\PermisoService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function __construct(private readonly PermisoService $permisos)
    {
    }

    public function handle(Request $request, Closure $next, string $codigo): Response
    {
        $usuario = $request->attributes->get('current_user') ?? $request->user();

        if ($usuario !== null && $this->permisos->tienePermiso($usuario, $codigo)) {
            return $next($request);
        }

        $message = 'No tienes permiso para realizar esta acción.';
        return $request->is('api/*') || $request->expectsJson()
            ? response()->json(['message' => $message], 403)
            : response()->view('errors.403', ['message' => $message], 403);
    }
}
