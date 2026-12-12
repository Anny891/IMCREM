<?php
namespace App\Http\Requests\Inventario;
use App\Models\{PresentacionProducto,Producto};
use App\Support\InventarioCantidad;
use Illuminate\Foundation\Http\FormRequest;
class StoreCompraRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void { if (is_string($this->detalles)) $this->merge(['detalles'=>json_decode($this->detalles,true) ?: []]); }
    public function rules(): array { return ['proveedor_id'=>'required|integer','fecha'=>'required|date','numero_factura'=>'nullable|string|max:50','metodo_pago'=>'required|in:efectivo,transferencia,tarjeta','observaciones'=>'nullable|string|max:2000','detalles'=>'required|array|min:1','detalles.*.producto_id'=>'required|integer','detalles.*.presentacion_id'=>'nullable|integer','detalles.*.cantidad'=>'required|numeric|min:0.001','detalles.*.costo'=>'required|numeric|min:0']; }
    public function withValidator($validator): void { $validator->after(function ($errors): void { foreach ((array)$this->input('detalles',[]) as $key=>$row) { $product=Producto::find($row['producto_id'] ?? 0); if (!$product) continue; $presentation=!empty($row['presentacion_id']) ? PresentacionProducto::where('producto_id',$product->id)->where('estado',true)->find($row['presentacion_id']) : null; $valid=$presentation ? InventarioCantidad::valida($row['cantidad'] ?? null,'Unidad',true) : InventarioCantidad::valida($row['cantidad'] ?? null,$product->unidad_medida,true); if (!$valid) $errors->errors()->add("detalles.$key.cantidad",'La cantidad no coincide con la unidad o presentación seleccionada.'); if ($presentation && !InventarioCantidad::valida($presentation->unidades_equivalentes,$product->unidad_medida,true)) $errors->errors()->add("detalles.$key.presentacion_id",'La equivalencia de la presentación no es válida.'); } }); }
}
