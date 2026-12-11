<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empresa\StoreEmpresaRequest;
use App\Http\Requests\Empresa\UpdateEmpresaModulosRequest;
use App\Http\Requests\Empresa\UpdateEmpresaRequest;
use App\Models\Empresa;
use App\Queries\EmpresaQuery;
use App\Services\EmpresaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use LogicException;
use App\Support\EmpresaRubros;
use App\Support\HondurasCatalog;

class EmpresaController extends Controller
{
    public function index(Request $request, EmpresaQuery $query): View|JsonResponse { $filters = $request->only(['q', 'estado', 'rubro']); $empresas = $query->listar($filters); if ($request->expectsJson()) { return response()->json(['data' => $empresas]); } return view('empresas.index', ['empresas' => $empresas, 'filters' => $filters, 'rubros' => Empresa::query()->distinct()->orderBy('rubro')->pluck('rubro'), 'indicadores' => $query->indicadores()]); }
    public function create(EmpresaQuery $query): View { return view('empresas.create', ['modulos' => $query->modulosAsignables(), 'catalogo' => HondurasCatalog::data(), 'rubros' => EmpresaRubros::all()]); }
    public function store(StoreEmpresaRequest $request, EmpresaService $service): RedirectResponse { try { $service->registrar($request->validated(), $request->user()); return redirect()->route('empresas.index')->with('status', 'Empresa registrada correctamente.'); } catch (\Throwable $e) { Log::error('Registro de empresa fallido', ['exception' => $e]); return back()->withInput($request->except(['admin_password', 'admin_password_confirmation']))->withErrors(['form' => 'No se pudo completar el registro. Verifica los datos e inténtalo de nuevo.']); } }
    public function show(Empresa $empresa, EmpresaQuery $query): View { $empresa->load(['usuarios' => fn ($q) => $q->withTrashed(), 'modulos', 'creador', 'editor']); return view('empresas.show', ['empresa' => $empresa, 'modulos' => $query->modulosAsignables()]); }
    public function edit(Empresa $empresa): View { return view('empresas.edit', ['empresa' => $empresa, 'catalogo' => HondurasCatalog::data(), 'rubros' => EmpresaRubros::all()]); }
    public function update(UpdateEmpresaRequest $request, Empresa $empresa, EmpresaService $service): RedirectResponse { $service->actualizar($empresa, $request->validated(), $request->user()); return redirect()->route('empresas.show', $empresa)->with('status', 'Datos actualizados correctamente.'); }
    public function modules(UpdateEmpresaModulosRequest $request, Empresa $empresa, EmpresaService $service): RedirectResponse { $service->actualizarModulos($empresa, $request->validated('modulos', []), $request->user()); return back()->with('status', 'Módulos actualizados correctamente.'); }
    public function state(Request $request, Empresa $empresa, EmpresaService $service): RedirectResponse { $service->cambiarEstado($empresa, $request->boolean('estado'), $request->user()); return back()->with('status', $request->boolean('estado') ? 'Empresa activada.' : 'Empresa desactivada y accesos revocados.'); }
    public function destroy(Empresa $empresa, EmpresaService $service): RedirectResponse { try { $service->eliminar($empresa, request()->user()); return redirect()->route('empresas.index')->with('status', 'Empresa enviada a la papelera.'); } catch (LogicException $e) { return back()->withErrors(['form' => $e->getMessage()]); } }
    public function trash(EmpresaQuery $query): View { return view('empresas.trash', ['empresas' => $query->papelera()]); }
    public function restore(int $empresa, EmpresaService $service): RedirectResponse { $model = Empresa::onlyTrashed()->findOrFail($empresa); $service->restaurar($model, request()->user()); return redirect()->route('empresas.trash')->with('status', 'Empresa restaurada como inactiva.'); }
}
