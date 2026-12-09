<?php

namespace App\Http\Middleware;

use App\Models\EmpresaModulo;
use App\Models\Modulo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next, string $codigo): Response
    {
        $usuario = $request->attributes->get('current_user') ?? $request->user();
        $modulo = Modulo::withTrashed()->where('codigo', $codigo)->first();

        if ($modulo === null || $modulo->trashed() || ! (bool) $modulo->estado) {
            return response()->json(['message' => 'El módulo no está disponible.'], 403);
        }

        if ($usuario?->rol === 'superadmin' && $codigo === 'superadministracion') {
            return $next($request);
        }

        $empresaId = $usuario?->empresa_id;
        $habilitado = $empresaId !== null
            && EmpresaModulo::query()
                ->whereNull('deleted_at')
                ->where('empresa_id', $empresaId)
                ->where('modulo_id', $modulo->getKey())
                ->where('habilitado', true)
                ->exists();

        return $habilitado
            ? $next($request)
            : response()->json(['message' => 'El módulo no está habilitado para esta empresa.'], 403);
    }
}
