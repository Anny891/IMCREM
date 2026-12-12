<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\{DetalleVenta,Empresa,Gasto,Nomina,Producto,Venta};
use App\Exports\ReportExport;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\{BusinessIntelligenceService,PermisoService};
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessIntelligenceController extends Controller
{
    public function __construct(private readonly PermisoService $permissions) {}

    public function gains(Request $request, BusinessIntelligenceService $service): View { $this->allow($request, 'gestion_financiera.consultar_ganancias'); return view('inteligencia.gains', ['data' => $service->gains($request->user(), $request->only(['periodo', 'desde', 'hasta']))]); }
    public function analysis(Request $request, BusinessIntelligenceService $service): View { $this->allow($request, 'inteligencia_empresarial.consultar_indicadores_empresariales'); return view('inteligencia.analysis', ['data' => $service->analysis($request->user(), $request->only(['periodo', 'desde', 'hasta']))]); }
    public function reports(Request $request, BusinessIntelligenceService $service): View { $this->allow($request, 'gestion_financiera.consultar_reportes_financieros'); $type = $request->input('tipo', 'ventas'); $period = $service->period($request->only(['periodo', 'desde', 'hasta'])); $data = $this->report($request, $type, $period); return view('inteligencia.reports', compact('type', 'period', 'data')); }
    public function exportPdf(Request $request, BusinessIntelligenceService $service) { $this->allow($request, 'gestion_financiera.consultar_reportes_financieros'); $type = $this->reportType($request); $period = $service->period($request->only(['periodo', 'desde', 'hasta'])); $records = $this->reportQuery($request, $type, $period)->get(); $company = request()->attributes->get('current_company') ?: Empresa::find($request->user()->empresa_id); return Pdf::loadView('inteligencia.report-pdf', compact('type', 'period', 'records', 'company'))->setPaper('a4', $type === 'inventario' ? 'landscape' : 'portrait')->download('reporte-'.$type.'-'.now()->format('YmdHis').'.pdf'); }
    public function exportExcel(Request $request, BusinessIntelligenceService $service) { $this->allow($request, 'gestion_financiera.consultar_reportes_financieros'); $type = $this->reportType($request); $period = $service->period($request->only(['periodo', 'desde', 'hasta'])); $records = $this->reportQuery($request, $type, $period)->get(); return Excel::download(new ReportExport($type, $records, $period), 'reporte-'.$type.'-'.now()->format('YmdHis').'.xlsx'); }
    public function simulator(Request $request, BusinessIntelligenceService $service): View { $this->allow($request, 'gestion_financiera.consultar_ganancias'); return view('inteligencia.simulator', ['productos' => $service->simulationProducts($request->user())]); }
    public function recommendations(Request $request, BusinessIntelligenceService $service): View { $this->allow($request, 'inteligencia_empresarial.consultar_indicadores_empresariales'); return view('inteligencia.recommendations', ['items' => $service->recommendations($request->user(), $request->only(['periodo', 'desde', 'hasta']))]); }
    public function simulate(Request $request, BusinessIntelligenceService $service): \Illuminate\Http\JsonResponse { $this->allow($request, 'gestion_financiera.consultar_ganancias'); $data = $request->validate(['producto_id' => ['required', 'integer'], 'presentacion_id' => ['nullable', 'integer'], 'precio' => ['nullable', 'numeric', 'min:0'], 'costo' => ['nullable', 'numeric', 'min:0'], 'cantidad' => ['nullable', 'numeric', 'gt:0'], 'margen_objetivo' => ['nullable', 'numeric', 'min:0', 'max:99.99']]); $result = $service->simulate($data, $request->user()); return response()->json(['base' => $result['base'], 'scenario' => $result['scenario'], 'difference' => $result['difference']]); }

    private function report(Request $request, string $type, array $period) { return $this->reportQuery($request, $this->reportType($request), $period)->paginate(10)->withQueryString(); }
    private function reportQuery(Request $request, string $type, array $period): Builder { $company = $request->user()->empresa_id; $dates = [$period['from']->copy()->setTimezone('UTC'), $period['to']->copy()->setTimezone('UTC')]; return match ($type) { 'compras' => \App\Models\Compra::with('proveedor')->where('empresa_id', $company)->whereBetween('fecha', $dates)->latest('fecha'), 'inventario' => Producto::with('categoria')->where('empresa_id', $company)->where('estado', true)->orderBy('nombre'), 'nominas' => Nomina::where('empresa_id', $company)->whereBetween('fecha_pago', $dates)->latest('fecha_pago'), 'gastos' => Gasto::where('empresa_id', $company)->whereBetween('fecha', $dates)->latest('fecha'), default => Venta::where('empresa_id', $company)->whereBetween('fecha', $dates)->latest('fecha') }; }
    private function reportType(Request $request): string { return in_array($request->input('tipo'), ['ventas','compras','inventario','nominas','gastos'], true) ? $request->input('tipo') : 'ventas'; }
    private function allow(Request $request, string $permission): void { abort_unless($this->permissions->tienePermiso($request->user(), $permission), 403); }
}
