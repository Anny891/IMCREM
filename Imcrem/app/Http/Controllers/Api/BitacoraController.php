<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BitacoraResource;
use App\Models\Bitacora;
use App\Queries\BitacoraQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BitacoraController extends Controller
{
    public function index(Request $request, BitacoraQuery $query): JsonResponse { return response()->json(['data' => BitacoraResource::collection($query->listar($request->only(['q', 'user_id', 'modulo', 'accion', 'empresa_id', 'desde', 'hasta'])))]); }
    public function show(int $bitacora): BitacoraResource { return new BitacoraResource(Bitacora::with(['usuario', 'empresa'])->whereIn('modulo', ['empresas', 'usuarios', 'modulos', 'configuracion'])->findOrFail($bitacora)); }
}
