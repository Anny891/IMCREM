<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\{BusinessIntelligenceService,PermisoService};
use Illuminate\Http\Request;

class BusinessIntelligenceController extends Controller
{
    public function __construct(private readonly PermisoService $permissions) {}
    public function gains(Request $request, BusinessIntelligenceService $service): array { $this->allow($request, 'gestion_financiera.consultar_ganancias'); return $service->gains($request->user(), $request->only(['periodo', 'desde', 'hasta'])); }
    public function analysis(Request $request, BusinessIntelligenceService $service): array { $this->allow($request, 'inteligencia_empresarial.consultar_indicadores_empresariales'); return $service->analysis($request->user(), $request->only(['periodo', 'desde', 'hasta'])); }
    public function simulate(Request $request, BusinessIntelligenceService $service): array { $this->allow($request, 'gestion_financiera.consultar_ganancias'); $data = $request->validate(['producto_id' => ['required', 'integer'], 'presentacion_id' => ['nullable', 'integer'], 'precio' => ['nullable', 'numeric', 'min:0'], 'costo' => ['nullable', 'numeric', 'min:0'], 'cantidad' => ['nullable', 'numeric', 'gt:0'], 'margen_objetivo' => ['nullable', 'numeric', 'min:0', 'max:99.99']]); $result = $service->simulate($data, $request->user()); return ['base' => $result['base'], 'scenario' => $result['scenario'], 'difference' => $result['difference']]; }
    private function allow(Request $request, string $permission): void { abort_unless($this->permissions->tienePermiso($request->user(), $permission), 403); }
}
