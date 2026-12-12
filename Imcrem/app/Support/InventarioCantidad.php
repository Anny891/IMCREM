<?php

namespace App\Support;

use Illuminate\Support\Str;

final class InventarioCantidad
{
    private const DECIMALES = ['libra', 'kilogramo', 'gramo', 'litro', 'mililitro', 'metro', 'centimetro'];

    public static function permiteDecimales(?string $unidad): bool
    { return in_array(self::normalizar($unidad), self::DECIMALES, true); }

    public static function valida(mixed $value, ?string $unidad, bool $positiva = false): bool
    {
        if (! is_numeric($value)) return false;
        $text = trim((string) $value); if ($text === '' || (float) $value < 0 || ($positiva && (float) $value <= 0)) return false;
        [$whole, $fraction] = array_pad(explode('.', $text, 2), 2, '');
        if (strlen($fraction) > 3) return false;
        return self::permiteDecimales($unidad) || (float) $value === (float) $whole;
    }

    public static function normalizar(?string $unidad): string
    { return Str::lower(Str::ascii(trim((string) $unidad))); }

    public static function step(?string $unidad): string
    { return self::permiteDecimales($unidad) ? '0.001' : '1'; }

    public static function decimales(?string $unidad): int
    { return self::permiteDecimales($unidad) ? 3 : 0; }

    public static function formato(mixed $value): string
    { $text=number_format((float)$value,3,'.',''); return rtrim(rtrim($text,'0'),'.') ?: '0'; }
}
