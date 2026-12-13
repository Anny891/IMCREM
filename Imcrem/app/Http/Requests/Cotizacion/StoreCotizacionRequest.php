<?php
namespace App\Http\Requests\Cotizacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Http\Requests\Concerns\SpanishIdentifierMessages;
class StoreCotizacionRequest extends FormRequest
{
 use SpanishIdentifierMessages;
 public function authorize(): bool{return in_array($this->user()?->rol,['admin','empleado'],true);}
 protected function prepareForValidation(): void { if ($this->filled('cliente_id')) $this->merge(['nombre_cliente' => null]); }
 public function rules(): array{return ['cliente_id'=>['nullable','integer',Rule::exists('clientes','id')->where(fn($q)=>$q->where('empresa_id',$this->user()->empresa_id)->where('estado',true))],'nombre_cliente'=>'nullable|string|max:150','telefono_cliente'=>'nullable|regex:/^\d{8}$/','rtn_cliente'=>'nullable|regex:/^\d{14}$/','fecha_vencimiento'=>'required|date','descuento_tipo'=>'nullable|in:porcentaje,monto','descuento_valor'=>'nullable|numeric|min:0','observaciones'=>'nullable|string|max:2000','detalles'=>'required|array|min:1','detalles.*.producto_id'=>'required|integer','detalles.*.presentacion_id'=>'nullable|integer','detalles.*.cantidad'=>'required|numeric|gt:0','detalles.*.descuento_tipo'=>'nullable|in:porcentaje,monto','detalles.*.descuento_valor'=>'nullable|numeric|min:0'];}
}
