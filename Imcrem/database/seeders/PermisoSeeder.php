<?php

namespace Database\Seeders;

use App\Models\Modulo;
use App\Models\Permiso;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use LogicException;

class PermisoSeeder extends Seeder
{
    public function run(): void
    {
        $actor = User::where('rol', 'superadmin')
            ->where('estado', true)
            ->first();

        if (! $actor) {
            throw new LogicException(
                'No existe un superadministrador activo.'
            );
        }

        $previous = Auth::user();
        Auth::setUser($actor);

        try {
            foreach ($this->catalogo() as $permiso) {
                $modulo = Modulo::where('codigo', $permiso['modulo'])->first();

                if (! $modulo) {
                    throw new LogicException(
                        "No existe el módulo {$permiso['modulo']}."
                    );
                }

                $existente = Permiso::withTrashed()
                    ->where('codigo', $permiso['codigo'])
                    ->first();

                if ($existente) {
                    continue;
                }

                $nuevo = new Permiso;
                $nuevo->forceFill([
                    'modulo_id' => $modulo->getKey(),
                    'codigo' => $permiso['codigo'],
                    'nombre' => $permiso['nombre'],
                    'descripcion' => $permiso['descripcion'],
                    'predeterminado_empleado' => $permiso['predeterminado'],
                    'estado' => true,
                ]);
                $nuevo->save();
            }
        } finally {
            if ($previous !== null) {
                Auth::setUser($previous);
            } else {
                Auth::forgetGuards();
            }
        }
    }

    private function catalogo(): array
    {
        return [
            ...$this->grupo('administracion_nominas', [
                ['consultar', 'Consultar empleados', false],
                ['registrar', 'Registrar empleados', false],
                ['editar', 'Editar empleados', false],
                ['desactivar', 'Desactivar empleados', false],
                ['consultar_nominas', 'Consultar nóminas', false],
                ['procesar_nominas', 'Procesar nóminas', false],
                ['pagar_nominas', 'Pagar nóminas', false],
                ['anular_nominas', 'Anular nóminas', false],
            ]),
            ...$this->grupo('gestion_comercial', [
                ['consultar_clientes', 'Consultar clientes', true],
                ['registrar_clientes', 'Registrar clientes', true],
                ['editar_clientes', 'Editar clientes', true],
                ['eliminar_clientes', 'Eliminar clientes', false],
                ['restaurar_clientes', 'Restaurar clientes', false],
                ['configurar_catalogo_publico', 'Configurar catálogo público', false],
                ['compartir_catalogo_publico', 'Compartir catálogo público', true],
            ]),
            ...$this->grupo('compras_inventario', [
                ['consultar_productos_existencias', 'Consultar productos y existencias', true],
                ['registrar_productos', 'Registrar productos', false],
                ['editar_productos', 'Editar productos', false],
                ['eliminar_productos', 'Eliminar productos', false],
                ['restaurar_productos', 'Restaurar productos', false],
                ['gestionar_categorias', 'Gestionar categorías', false],
                ['gestionar_presentaciones', 'Gestionar presentaciones', false],
                ['consultar_costos_compra', 'Consultar costos de compra', false],
                ['consultar_historial_precios', 'Consultar historial de precios', false],
                ['gestionar_proveedores', 'Gestionar proveedores', false],
                ['consultar_compras', 'Consultar compras', false],
                ['registrar_compras', 'Registrar compras', false],
                ['anular_compras', 'Anular compras', false],
                ['realizar_ajustes_inventario', 'Realizar ajustes de inventario', false],
                ['consultar_movimientos_inventario', 'Consultar movimientos de inventario', false],
            ]),
            ...$this->grupo('ventas_caja_cotizaciones', [
                ['consultar_ventas', 'Consultar ventas', true],
                ['registrar_ventas', 'Registrar ventas', true],
                ['aplicar_descuentos', 'Aplicar descuentos', false],
                ['anular_ventas', 'Anular ventas', false],
                ['imprimir_comprobantes', 'Imprimir comprobantes', true],
                ['consultar_cotizaciones', 'Consultar cotizaciones', true],
                ['crear_cotizaciones', 'Crear cotizaciones', true],
                ['editar_cotizaciones', 'Editar cotizaciones', true],
                ['cancelar_cotizaciones', 'Cancelar cotizaciones', false],
                ['convertir_cotizaciones_ventas', 'Convertir cotizaciones en ventas', true],
                ['consultar_caja', 'Consultar caja', false],
                ['abrir_caja', 'Abrir caja', false],
                ['cerrar_caja', 'Cerrar caja', false],
                ['registrar_movimientos_caja', 'Registrar movimientos de caja', false],
            ]),
            ...$this->grupo('gestion_financiera', [
                ['consultar_gastos', 'Consultar gastos', false],
                ['registrar_gastos', 'Registrar gastos', false],
                ['anular_gastos', 'Anular gastos', false],
                ['consultar_ganancias', 'Consultar ganancias', false],
                ['consultar_reportes_financieros', 'Consultar reportes financieros', false],
                ['exportar_reportes_financieros', 'Exportar reportes financieros', false],
            ]),
            ...$this->grupo('inteligencia_empresarial', [
                ['consultar_indicadores_empresariales', 'Consultar indicadores empresariales', false],
                ['consultar_rendimiento_productos', 'Consultar rendimiento de productos', false],
                ['consultar_analisis_crecimiento', 'Consultar análisis de crecimiento', false],
                ['exportar_analisis_empresariales', 'Exportar análisis empresariales', false],
            ]),
        ];
    }

    private function grupo(string $modulo, array $permisos): array
    {
        return array_map(
            static fn (array $permiso): array => [
                'modulo' => $modulo,
                'codigo' => $modulo.'.'.$permiso[0],
                'nombre' => $permiso[1],
                'descripcion' => $permiso[1],
                'predeterminado' => $permiso[2],
            ],
            $permisos,
        );
    }
}
