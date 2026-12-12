<?php

namespace App\Services;

use App\Models\Cotizacion;

class PublicLinkService
{
    public function quote(Cotizacion $quote): string
    {
        return $this->path('cotizacion/'.$quote->token_publico);
    }

    public function path(string $path): string
    {
        return rtrim((string) config('app.public_url'), '/').'/'.ltrim($path, '/');
    }
}
