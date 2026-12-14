<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Venta\{AnularVentaRequest,StoreVentaRequest};
use App\Models\{Cliente,DetalleVenta,Producto,Venta};
use App\Services\{PermisoService,VentaService};
use Illuminate\Http\{RedirectResponse,Request};
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use LogicException;

class VentaController extends Controller
{
    public function __construct(private readonly PermisoService $permissions) {}

    public function index(Request $r): View
    {
        $this->allow($r, 'ventas_caja_cotizaciones.consultar_ventas');
        [$from, $to] = $this->period($r);
        $ventas = $this->filtered($r)->latest('id')->paginate(10)->withQueryString();
        $summary = $this->summary($r->user()->empresa_id, $from, $to);
        return view('ventas.index', ['ventas' => $ventas, 'summary' => $summary, 'filters' => $r->only(['q', 'cliente_id', 'metodo_pago', 'estado', 'desde', 'hasta', 'user_id', 'periodo']), 'canCancel' => $this->permissions->tienePermiso($r->user(), 'ventas_caja_cotizaciones.anular_ventas'), 'canPrint' => $this->permissions->tienePermiso($r->user(), 'ventas_caja_cotizaciones.imprimir_comprobantes')]);
    }

    public function create(Request $r): View
    {
        $this->allow($r, 'ventas_caja_cotizaciones.registrar_ventas');
        $products = Producto::with(['categoria', 'presentaciones' => fn ($q) => $q->where('estado', true)])->where('empresa_id', $r->user()->empresa_id)->where('estado', true)->where('stock_actual', '>', 0)->orderBy('nombre')->get();
        $clients = Cliente::where('empresa_id', $r->user()->empresa_id)->where('estado', true)->orderBy('nombre')->get();
        $canRegisterClient = $this->permissions->tienePermiso($r->user(), 'gestion_comercial.registrar_clientes');
        $now = Carbon::now('America/Tegucigalpa');
        $today = $this->summary($r->user()->empresa_id, $now->copy()->startOfDay(), $now->copy()->endOfDay());
        return view('ventas.create', compact('products', 'clients', 'canRegisterClient', 'today'));
    }

    public function store(StoreVentaRequest $r, VentaService $s): RedirectResponse
    {
        $this->allow($r, 'ventas_caja_cotizaciones.registrar_ventas');
        try { $u = $r->user(); $sale = $s->registrar($r->validated(), $u, $this->permissions->tienePermiso($u, 'ventas_caja_cotizaciones.aplicar_descuentos'), $this->permissions->tienePermiso($u, 'compras_inventario.consultar_costos_compra')); return redirect()->route('ventas.show', $sale->id)->with('status', 'Venta confirmada.'); }
        catch (LogicException $e) { return back()->withInput()->withErrors(['form' => $e->getMessage()]); }
    }

    public function show(Request $r, int $venta): View
    {
        $this->allow($r, 'ventas_caja_cotizaciones.consultar_ventas');
        $sale = Venta::where('empresa_id', $r->user()->empresa_id)->with('detalles')->findOrFail($venta);
        $canPrint = $this->permissions->tienePermiso($r->user(), 'ventas_caja_cotizaciones.imprimir_comprobantes');
        return view('ventas.show', compact('sale', 'canPrint'));
    }

    public function print(Request $r, int $venta): View
    {
        $this->allow($r, 'ventas_caja_cotizaciones.imprimir_comprobantes');
        return view('ventas.print', ['sale' => Venta::where('empresa_id', $r->user()->empresa_id)->with('detalles')->findOrFail($venta)]);
    }

    public function cancel(AnularVentaRequest $r, VentaService $s, int $venta): RedirectResponse
    {
        $this->allow($r, 'ventas_caja_cotizaciones.anular_ventas');
        try { $s->anular(Venta::where('empresa_id', $r->user()->empresa_id)->findOrFail($venta), $r->validated()['motivo'], $r->user()); return back()->with('status', 'Venta anulada.'); }
        catch (LogicException $e) { return back()->withErrors(['form' => $e->getMessage()]); }
    }

    private function filtered(Request $r)
    {
        return Venta::with('usuario')->where('empresa_id', $r->user()->empresa_id)->when($r->q, fn ($q, $v) => $q->where(fn ($x) => $x->where('numero_venta', 'like', "%$v%")->orWhere('nombre_cliente', 'like', "%$v%")))->when($r->cliente_id, fn ($q, $v) => $q->where('cliente_id', $v))->when($r->metodo_pago, fn ($q, $v) => $q->where('metodo_pago', $v))->when($r->estado, fn ($q, $v) => $q->where('estado', $v))->when($r->desde, fn ($q, $v) => $q->whereDate('fecha', '>=', $v))->when($r->hasta, fn ($q, $v) => $q->whereDate('fecha', '<=', $v))->when($r->user_id && $r->user()->rol === 'admin', fn ($q, $v) => $q->where('user_id', $v));
    }

    private function period(Request $r): array
    {
        $now = Carbon::now('America/Tegucigalpa'); $key = $r->input('periodo', 'hoy');
        if ($key === '7dias') $from = $now->copy()->subDays(6); elseif ($key === 'quincena') $from = $now->day <= 15 ? $now->copy()->startOfMonth() : $now->copy()->startOfMonth()->addDays(15); elseif ($key === 'mes') $from = $now->copy()->startOfMonth(); elseif ($key === 'personalizado' && $r->desde) $from = Carbon::parse($r->desde, 'America/Tegucigalpa'); else $from = $now->copy();
        $to = $key === 'personalizado' && $r->hasta ? Carbon::parse($r->hasta, 'America/Tegucigalpa') : $now->copy();
        return [$from->startOfDay(), $to->endOfDay()];
    }

    private function summary(int $empresa, Carbon $from, Carbon $to): array
    {
        $queryFrom = $from->copy()->setTimezone('UTC'); $queryTo = $to->copy()->setTimezone('UTC');
        $base = Venta::where('empresa_id', $empresa)->where('estado', 'confirmada')->whereBetween('fecha', [$queryFrom, $queryTo]);
        $count = (clone $base)->count(); $total = (float) (clone $base)->sum('total'); $sales = (clone $base)->get(['fecha', 'total']);
        $details = DetalleVenta::with('producto:id,unidad_medida')->whereHas('venta', fn ($q) => $q->where('empresa_id', $empresa)->where('estado', 'confirmada')->whereBetween('fecha', [$queryFrom, $queryTo]))->get(['producto_id', 'nombre_producto', 'cantidad_base', 'subtotal']);
        $daily = $sales->groupBy(fn ($sale) => Carbon::parse($sale->fecha, 'UTC')->setTimezone('America/Tegucigalpa')->format('Y-m-d'))->map(fn ($rows, $day) => (object) ['dia' => $day, 'total' => $rows->sum('total')])->values();
        $hourly = $sales->groupBy(function ($sale) { $hour = (int) Carbon::parse($sale->fecha, 'UTC')->setTimezone('America/Tegucigalpa')->format('G'); return str_pad((string) (intdiv($hour, 3) * 3), 2, '0', STR_PAD_LEFT).':00'; })->map(fn ($rows, $hour) => (object) ['hora' => $hour, 'total' => (float) $rows->sum('total'), 'cantidad' => $rows->count()])->sortBy('hora')->values();
        $payments = (clone $base)->selectRaw('metodo_pago, COUNT(*) as cantidad, SUM(total) as total')->groupBy('metodo_pago')->get();
        $products = $details->groupBy(fn ($detail) => $detail->producto_id ?: $detail->nombre_producto)->map(function ($rows) {
            $first = $rows->first();
            return ['nombre' => $first->nombre_producto, 'cantidad' => (float) $rows->sum('cantidad_base'), 'unidad' => $first->producto?->unidad_medida ?: 'unidad base', 'total' => (float) $rows->sum('subtotal')];
        })->sort(function ($a, $b) { return $b['cantidad'] <=> $a['cantidad'] ?: $b['total'] <=> $a['total']; })->take(3)->values();
        $days = max(1, $from->diffInDays($to) + 1); $previousFrom = $from->copy()->subDays($days)->startOfDay(); $previousTo = $from->copy()->subSecond(); $previousTotal = $this->confirmedTotal($empresa, $previousFrom, $previousTo);
        return ['count' => $count, 'total' => $total, 'average' => $count ? round($total / $count, 2) : 0, 'highest' => (float) ($sales->max('total') ?? 0), 'previous_total' => $previousTotal, 'change_percent' => $previousTotal > 0 ? round(($total - $previousTotal) / $previousTotal * 100, 1) : null, 'daily' => $daily, 'hourly' => $hourly, 'payments' => $payments, 'products' => $products, 'from' => $from, 'to' => $to];
    }

    private function confirmedTotal(int $empresa, Carbon $from, Carbon $to): float
    {
        return (float) Venta::where('empresa_id', $empresa)->where('estado', 'confirmada')->whereBetween('fecha', [$from->setTimezone('UTC'), $to->setTimezone('UTC')])->sum('total');
    }

    private function allow(Request $r, string $p): void { abort_unless($this->permissions->tienePermiso($r->user(), $p), 403); }
}
