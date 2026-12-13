<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->attributes->get('current_user') ?? $request->user();

        if ($usuario === null || ! in_array($usuario->rol, $roles, true)) {
            $message = 'No tienes autorización para esta área.';
            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => $message], 403)
                : response()->view('errors.403', ['message' => $message], 403);
        }

        return $next($request);
    }
}
