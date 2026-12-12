<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empleado\StoreEmpleadoCuentaRequest;
use App\Http\Requests\Empleado\StoreEmpleadoRequest;
use App\Http\Requests\Empleado\UpdateEmpleadoPermisosRequest;
use App\Http\Requests\Empleado\UpdateEmpleadoRequest;
use App\Http\Requests\Empleado\ResetEmpleadoPasswordRequest;
use App\Http\Requests\Empleado\UpdateEmpleadoCuentaRequest;
use App\Models\Empleado;
use App\Queries\EmpleadoQuery;
use App\Services\EmpleadoService;
use App\Services\PermisoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use LogicException;

class EmpleadoController extends Controller
{
    public function index(Request $request, EmpleadoQuery $query, PermisoService $permissions): View { $this->allow($request, $permissions, 'administracion_nominas.consultar'); return view('empleados.index', ['empleados' => $query->listar($request->user(), $request->only(['q', 'estado', 'cargo', 'frecuencia_pago', 'cuenta'])), 'indicadores' => $query->indicadores($request->user()), 'cargos' => $query->cargos($request->user()), 'filters' => $request->only(['q', 'estado', 'cargo', 'frecuencia_pago', 'cuenta'])]); }
    public function trash(Request $request, EmpleadoQuery $query, PermisoService $permissions): View { $this->allow($request, $permissions, 'administracion_nominas.consultar'); return view('empleados.trash', ['empleados' => $query->papelera($request->user())]); }
    public function create(Request $request, PermisoService $permissions): View { $this->allow($request, $permissions, 'administracion_nominas.registrar'); return view('empleados.create'); }
    public function store(StoreEmpleadoRequest $request, EmpleadoService $service): RedirectResponse { $service->crear($request->validated(), $request->user()); return redirect()->route('empleados.index')->with('status', 'Empleado registrado correctamente.'); }
    public function show(Request $request, int $empleado, EmpleadoQuery $query, PermisoService $permissions, EmpleadoService $service): View { $this->allow($request, $permissions, 'administracion_nominas.consultar'); $employee = $this->find($request, $empleado); return view('empleados.show', ['empleado' => $employee->load(['usuario', 'empresa']), 'permisos' => $query->permisos($request->user(), $employee), 'perfiles' => $service->perfiles(), 'currentProfile' => $service->detectarPerfil($employee, $request->user()), 'empleadosConCuenta' => Empleado::where('empresa_id', $request->user()->empresa_id)->whereNotNull('user_id')->whereKeyNot($employee->id)->orderBy('nombre')->get(['id','nombre','cargo'])]); }
    public function edit(Request $request, int $empleado, PermisoService $permissions): View { $this->allow($request, $permissions, 'administracion_nominas.editar'); return view('empleados.edit', ['empleado' => $this->find($request, $empleado)]); }
    public function update(UpdateEmpleadoRequest $request, int $empleado, EmpleadoService $service): RedirectResponse { $service->actualizar($this->find($request, $empleado), $request->validated(), $request->user()); return redirect()->route('empleados.show', $empleado)->with('status', 'Empleado actualizado correctamente.'); }
    public function state(Request $request, int $empleado, EmpleadoService $service, PermisoService $permissions): RedirectResponse { $this->allow($request, $permissions, 'administracion_nominas.desactivar'); try { $service->cambiarEstado($this->find($request, $empleado), $request->boolean('estado'), $request->user()); return back()->with('status', 'Estado del empleado actualizado.'); } catch (LogicException $e) { return back()->withErrors(['form' => $e->getMessage()]); } }
    public function destroy(Request $request, int $empleado, EmpleadoService $service, PermisoService $permissions): RedirectResponse { $this->allow($request, $permissions, 'administracion_nominas.desactivar'); $result = $service->eliminar($this->find($request, $empleado), $request->user()); return redirect()->route('empleados.index')->with('status', $result === 'eliminado' ? 'Empleado enviado a la papelera.' : 'El empleado tenía historial y fue desactivado.'); }
    public function restore(Request $request, int $empleado, EmpleadoService $service, PermisoService $permissions): RedirectResponse { $this->allow($request, $permissions, 'administracion_nominas.editar'); $employee = Empleado::onlyTrashed()->where('empresa_id', $request->user()->empresa_id)->findOrFail($empleado); $service->restaurar($employee, $request->user()); return back()->with('status', 'Empleado restaurado como inactivo.'); }
    public function account(StoreEmpleadoCuentaRequest $request, int $empleado, EmpleadoService $service, PermisoService $permissions): RedirectResponse { $this->allow($request, $permissions, 'administracion_nominas.editar'); $service->crearCuenta($this->find($request, $empleado), $request->validated(), $request->user()); return back()->with('status', 'Cuenta de acceso creada.'); }
    public function permissions(UpdateEmpleadoPermisosRequest $request, int $empleado, EmpleadoService $service, PermisoService $permissions): RedirectResponse { $this->allow($request, $permissions, 'administracion_nominas.editar'); $employee = $this->find($request, $empleado); $decisions = $request->input('decisiones', []); if ($request->filled('perfil') && $request->input('perfil') !== 'personalizado') $decisions = $service->decisionesDePerfil($request->input('perfil'), $request->user()); if ($request->filled('copiar_de_empleado')) $decisions = $service->decisionesDeEmpleado($this->find($request, (int) $request->input('copiar_de_empleado')), $request->user()); $service->actualizarPermisos($employee, $decisions, $request->user()); return back()->with('status', 'Permisos actualizados correctamente.'); }
    public function accountState(UpdateEmpleadoCuentaRequest $request, int $empleado, EmpleadoService $service, PermisoService $permissions): RedirectResponse { $this->allow($request, $permissions, 'administracion_nominas.editar'); $service->cambiarCuentaEstado($this->find($request, $empleado), $request->boolean('estado'), $request->user()); return back()->with('status', 'Estado de la cuenta actualizado.'); }
    public function resetPassword(ResetEmpleadoPasswordRequest $request, int $empleado, EmpleadoService $service, PermisoService $permissions): RedirectResponse { $this->allow($request, $permissions, 'administracion_nominas.editar'); $service->restablecerPassword($this->find($request, $empleado), $request->string('password')->toString(), $request->user()); return back()->with('status', 'Contraseña restablecida y sesiones revocadas.'); }
    private function find(Request $request, int $id): Empleado { return Empleado::where('empresa_id', $request->user()->empresa_id)->findOrFail($id); }
    private function allow(Request $request, PermisoService $service, string $permission): void { abort_unless($service->tienePermiso($request->user(), $permission), 403); }
}
