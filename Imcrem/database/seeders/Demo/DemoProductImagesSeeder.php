<?php

namespace Database\Seeders\Demo;

use App\Models\{Empresa,Producto,User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use LogicException;

final class DemoProductImagesSeeder extends Seeder
{
    private const DEMOS = [
        'demo-dulceria-vida' => ['prefix'=>'DV','files'=>['dulceria-dulces.svg','dulceria-chocolates.svg','dulceria-bebidas.svg']],
        'demo-papeleria-mundo-creativo' => ['prefix'=>'PM','files'=>['papeleria-cuadernos.svg','papeleria-escritura.svg','papeleria-arte.svg']],
    ];

    public function run(): void
    {
        $actor=User::where('rol','superadmin')->where('estado',true)->first();
        if (!$actor) throw new LogicException('Se requiere un superadministrador activo.');
        $previous=Auth::user(); Auth::setUser($actor);
        try { DB::transaction(function (): void { foreach(self::DEMOS as $slug=>$definition) $this->completeCompany($slug,$definition); }); }
        finally { $previous ? Auth::setUser($previous) : Auth::forgetUser(); }
    }

    private function completeCompany(string $slug,array $definition): void
    {
        $company=Empresa::where('slug',$slug)->whereNull('deleted_at')->first();
        if (!$company) { $this->command?->warn("No se encontró la empresa demo {$slug}; no se modificó nada."); return; }
        $changed=0;
        $products=Producto::where('empresa_id',$company->id)->where('codigo','like',$definition['prefix'].'-%')->whereNull('deleted_at')->get();
        foreach($products as $product){$number=$this->number($product->codigo,$definition['prefix']);if($number<1||$number>30)continue;$relative='img/demo/productos/'.$definition['files'][($number-1)%3];if(!filled($product->imagen)){$this->publish($relative);$product->forceFill(['imagen'=>$relative,'updated_by'=>$product->created_by])->saveQuietly();$changed++;}elseif(str_starts_with($product->imagen,'img/demo/productos/'))$this->publish($product->imagen);}
        $this->command?->info("{$company->nombre}: {$changed} imagen(es) faltante(s) completada(s); las existentes fueron conservadas.");
    }

    private function number(string $code,string $prefix): int
    { $value=substr($code,strlen($prefix)+1); return ctype_digit($value)?(int)$value:0; }

    private function publish(string $relative): void
    {
        $source=public_path($relative); if(!is_file($source))throw new LogicException("Falta el archivo demo {$relative}.");
        foreach([storage_path('app/public/'.$relative),public_path('storage/'.$relative)] as $target){File::ensureDirectoryExists(dirname($target));if(!is_file($target))File::copy($source,$target);}
    }
}
