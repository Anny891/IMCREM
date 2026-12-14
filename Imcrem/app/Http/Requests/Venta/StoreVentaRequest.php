<?php
namespace App\Http\Requests\Venta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Http\Requests\Concerns\SpanishIdentifierMessages;
class StoreVentaRequest extends FormRequest
{
    use SpanishIdentifierMessages;
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void
    {
        if ($this->is('api/*')) {
            $key = $this->header('Idempotency-Key') ?: $this->input('idempotency_key');
            $this->merge(['idempotency_key' => $key]);
        }
        if ($this->filled('cliente_id')) $this->merge(['nombre_cliente' => null]);
    }
    public function rules(): array { return ['idempotency_key'=>'required|string|max:100','cliente_id'=>['nullable','integer',Rule::exists('clientes','id')->where(fn($q)=>$q->where('empresa_id',$this->user()->empresa_id)->where('estado',true))],'nombre_cliente'=>'nullable|string|max:150','rtn_cliente'=>'nullable|regex:/^\d{14}$/','telefono_cliente'=>'nullable|regex:/^\d{8}$/','metodo_pago'=>'required|in:efectivo,transferencia,tarjeta','efectivo_recibido'=>'nullable|numeric|min:0','confirmar_precio_bajo_costo'=>'nullable|boolean','descuento_tipo'=>'nullable|in:porcentaje,monto','descuento_valor'=>'nullable|numeric|min:0','detalles'=>'required|array|min:1','detalles.*.producto_id'=>'required|integer','detalles.*.presentacion_id'=>'nullable|integer','detalles.*.cantidad'=>'required|numeric|gt:0','detalles.*.precio_confirmado'=>'required|numeric|min:0','detalles.*.descuento_tipo'=>'nullable|in:porcentaje,monto','detalles.*.descuento_valor'=>'nullable|numeric|min:0']; }
}
