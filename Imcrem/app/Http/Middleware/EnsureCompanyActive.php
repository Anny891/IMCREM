<?php

namespace App\Http\Middleware;

use App\Models\Empresa;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->attributes->get('current_user') ?? $request->user();

        if ($usuario?->rol === 'superadmin') {
            return $next($request);
        }

        $empresa = $usuario?->empresa_id
            ? Empresa::withTrashed()->find($usuario->empresa_id)
            : null;

        if ($empresa === null || $empresa->trashed() || ! (bool) $empresa->estado) {
            return $this->denegado($request, 'La empresa no está activa.');
        }

        $request->attributes->set('current_company', $empresa);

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
