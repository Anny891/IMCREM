<?php

namespace App\Models\Concerns;

use LogicException;

trait ImmutableHistory
{
    protected function validarHistorial(): void
    {
        throw new LogicException(
            'Este registro histórico no puede modificarse, eliminarse ni restaurarse.'
        );
    }
}