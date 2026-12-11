<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\ResetAdminPasswordRequest;
use App\Http\Requests\User\StoreAdminRequest;
use App\Http\Requests\User\UpdateAdminRequest;
use App\Models\User;
use App\Queries\UserQuery;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use LogicException;

class UserController extends Controller
{
    public function index(Request $request, UserQuery $query): View { return view('usuarios.index', ['usuarios' => $query->listar($request->only(['q', 'empresa_id', 'rol', 'estado'])), 'indicadores' => $query->indicadores(), 'empresas' => $query->empresasActivas(), 'filters' => $request->only(['q', 'empresa_id', 'rol', 'estado'])]); }
    public function create(Request $request, UserQuery $query): View { return view('usuarios.create', ['empresas' => $query->empresasActivas(), 'empresaPreseleccionada' => $request->integer('empresa_id') ?: null]); }
    public function store(StoreAdminRequest $request, UserService $service): RedirectResponse { $service->crearAdmin($request->validated(), $request->user()); return redirect()->route('usuarios.index')->with('status', 'Administrador registrado correctamente.'); }
    public function edit(User $usuario): View { abort_unless($usuario->rol === 'admin', 404); return view('usuarios.edit', compact('usuario')); }
    public function update(UpdateAdminRequest $request, User $usuario, UserService $service): RedirectResponse { abort_unless($usuario->rol === 'admin', 404); $service->actualizar($usuario, $request->validated(), $request->user()); return redirect()->route('usuarios.index')->with('status', 'Administrador actualizado correctamente.'); }
    public function state(Request $request, User $usuario, UserService $service): RedirectResponse { try { $service->cambiarEstado($usuario, $request->boolean('estado'), $request->user()); return back()->with('status', 'Estado del administrador actualizado.'); } catch (LogicException $e) { return back()->withErrors(['form' => $e->getMessage()]); } }
    public function reset(ResetAdminPasswordRequest $request, User $usuario, UserService $service): RedirectResponse { if (! password_verify($request->string('superadmin_password')->toString(), $request->user()->password)) { return back()->withErrors(['superadmin_password' => 'La contraseña del superadministrador no es válida.']); } $service->resetPassword($usuario, $request->string('password')->toString(), $request->user()); return back()->with('status', 'Contraseña restablecida y sesiones anteriores revocadas.'); }
    public function destroy(User $usuario, UserService $service): RedirectResponse { try { $service->eliminar($usuario, request()->user()); return redirect()->route('usuarios.index')->with('status', 'Administrador enviado a la papelera.'); } catch (LogicException $e) { return back()->withErrors(['form' => $e->getMessage()]); } }
    public function trash(UserQuery $query): View { return view('usuarios.trash', ['usuarios' => $query->papelera()]); }
    public function restore(int $usuario, UserService $service): RedirectResponse { $user = User::onlyTrashed()->findOrFail($usuario); $service->restaurar($user, request()->user()); return back()->with('status', 'Administrador restaurado como inactivo.'); }
}
