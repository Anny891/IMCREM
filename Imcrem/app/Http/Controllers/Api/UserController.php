<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\ResetAdminPasswordRequest;
use App\Http\Requests\User\StoreAdminRequest;
use App\Http\Requests\User\UpdateAdminRequest;
use App\Http\Resources\PlatformUserResource;
use App\Models\User;
use App\Queries\UserQuery;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LogicException;

class UserController extends Controller
{
    public function index(Request $request, UserQuery $query): JsonResponse { return response()->json(['data' => PlatformUserResource::collection($query->listar($request->only(['q', 'empresa_id', 'rol', 'estado']))), 'indicators' => $query->indicadores()]); }
    public function show(int $usuario): PlatformUserResource { $user = User::with('empresa')->whereIn('rol', ['admin', 'empleado'])->findOrFail($usuario); return new PlatformUserResource($user); }
    public function store(StoreAdminRequest $request, UserService $service): JsonResponse { return (new PlatformUserResource($service->crearAdmin($request->validated(), $request->user())))->response()->setStatusCode(201); }
    public function update(UpdateAdminRequest $request, int $usuario, UserService $service): PlatformUserResource { $user = User::where('rol', 'admin')->findOrFail($usuario); return new PlatformUserResource($service->actualizar($user, $request->validated(), $request->user())); }
    public function state(Request $request, int $usuario, UserService $service): JsonResponse|PlatformUserResource { $request->validate(['estado' => ['required', 'boolean']]); try { return new PlatformUserResource($service->cambiarEstado(User::findOrFail($usuario), $request->boolean('estado'), $request->user())); } catch (LogicException $e) { return response()->json(['message' => $e->getMessage()], 409); } }
    public function reset(ResetAdminPasswordRequest $request, int $usuario, UserService $service): JsonResponse { if (! password_verify($request->string('superadmin_password')->toString(), $request->user()->password)) { return response()->json(['message' => 'La reautenticación no es válida.'], 422); } $service->resetPassword(User::where('rol', 'admin')->findOrFail($usuario), $request->string('password')->toString(), $request->user()); return response()->json(['message' => 'Contraseña restablecida.']); }
    public function destroy(int $usuario, UserService $service): JsonResponse { try { $service->eliminar(User::findOrFail($usuario), request()->user()); return response()->json(['message' => 'Administrador enviado a la papelera.']); } catch (LogicException $e) { return response()->json(['message' => $e->getMessage()], 409); } }
    public function trash(UserQuery $query): JsonResponse { return response()->json(['data' => PlatformUserResource::collection($query->papelera())]); }
    public function restore(int $usuario, UserService $service): PlatformUserResource { return new PlatformUserResource($service->restaurar(User::onlyTrashed()->findOrFail($usuario), request()->user())); }
}
