<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empleado\StoreEmpleadoCuentaRequest;
use App\Http\Requests\Empleado\StoreEmpleadoRequest;
use App\Http\Requests\Empleado\UpdateEmpleadoPermisosRequest;
use App\Http\Requests\Empleado\UpdateEmpleadoRequest;
use App\Http\Requests\Empleado\ResetEmpleadoPasswordRequest;
use App\Http\Requests\Empleado\UpdateEmpleadoCuentaRequest;
use App\Http\Resources\EmpleadoResource;
use App\Models\Empleado;
use App\Queries\EmpleadoQuery;
use App\Services\EmpleadoService;
use App\Services\PermisoService;
use Illuminate\Http\Request;
use LogicException;

class EmpleadoController extends Controller
{
    public function index(Request $request, EmpleadoQuery $query, PermisoService $permissions): array { $this->allow($request, $permissions, 'administracion_nominas.consultar'); return ['data' => EmpleadoResource::collection($query->listar($request->user(), $request->only(['q', 'estado', 'cargo', 'frecuencia_pago', 'cuenta']))), 'indicators' => $query->indicadores($request->user())]; }
    public function store(StoreEmpleadoRequest $request, EmpleadoService $service, PermisoService $permissions): EmpleadoResource { $this->allow($request, $permissions, 'administracion_nominas.registrar'); return new EmpleadoResource($service->crear($request->validated(), $request->user())); }
    public function show(Request $request, int $empleado, PermisoService $permissions): EmpleadoResource { $this->allow($request, $permissions, 'administracion_nominas.consultar'); return new EmpleadoResource($this->find($request, $empleado)->load(['usuario'])); }
    public function permissions(Request $request, int $empleado, EmpleadoQuery $query, PermisoService $permissions): array { $this->allow($request, $permissions, 'administracion_nominas.editar'); $employee = $this->find($request, $empleado); return ['data' => $query->permisos($request->user(), $employee)]; }
    public function update(UpdateEmpleadoRequest $request, int $empleado, EmpleadoService $service, PermisoService $permissions): EmpleadoResource { $this->allow($request, $permissions, 'administracion_nominas.editar'); return new EmpleadoResource($service->actualizar($this->find($request, $empleado), $request->validated(), $request->user())); }
    public function state(Request $request, int $empleado, EmpleadoService $service, PermisoService $permissions): EmpleadoResource { $this->allow($request, $permissions, 'administracion_nominas.desactivar'); $request->validate(['estado' => ['required', 'boolean']]); try { return new EmpleadoResource($service->cambiarEstado($this->find($request, $empleado), $request->boolean('estado'), $request->user())); } catch (LogicException $e) { abort(response()->json(['message' => $e->getMessage()], 409)); } }
    public function destroy(Request $request, int $empleado, EmpleadoService $service, PermisoService $permissions): array { $this->allow($request, $permissions, 'administracion_nominas.desactivar'); $result = $service->eliminar($this->find($request, $empleado), $request->user()); return ['message' => $result === 'eliminado' ? 'Empleado enviado a la papelera.' : 'Empleado desactivado por conservar historial.']; }
    public function restore(Request $request, int $empleado, EmpleadoService $service, PermisoService $permissions): EmpleadoResource { $this->allow($request, $permissions, 'administracion_nominas.editar'); $employee = Empleado::onlyTrashed()->where('empresa_id', $request->user()->empresa_id)->findOrFail($empleado); return new EmpleadoResource($service->restaurar($employee, $request->user())); }
    public function account(StoreEmpleadoCuentaRequest $request, int $empleado, EmpleadoService $service, PermisoService $permissions): array { $this->allow($request, $permissions, 'administracion_nominas.editar'); $user = $service->crearCuenta($this->find($request, $empleado), $request->validated(), $request->user()); return ['message' => 'Cuenta creada.', 'data' => ['id' => $user->id, 'username' => $user->username, 'email' => $user->email, 'rol' => $user->rol]]; }
    public function updatePermissions(UpdateEmpleadoPermisosRequest $request, int $empleado, EmpleadoService $service, PermisoService $permissions): array { $this->allow($request, $permissions, 'administracion_nominas.editar'); $employee = $this->find($request, $empleado); $decisions = $request->input('decisiones', []); if ($request->filled('perfil') && $request->input('perfil') !== 'personalizado') $decisions = $service->decisionesDePerfil($request->input('perfil'), $request->user()); if ($request->filled('copiar_de_empleado')) $decisions = $service->decisionesDeEmpleado($this->find($request, (int) $request->input('copiar_de_empleado')), $request->user()); $service->actualizarPermisos($employee, $decisions, $request->user()); return ['message' => 'Permisos actualizados.']; }
    public function accountState(UpdateEmpleadoCuentaRequest $request, int $empleado, EmpleadoService $service, PermisoService $permissions): EmpleadoResource { $this->allow($request, $permissions, 'administracion_nominas.editar'); $employee = $this->find($request, $empleado); $service->cambiarCuentaEstado($employee, $request->boolean('estado'), $request->user()); return new EmpleadoResource($employee->fresh(['usuario'])); }
    public function resetPassword(ResetEmpleadoPasswordRequest $request, int $empleado, EmpleadoService $service, PermisoService $permissions): array { $this->allow($request, $permissions, 'administracion_nominas.editar'); $service->restablecerPassword($this->find($request, $empleado), $request->string('password')->toString(), $request->user()); return ['message' => 'Contraseña restablecida y sesiones revocadas.']; }
    private function find(Request $request, int $id): Empleado { return Empleado::where('empresa_id', $request->user()->empresa_id)->findOrFail($id); }
    private function allow(Request $request, PermisoService $service, string $permission): void { abort_unless($service->tienePermiso($request->user(), $permission), 403); }
}
