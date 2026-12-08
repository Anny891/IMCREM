<?php

namespace App\Models\Concerns;

use App\Models\Compra;
use App\Models\Cotizacion;
use App\Models\DetalleCompra;
use App\Models\DetalleCotizacion;
use App\Models\DetalleNomina;
use App\Models\DetalleVenta;
use App\Models\Nomina;
use App\Models\Venta;
use LogicException;

trait ProtectsTransactionDetails
{
    protected function validarEliminacion(): void
    {
        $this->validarPadrePersistido();
    }

    protected function validarHistorial(): void
    {
        $this->validarPadrePersistido();
    }

    protected function validarPadrePersistido(): void
    {
        [$parentClass, $foreignKey] = $this->detalleParentDefinition();
        $parentIds = array_unique(array_filter([
            $this->getRawOriginal($foreignKey),
            $this->getAttribute($foreignKey),
        ]));

        foreach ($parentIds as $parentId) {
            $parent = $parentClass::withTrashed()->find($parentId);
            if ($parent !== null && $this->parentIsProtected($parent)) {
                throw new LogicException(
                    'No se puede modificar ni eliminar el detalle de una operacion protegida.'
                );
            }
        }
    }

    protected function detalleParentDefinition(): array
    {
        return match (static::class) {
            DetalleCompra::class => [Compra::class, 'compra_id'],
            DetalleVenta::class => [Venta::class, 'venta_id'],
            DetalleNomina::class => [Nomina::class, 'nomina_id'],
            DetalleCotizacion::class => [Cotizacion::class, 'cotizacion_id'],
            default => throw new LogicException('Modelo de detalle no configurado.'),
        };
    }

    protected function parentIsProtected(object $parent): bool
    {
        $state = strtolower((string) $parent->getRawOriginal('estado'));

        if ($parent instanceof Compra || $parent instanceof Venta) {
            return in_array($state, ['confirmado', 'confirmada', 'anulado', 'anulada'], true);
        }

        if ($parent instanceof Nomina) {
            return in_array($state, ['pagado', 'pagada', 'confirmado', 'confirmada', 'anulado', 'anulada'], true);
        }

        if ($parent instanceof Cotizacion) {
            if ($parent->getRawOriginal('fecha_aceptacion') !== null) {
                return true;
            }

            if (in_array($state, ['aceptado', 'aceptada', 'convertido', 'convertida'], true)) {
                return true;
            }

            return Venta::withTrashed()
                ->where('cotizacion_id', $parent->getKey())
                ->exists();
        }

        return false;
    }
}
