<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empresa\UpdateBusinessEmpresaRequest;
use App\Http\Resources\EmpresaResource;
use App\Http\Resources\BusinessDashboardResource;
use App\Queries\BusinessDashboardQuery;
use App\Services\BusinessEmpresaService;
use Illuminate\Http\Request;

class BusinessController extends Controller
{
    public function dashboard(Request $request, BusinessDashboardQuery $query): BusinessDashboardResource
    {
        $user = $request->attributes->get('current_user', $request->user());
        return new BusinessDashboardResource(['usuario' => $user, 'empresa' => $request->attributes->get('current_company'), 'resumen' => $query->resumen($user), 'area' => $user->rol === 'admin' ? 'gestión empresarial' : 'operaciones']);
    }

    public function show(Request $request): EmpresaResource
    {
        return new EmpresaResource($request->attributes->get('current_company')->load(['modulos']));
    }

    public function update(UpdateBusinessEmpresaRequest $request, BusinessEmpresaService $service): EmpresaResource
    {
        return new EmpresaResource($service->actualizar($request->attributes->get('current_company'), $request->validated(), $request->user()));
    }
}
