<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empresa\UpdateBusinessEmpresaRequest;
use App\Queries\BusinessDashboardQuery;
use App\Services\BusinessEmpresaService;
use App\Support\EmpresaRubros;
use App\Support\HondurasCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessController extends Controller
{
    public function dashboard(Request $request, BusinessDashboardQuery $query): View
    {
        $user = $request->attributes->get('current_user', $request->user());
        return view('dashboard.business', ['usuario' => $user, 'empresa' => $request->attributes->get('current_company'), 'resumen' => $query->resumen($user), 'area' => 'gestión empresarial']);
    }

    public function operations(Request $request, BusinessDashboardQuery $query): View
    {
        $user = $request->attributes->get('current_user', $request->user());
        return view('dashboard.operations', ['usuario' => $user, 'empresa' => $request->attributes->get('current_company'), 'resumen' => $query->resumen($user), 'area' => 'operaciones']);
    }

    public function edit(Request $request): View
    {
        $empresa = $request->attributes->get('current_company')->load('modulos');
        return view('empresa.configuracion', ['usuario' => $request->user(), 'empresa' => $empresa, 'catalogo' => HondurasCatalog::data(), 'rubros' => EmpresaRubros::all()]);
    }

    public function update(UpdateBusinessEmpresaRequest $request, BusinessEmpresaService $service): RedirectResponse
    {
        $service->actualizar($request->attributes->get('current_company'), $request->validated(), $request->user());
        return back()->with('status', 'Configuración empresarial actualizada.');
    }
}
