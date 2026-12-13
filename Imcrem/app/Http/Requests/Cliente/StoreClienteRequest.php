<?php
namespace App\Http\Requests\Cliente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Http\Requests\Concerns\SpanishIdentifierMessages;
class StoreClienteRequest extends FormRequest
{
    use SpanishIdentifierMessages;
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void { $this->merge(['nombre'=>trim((string)$this->nombre),'dni'=>$this->nullable($this->dni),'rtn'=>$this->nullable($this->rtn),'telefono'=>$this->nationalPhone($this->telefono),'email'=>$this->nullable($this->email),'direccion'=>$this->nullable($this->direccion)]); }
    public function rules(): array { $route=$this->route('cliente'); $id=is_object($route)?$route->id:$route; return ['nombre'=>'required|string|max:150','dni'=>['nullable','regex:/^\d{13}$/',Rule::unique('clientes','dni')->where(fn($q)=>$q->where('empresa_id',$this->user()->empresa_id))->ignore($id)],'rtn'=>'nullable|regex:/^\d{14}$/','telefono'=>'nullable|regex:/^\d{8}$/','email'=>'nullable|email|max:150','direccion'=>'nullable|string|max:255','clasificacion'=>'required|in:regular,frecuente,exclusivo','estado'=>'nullable|boolean']; }
    private function nullable(mixed $value): ?string { $value=trim((string)$value); return $value!==''?$value:null; }
    private function nationalPhone(mixed $value): ?string { $value=$this->nullable($value); if ($value !== null && preg_match('/^[+\d\s-]+$/', $value)) { $digits=preg_replace('/\D/','',$value); if (strlen($digits)===8) return $digits; if (strlen($digits)===11 && str_starts_with($digits,'504')) return substr($digits,3); } return $value; }
}
