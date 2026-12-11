<?php

namespace App\Services;

use App\Models\User;

class BusinessNavigationService
{
    public function for(User $user): array
    {
        if ($user->rol === 'superadmin') {
            return ['platform' => [['label' => 'Empresas', 'route' => 'empresas.index', 'icon' => 'building'], ['label' => 'Usuarios', 'route' => 'usuarios.index', 'icon' => 'users'], ['label' => 'Módulos', 'route' => 'modulos.index', 'icon' => 'grid'], ['label' => 'Bitácora', 'route' => 'bitacora.index', 'icon' => 'history'], ['label' => 'Configuración', 'route' => 'configuracion.index', 'icon' => 'settings']]];
        }
        $items = [
            'Operaciones' => [['label' => 'Ventas', 'icon' => 'sales', 'permission' => 'ventas_caja_cotizaciones.consultar_ventas'], ['label' => 'Inventario', 'icon' => 'inventory', 'permission' => 'compras_inventario.consultar_productos_existencias'], ['label' => 'Compras', 'icon' => 'purchases', 'permission' => 'compras_inventario.consultar_compras'], ['label' => 'Proveedores', 'icon' => 'suppliers', 'permission' => 'compras_inventario.gestionar_proveedores'], ['label' => 'Caja', 'icon' => 'cash', 'permission' => 'ventas_caja_cotizaciones.consultar_caja'], ['label' => 'Cotizaciones', 'icon' => 'quotes', 'permission' => 'ventas_caja_cotizaciones.consultar_cotizaciones']],
            'Administración' => [['label' => 'Clientes', 'icon' => 'customers', 'permission' => 'gestion_comercial.consultar_clientes'], ['label' => 'Empleados', 'icon' => 'employees', 'permission' => 'administracion_nominas.consultar', 'business_route' => $user->rol === 'admin' ? 'empleados.index' : null], ['label' => 'Nóminas', 'icon' => 'payroll', 'permission' => 'administracion_nominas.consultar_nominas'], ['label' => 'Gastos', 'icon' => 'expenses', 'permission' => 'gestion_financiera.consultar_gastos']],
            'Crecimiento' => [['label' => 'Catálogo público', 'icon' => 'catalog', 'permission' => 'gestion_comercial.configurar_catalogo_publico'], ['label' => 'Ganancias', 'icon' => 'profits', 'permission' => 'gestion_financiera.consultar_ganancias'], ['label' => 'Reportes', 'icon' => 'reports', 'permission' => 'gestion_financiera.consultar_reportes_financieros'], ['label' => 'Análisis empresarial', 'icon' => 'analysis', 'permission' => 'inteligencia_empresarial.consultar_indicadores_empresariales']],
        ];
        $permissionService = app(PermisoService::class);
        foreach ($items as $group => $links) { $items[$group] = array_values(array_map(function (array $link): array { $link['allowed'] = true; $link['route'] = $link['business_route'] ?? null; return $link; }, array_filter($links, fn (array $link): bool => $permissionService->tienePermiso($user, $link['permission'])))); }
        return ['business' => $items, 'preferences' => [['label' => 'Configuración empresarial', 'route' => 'empresa.configuracion', 'icon' => 'building', 'allowed' => $user->rol === 'admin'], ['label' => 'Mi perfil', 'route' => 'configuracion.index', 'icon' => 'settings', 'allowed' => true]]];
    }
}
