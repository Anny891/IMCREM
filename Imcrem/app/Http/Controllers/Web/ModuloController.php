<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Modulo\StateModuloRequest;
use App\Http\Requests\Modulo\UpdateModuloRequest;
use App\Queries\ModuloQuery;
use App\Models\Modulo;
use App\Services\ModuloService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use LogicException;

class ModuloController extends Controller
{
    public function index(ModuloQuery $query): View { return view('modulos.index', ['modulos' => $query->listar()]); }
    public function show(int $modulo, ModuloQuery $query): View { return view('modulos.show', ['modulo' => $query->find($modulo)]); }
    public function update(UpdateModuloRequest $request, Modulo $modulo, ModuloService $service): RedirectResponse { $service->actualizar($modulo, $request->validated(), $request->user()); return back()->with('status', 'Módulo actualizado.'); }
    public function state(StateModuloRequest $request, Modulo $modulo, ModuloService $service): RedirectResponse { try { $service->cambiarEstado($modulo, $request->boolean('estado'), $request->user()); return back()->with('status', 'Estado global del módulo actualizado.'); } catch (LogicException $e) { return back()->withErrors(['form' => $e->getMessage()]); } }
}
