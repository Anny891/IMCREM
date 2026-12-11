<?php

namespace App\Queries;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Empleado;
use App\Models\Gasto;
use App\Models\Nomina;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Services\PermisoService;

class BusinessDashboardQuery
{
    public function resumen(User $user): array
    {
        $empresaId = $user->empresa_id;
        $permission = app(PermisoService::class);
        $cards = [
            ['label' => 'Ventas registradas', 'permission' => 'ventas_caja_cotizaciones.consultar_ventas', 'value' => fn () => Venta::where('empresa_id', $empresaId)->count(), 'icon' => 'sales'],
            ['label' => 'Productos registrados', 'permission' => 'compras_inventario.consultar_productos_existencias', 'value' => fn () => Producto::where('empresa_id', $empresaId)->count(), 'icon' => 'inventory'],
            ['label' => 'Clientes registrados', 'permission' => 'gestion_comercial.consultar_clientes', 'value' => fn () => Cliente::where('empresa_id', $empresaId)->count(), 'icon' => 'customers'],
            ['label' => 'Compras registradas', 'permission' => 'compras_inventario.consultar_compras', 'value' => fn () => Compra::where('empresa_id', $empresaId)->count(), 'icon' => 'purchases'],
            ['label' => 'Gastos registrados', 'permission' => 'gestion_financiera.consultar_gastos', 'value' => fn () => Gasto::where('empresa_id', $empresaId)->count(), 'icon' => 'expenses'],
            ['label' => 'Nóminas registradas', 'permission' => 'administracion_nominas.consultar_nominas', 'value' => fn () => Nomina::where('empresa_id', $empresaId)->count(), 'icon' => 'payroll'],
        ];

        return ['cards' => array_values(array_map(function (array $card) use ($permission, $user): array { $card['value'] = ($permission->tienePermiso($user, $card['permission'])) ? ($card['value'])() : null; $card['available'] = $card['value'] !== null; return $card; }, $cards)), 'counts' => ['empleados' => $permission->tienePermiso($user, 'administracion_nominas.consultar') ? Empleado::where('empresa_id', $empresaId)->count() : null]];
    }
}
