<?php
namespace App\Http\Requests\Inventario;
use App\Models\Producto;
use App\Support\InventarioCantidad;
use Illuminate\Foundation\Http\FormRequest;
class AjusteInventarioRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['tipo_movimiento'=>'required|in:ajuste_entrada,ajuste_salida','cantidad'=>'required|numeric|min:0.001','motivo'=>'required|string|max:500']; }
    public function withValidator($validator): void { $validator->after(function ($errors): void { $product=Producto::find($this->route('producto')); if ($product && !InventarioCantidad::valida($this->input('cantidad'),$product->unidad_medida,true)) $errors->errors()->add('cantidad','La cantidad no coincide con la unidad de medida.'); }); }
}
