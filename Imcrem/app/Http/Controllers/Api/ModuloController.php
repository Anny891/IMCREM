<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Modulo\StateModuloRequest;
use App\Http\Requests\Modulo\UpdateModuloRequest;
use App\Http\Resources\ModuloResource;
use App\Models\Modulo;
use App\Queries\ModuloQuery;
use App\Services\ModuloService;
use Illuminate\Http\JsonResponse;
use LogicException;

class ModuloController extends Controller
{
    public function index(ModuloQuery $query): JsonResponse { return response()->json(['data' => ModuloResource::collection($query->listar())]); }
    public function show(int $modulo, ModuloQuery $query): ModuloResource { return new ModuloResource($query->find($modulo)); }
    public function update(UpdateModuloRequest $request, Modulo $modulo, ModuloService $service): ModuloResource { return new ModuloResource($service->actualizar($modulo, $request->validated(), $request->user())); }
    public function state(StateModuloRequest $request, Modulo $modulo, ModuloService $service): JsonResponse|ModuloResource { try { return new ModuloResource($service->cambiarEstado($modulo, $request->boolean('estado'), $request->user())); } catch (LogicException $e) { return response()->json(['message' => $e->getMessage()], 409); } }
}
