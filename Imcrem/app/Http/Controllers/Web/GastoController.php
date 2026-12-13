<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Gasto;
use App\Services\{GastoService, PermisoService};
use Illuminate\Http\{Request, RedirectResponse};
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use LogicException;

class GastoController extends Controller
{
    public function index(Request $r, PermisoService $p): View
    {
        $this->allow($r, $p, 'gestion_financiera.consultar_gastos');
        [$from, $to] = $this->period($r);
        $base = Gasto::where('empresa_id', $r->user()->empresa_id);
        $q = (clone $base)->when($r->q, fn ($x, $v) => $x->where('concepto', 'like', "%$v%"))->when($r->estado, fn ($x, $v) => $x->where('estado', $v))->when($r->metodo_pago, fn ($x, $v) => $x->where('metodo_pago', $v))->whereBetween('fecha', [$from, $to]);
        $confirmed = (clone $q)->where('estado', 'confirmado');
        $daily = (clone $confirmed)->orderBy('fecha')->get(['fecha', 'monto'])->groupBy(fn ($g) => $g->fecha->setTimezone('America/Tegucigalpa')->format('d/m/Y'))->map(fn ($rows, $date) => ['date' => $date, 'total' => (float) $rows->sum('monto')])->values();
        $total = (float) $confirmed->sum('monto');
        $count = $confirmed->count();
        $today = Carbon::now('America/Tegucigalpa');
        return view('gastos.index', ['gastos' => $q->latest('fecha')->paginate(10)->withQueryString(), 'indicators' => ['hoy' => (float) (clone $base)->where('estado', 'confirmado')->whereDate('fecha', $today->toDateString())->sum('monto'), 'total' => $total, 'cantidad' => $count, 'promedio' => $count ? $total / $count : 0], 'daily' => $daily, 'periodo' => $r->input('periodo', 'mes'), 'canCancel' => $p->tienePermiso($r->user(), 'gestion_financiera.anular_gastos')]);
    }

    public function create(Request $r, PermisoService $p): View { $this->allow($r, $p, 'gestion_financiera.registrar_gastos'); return view('gastos.create'); }
    public function store(Request $r, GastoService $s, PermisoService $p): RedirectResponse { $this->allow($r, $p, 'gestion_financiera.registrar_gastos'); $d = $r->validate(['concepto' => 'required|string|max:150', 'monto' => 'required|numeric|gt:0', 'fecha' => 'required|date', 'metodo_pago' => 'required|in:efectivo,transferencia,tarjeta']); $s->crear($d, $r->user()); return redirect()->route('gastos.index')->with('status', 'Gasto registrado.'); }
    public function cancel(Request $r, int $id, GastoService $s, PermisoService $p): RedirectResponse { $this->allow($r, $p, 'gestion_financiera.anular_gastos'); $d = $r->validate(['motivo' => 'required|string|max:1000']); try { $gasto = Gasto::where('empresa_id', $r->user()->empresa_id)->findOrFail($id); $s->anular($gasto, $d['motivo'], $r->user()); return back()->with('status', 'Gasto anulado.'); } catch (LogicException $e) { return back()->withErrors(['form' => $e->getMessage()]); } }
    private function period(Request $r): array { $n = Carbon::now('America/Tegucigalpa'); $k = $r->input('periodo', 'mes'); if ($k === 'semana') $f = $n->copy()->startOfWeek(); elseif ($k === 'quincena') $f = $n->day <= 15 ? $n->copy()->startOfMonth() : $n->copy()->startOfMonth()->addDays(15); elseif ($k === 'mes') $f = $n->copy()->startOfMonth(); elseif ($k === 'rango' && $r->desde) $f = Carbon::parse($r->desde, 'America/Tegucigalpa'); else $f = $n->copy(); $t = $k === 'rango' && $r->hasta ? Carbon::parse($r->hasta, 'America/Tegucigalpa') : $n; return [$f->startOfDay(), $t->endOfDay()]; }
    private function allow(Request $r, PermisoService $p, string $x): void { abort_unless($p->tienePermiso($r->user(), $x), 403); }
}
