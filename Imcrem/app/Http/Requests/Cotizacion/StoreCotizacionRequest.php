<?php
namespace App\Http\Requests\Cotizacion;
use Illuminate\Foundation\Http\FormRequest;
class StoreCotizacionRequest extends FormRequest
{
 public function authorize(): bool{return in_array($this->user()?->rol,['admin','empleado'],true);}
 public function rules(): array{return ['cliente_id'=>'nullable|integer','nombre_cliente'=>'nullable|string|max:150','telefono_cliente'=>'nullable|string|max:20','rtn_cliente'=>'nullable|string|max:14','fecha_vencimiento'=>'required|date','descuento_tipo'=>'nullable|in:porcentaje,monto','descuento_valor'=>'nullable|numeric|min:0','observaciones'=>'nullable|string|max:2000','detalles'=>'required|array|min:1','detalles.*.producto_id'=>'required|integer','detalles.*.presentacion_id'=>'nullable|integer','detalles.*.cantidad'=>'required|numeric|gt:0','detalles.*.descuento_tipo'=>'nullable|in:porcentaje,monto','detalles.*.descuento_valor'=>'nullable|numeric|min:0'];}
}
