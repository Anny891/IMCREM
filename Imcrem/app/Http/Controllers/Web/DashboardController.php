<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Queries\SuperadminDashboardQuery;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $usuario = $request->user();
        if ($usuario->rol === 'superadmin') { return redirect()->route('dashboard.superadmin'); }
        if ($usuario->rol === 'admin') { return redirect()->route('dashboard.business'); }
        if ($usuario->rol === 'empleado') { return redirect()->route('dashboard.operations'); }
        $area = match ($usuario->rol) {
            'superadmin' => 'superadministración',
            'admin' => 'gestión empresarial',
            default => 'operaciones',
        };

        return view('dashboard.panel', compact('usuario', 'area'));
    }

    public function superadmin(Request $request, SuperadminDashboardQuery $query): View
    {
        return view('dashboard.superadmin', [
            'usuario' => $request->user(),
            'area' => 'superadministración',
            'indicadores' => $query->indicadores(),
            'empresasRecientes' => $query->empresasRecientes(),
        ]);
    }

    public function empresarial(Request $request): View
    {
        return $this->panel($request, 'gestión empresarial');
    }

    public function operaciones(Request $request): View
    {
        return $this->panel($request, 'operaciones');
    }

    private function panel(Request $request, string $area): View
    {
        return view('dashboard.panel', [
            'usuario' => $request->user(),
            'area' => $area,
        ]);
    }
}
