<?php

namespace App\Models\Concerns;

use App\Models\ModelBase;
use LogicException;

/**
 * @mixin ModelBase
 */
trait ProtectsTransactions
{
    protected function validarEliminacion(): void
    {
        $estadosProtegidos = [
            'confirmado',
            'confirmada',
            'pagado',
            'pagada',
            'cerrado',
            'cerrada',
            'anulado',
            'anulada',
        ];

        if (in_array(
            $this->getRawOriginal('estado'),
            $estadosProtegidos,
            true
        )) {
            throw new LogicException(
                'No se puede eliminar directamente una operación protegida.'
            );
        }
    }
}