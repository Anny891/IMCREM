<?php

namespace App\Services;

use App\Models\{DetalleVenta,Gasto,Nomina,Venta,Producto,User};
use Illuminate\Support\Carbon;

class BusinessIntelligenceService
{
    public function period(array $filters = []): array
    {
        $now = Carbon::now('America/Tegucigalpa'); $type = $filters['periodo'] ?? 'mes';
        if ($type === 'hoy') $from = $now->copy()->startOfDay(); elseif ($type === 'semana') $from = $now->copy()->startOfWeek(); elseif ($type === 'quincena') $from = $now->day <= 15 ? $now->copy()->startOfMonth() : $now->copy()->startOfMonth()->addDays(15); elseif ($type === 'anterior') $from = $now->copy()->subMonthNoOverflow()->startOfMonth(); elseif ($type === 'año') $from = $now->copy()->startOfYear(); elseif ($type === 'rango' && !empty($filters['desde'])) $from = Carbon::parse($filters['desde'], 'America/Tegucigalpa')->startOfDay(); else $from = $now->copy()->startOfMonth();
        if ($type === 'hoy') $to = $now->copy()->endOfDay(); elseif ($type === 'semana') $to = $now->copy()->endOfWeek(); elseif ($type === 'quincena') $to = $from->day === 1 ? $from->copy()->addDays(14)->endOfDay() : $from->copy()->endOfMonth()->endOfDay(); elseif ($type === 'anterior') $to = $from->copy()->endOfMonth()->endOfDay(); elseif ($type === 'rango' && !empty($filters['hasta'])) $to = Carbon::parse($filters['hasta'], 'America/Tegucigalpa')->endOfDay(); else $to = $type === 'año' ? $from->copy()->endOfYear() : $now->copy()->endOfDay();
        $days = max(1, $from->diffInDays($to) + 1); return ['from' => $from, 'to' => $to, 'days' => $days, 'label' => $from->format('d/m/Y').' – '.$to->format('d/m/Y')];
    }

    public function gains(User $user, array $filters = []): array
    {
        $period = $this->period($filters); $sales = $this->sales($user, $period); $income = (float) $sales->sum('total');
        $details = DetalleVenta::query()->whereHas('venta', fn ($q) => $q->where('empresa_id', $user->empresa_id)->where('estado', 'confirmada')->whereBetween('fecha', $this->utc($period)))->get();
        $cost = (float) $details->sum(fn ($d) => (float) $d->costo_unitario * (float) $d->cantidad_base); $gross = $income - $cost;
        $payroll = (float) Nomina::where('empresa_id', $user->empresa_id)->where('estado', 'pagada')->whereBetween('fecha_pago', $this->utc($period))->sum('total_pagar');
        $expenses = (float) Gasto::where('empresa_id', $user->empresa_id)->where('estado', 'confirmado')->whereBetween('fecha', $this->utc($period))->sum('monto'); $operating = $gross - $payroll - $expenses;
        $daily = $sales->groupBy(fn ($sale) => Carbon::parse($sale->fecha)->setTimezone('America/Tegucigalpa')->format('d/m'))->map(fn ($rows, $day) => ['label' => $day, 'income' => (float) $rows->sum('total')])->values();
        return compact('period','income','cost','gross','payroll','expenses','operating') + ['margin_gross' => $income ? $gross / $income * 100 : null, 'margin_operating' => $income ? $operating / $income * 100 : null, 'sales' => $sales->count(), 'daily' => $daily];
    }

    public function analysis(User $user, array $filters = []): array
    {
        $gains = $this->gains($user, $filters); $sales = $this->sales($user, $gains['period']); $details = DetalleVenta::with('producto')->whereHas('venta', fn ($q) => $q->where('empresa_id', $user->empresa_id)->where('estado', 'confirmada')->whereBetween('fecha', $this->utc($gains['period'])))->get();
        $products = $details->groupBy('producto_id')->map(fn ($rows) => ['name' => $rows->first()->nombre_producto, 'income' => (float) $rows->sum('subtotal'), 'gross' => (float) $rows->sum(fn ($d) => (float) $d->subtotal - (float) $d->costo_unitario * (float) $d->cantidad_base), 'unit' => $rows->first()->producto?->unidad_medida ?: 'Unidad'])->sortByDesc('income')->take(10)->values();
        $payments = $sales->groupBy('metodo_pago')->map(fn ($rows) => ['count' => $rows->count(), 'total' => (float) $rows->sum('total')]); $customers = $sales->groupBy(fn ($s) => $s->cliente_id ?: $s->nombre_cliente ?: 'Venta rápida')->map(fn ($rows, $name) => ['name' => $name, 'count' => $rows->count(), 'total' => (float) $rows->sum('total')])->sortByDesc('total')->take(5)->values();
        $daily = $sales->groupBy(fn ($sale) => Carbon::parse($sale->fecha)->setTimezone('America/Tegucigalpa')->format('d/m'))->map(fn ($rows, $day) => ['label' => $day, 'total' => (float) $rows->sum('total')])->values();
        return ['gains' => $gains, 'average' => $sales->count() ? $gains['income'] / $sales->count() : 0, 'payments' => $payments, 'products' => $products, 'customers' => $customers, 'daily' => $daily];
    }

    public function simulationProducts(User $user): \Illuminate\Support\Collection { return Producto::with(['categoria', 'presentaciones' => fn ($q) => $q->where('estado', true)])->where('empresa_id', $user->empresa_id)->where('estado', true)->orderBy('nombre')->get(); }

    public function simulate(array $data, User $user): array
    {
        $product = Producto::with('presentaciones')->where('empresa_id', $user->empresa_id)->where('estado', true)->findOrFail($data['producto_id']); $presentation = !empty($data['presentacion_id']) ? $product->presentaciones()->where('estado', true)->findOrFail($data['presentacion_id']) : null;
        $cost = $presentation ? (float) $product->costo_promedio * (float) $presentation->unidades_equivalentes : (float) $product->costo_promedio; $price = (float) ($data['precio'] ?? ($presentation?->precio_venta ?: $product->precio_venta)); $quantity = max(0.001, (float) ($data['cantidad'] ?? 1)); $base = ['cost' => $cost, 'price' => $price, 'quantity' => $quantity]; $scenario = ['cost' => max(0, (float) ($data['costo'] ?? $cost)), 'price' => max(0, (float) ($data['precio'] ?? $price)), 'quantity' => $quantity];
        foreach ([$base, $scenario] as &$row) { $row['unit_profit'] = $row['price'] - $row['cost']; $row['margin'] = $row['price'] > 0 ? $row['unit_profit'] / $row['price'] * 100 : null; $row['income'] = $row['price'] * $row['quantity']; $row['gross'] = $row['unit_profit'] * $row['quantity']; } unset($row);
        if (isset($data['margen_objetivo']) && (float) $data['margen_objetivo'] > 0 && (float) $data['margen_objetivo'] < 100) $scenario['price'] = $scenario['cost'] / (1 - ((float) $data['margen_objetivo'] / 100));
        $scenario['unit_profit'] = $scenario['price'] - $scenario['cost']; $scenario['margin'] = $scenario['price'] > 0 ? $scenario['unit_profit'] / $scenario['price'] * 100 : null; $scenario['income'] = $scenario['price'] * $scenario['quantity']; $scenario['gross'] = $scenario['unit_profit'] * $scenario['quantity'];
        return ['product' => $product, 'presentation' => $presentation, 'base' => $base, 'scenario' => $scenario, 'difference' => $scenario['gross'] - $base['gross']];
    }

    public function recommendations(User $user, array $filters = []): array
    {
        $analysis = $this->analysis($user, $filters); $recommendations = []; foreach ($analysis['products'] as $product) if ($product['gross'] < 0) $recommendations[] = ['level' => 'high', 'title' => 'Revisar precio', 'text' => $product['name'].' presenta margen negativo en el período.', 'action' => 'Evaluar en el simulador.'];
        $sold = $analysis['products']->pluck('name')->all(); $low = Producto::where('empresa_id', $user->empresa_id)->where('estado', true)->where('stock_actual', '<=', \DB::raw('stock_minimo'))->whereNotIn('nombre', $sold)->orderBy('stock_actual')->take(3)->get(); foreach ($low as $product) $recommendations[] = ['level' => 'medium', 'title' => 'Oportunidad de reposición', 'text' => $product->nombre.' tiene existencias cercanas al mínimo.', 'action' => 'Revisar inventario.'];
        return $recommendations;
    }

    public function sales(User $user, array $period): \Illuminate\Support\Collection { return Venta::where('empresa_id', $user->empresa_id)->where('estado', 'confirmada')->whereBetween('fecha', $this->utc($period))->get(); }
    private function utc(array $period): array { return [$period['from']->copy()->setTimezone('UTC'), $period['to']->copy()->setTimezone('UTC')]; }
}
