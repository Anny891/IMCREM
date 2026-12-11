<?php

namespace App\Support;

use Illuminate\Support\Str;

final class HondurasCatalog
{
    private const LABELS = ['atlantida' => 'Atlántida', 'colon' => 'Colón', 'comayagua' => 'Comayagua', 'copan' => 'Copán', 'cortes' => 'Cortés', 'choluteca' => 'Choluteca', 'el paraiso' => 'El Paraíso', 'francisco morazan' => 'Francisco Morazán', 'gracias a dios' => 'Gracias a Dios', 'intibuca' => 'Intibucá', 'islas de la bahia' => 'Islas de la Bahía', 'la paz' => 'La Paz', 'lempira' => 'Lempira', 'ocotepeque' => 'Ocotepeque', 'olancho' => 'Olancho', 'santa barbara' => 'Santa Bárbara', 'valle' => 'Valle', 'yoro' => 'Yoro'];

    public static function data(): array
    {
        $raw = json_decode(file_get_contents(resource_path('data/honduras.json')), true, 512, JSON_THROW_ON_ERROR);
        $data = [];
        foreach (self::LABELS as $key => $label) { $data[$key] = ['label' => $label, 'municipios' => array_map([self::class, 'labelMunicipio'], $raw[$key] ?? [])]; }
        return $data;
    }

    public static function departamentos(): array { return array_map(fn ($item) => $item['label'], self::data()); }
    public static function municipios(string $departamento): array { return self::data()[self::normalize($departamento)]['municipios'] ?? []; }
    public static function contiene(?string $departamento, ?string $municipio): bool { return $departamento && $municipio && in_array(self::normalize($municipio), array_map([self::class, 'normalize'], self::municipios($departamento)), true); }
    public static function normalize(string $value): string { return preg_replace('/\s+/', ' ', strtolower(trim(Str::ascii($value)))); }
    private static function labelMunicipio(string $municipio): string { return mb_convert_case($municipio, MB_CASE_TITLE, 'UTF-8'); }
}
