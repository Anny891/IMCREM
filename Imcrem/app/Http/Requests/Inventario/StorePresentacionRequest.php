<?php
namespace App\Http\Requests\Inventario;
use App\Models\Producto;
use App\Support\InventarioCantidad;
use Illuminate\Foundation\Http\FormRequest;
class StorePresentacionRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['nombre'=>'required|string|max:100','unidades_equivalentes'=>'required|numeric|min:0.001','precio_venta'=>'required|numeric|min:0','estado'=>'nullable|boolean']; }
    public function withValidator($validator): void { $validator->after(function ($errors): void { $product=Producto::find($this->route('producto')); if ($product && !InventarioCantidad::valida($this->input('unidades_equivalentes'),$product->unidad_medida,true)) $errors->errors()->add('unidades_equivalentes','La equivalencia no coincide con la unidad base.'); }); }
}
