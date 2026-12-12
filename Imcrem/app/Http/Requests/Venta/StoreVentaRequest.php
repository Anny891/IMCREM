<?php
namespace App\Http\Requests\Venta;
use Illuminate\Foundation\Http\FormRequest;
class StoreVentaRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['cliente_id'=>'nullable|integer','nombre_cliente'=>'nullable|string|max:150','rtn_cliente'=>'nullable|string|max:14','telefono_cliente'=>'nullable|string|max:20','metodo_pago'=>'required|in:efectivo,transferencia,tarjeta','efectivo_recibido'=>'nullable|numeric|min:0','confirmar_precio_bajo_costo'=>'nullable|boolean','descuento_tipo'=>'nullable|in:porcentaje,monto','descuento_valor'=>'nullable|numeric|min:0','detalles'=>'required|array|min:1','detalles.*.producto_id'=>'required|integer','detalles.*.presentacion_id'=>'nullable|integer','detalles.*.cantidad'=>'required|numeric|gt:0','detalles.*.descuento_tipo'=>'nullable|in:porcentaje,monto','detalles.*.descuento_valor'=>'nullable|numeric|min:0']; }
}
