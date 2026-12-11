<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empresa\StoreEmpresaRequest;
use App\Http\Requests\Empresa\UpdateEmpresaModulosRequest;
use App\Http\Requests\Empresa\UpdateEmpresaRequest;
use App\Http\Resources\EmpresaResource;
use App\Models\Empresa;
use App\Queries\EmpresaQuery;
use App\Services\EmpresaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use LogicException;

class EmpresaController extends Controller
{
    public function index(Request $request, EmpresaQuery $query): JsonResponse { return response()->json(['data' => EmpresaResource::collection($query->listar($request->only(['q', 'estado', 'rubro']))), 'meta' => ['per_page' => 10]]); }
    public function show(int $empresa): EmpresaResource { return new EmpresaResource(Empresa::with(['usuarios' => fn ($q) => $q->withTrashed(), 'modulos'])->findOrFail($empresa)); }
    public function store(StoreEmpresaRequest $request, EmpresaService $service): JsonResponse { try { $empresa = $service->registrar($request->validated(), $request->user()); return (new EmpresaResource($empresa))->response()->setStatusCode(201); } catch (QueryException) { return response()->json(['message' => 'Los datos únicos ya están registrados o entraron en conflicto.'], 409); } }
    public function update(UpdateEmpresaRequest $request, int $empresa, EmpresaService $service): EmpresaResource { return new EmpresaResource($service->actualizar(Empresa::findOrFail($empresa), $request->validated(), $request->user())); }
    public function destroy(int $empresa, EmpresaService $service): JsonResponse { try { $service->eliminar(Empresa::findOrFail($empresa), request()->user()); return response()->json(['message' => 'Empresa enviada a la papelera.']); } catch (LogicException $e) { return response()->json(['message' => $e->getMessage()], 409); } }
    public function trash(EmpresaQuery $query): JsonResponse { return response()->json(['data' => EmpresaResource::collection($query->papelera())]); }
    public function restore(int $empresa, EmpresaService $service): EmpresaResource { return new EmpresaResource($service->restaurar(Empresa::onlyTrashed()->findOrFail($empresa), request()->user())); }
    public function state(Request $request, int $empresa, EmpresaService $service): EmpresaResource { $request->validate(['estado' => ['required', 'boolean']]); return new EmpresaResource($service->cambiarEstado(Empresa::findOrFail($empresa), $request->boolean('estado'), $request->user())); }
    public function modules(UpdateEmpresaModulosRequest $request, int $empresa, EmpresaService $service): EmpresaResource { $model = Empresa::findOrFail($empresa); $service->actualizarModulos($model, $request->validated('modulos', []), $request->user()); return new EmpresaResource($model->fresh(['modulos'])); }
}
