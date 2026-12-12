<?php
namespace App\Http\Requests\Cliente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class StoreClienteRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void { $this->merge(['nombre'=>trim((string)$this->nombre),'dni'=>$this->clean($this->dni),'rtn'=>$this->clean($this->rtn),'telefono'=>$this->clean($this->telefono),'email'=>$this->nullable($this->email),'direccion'=>$this->nullable($this->direccion)]); }
    public function rules(): array { $route=$this->route('cliente'); $id=is_object($route)?$route->id:$route; return ['nombre'=>'required|string|max:150','dni'=>['nullable','regex:/^\d{13}$/',Rule::unique('clientes','dni')->where(fn($q)=>$q->where('empresa_id',$this->user()->empresa_id))->ignore($id)],'rtn'=>'nullable|regex:/^\d{14}$/','telefono'=>'nullable|regex:/^\d{8}$/','email'=>'nullable|email|max:150','direccion'=>'nullable|string|max:255','clasificacion'=>'required|in:regular,frecuente,exclusivo','estado'=>'nullable|boolean']; }
    private function clean(mixed $value): ?string { $value=preg_replace('/\D+/','',(string)$value); return $value!==''?$value:null; }
    private function nullable(mixed $value): ?string { $value=trim((string)$value); return $value!==''?$value:null; }
}
