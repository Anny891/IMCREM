<?php
namespace App\Http\Requests\Inventario;
use Illuminate\Foundation\Http\FormRequest;
use App\Http\Requests\Concerns\SpanishIdentifierMessages;
class StoreProveedorRequest extends FormRequest {
    use SpanishIdentifierMessages;
    public function authorize(): bool { return true; }
    public function rules(): array { return ['nombre_comercial'=>'required|string|max:150','rtn'=>['nullable','regex:/^\d{14}$/'],'contacto'=>'nullable|string|max:150','telefono'=>['required','regex:/^\d{8}$/'],'email'=>'nullable|email|max:150','direccion'=>'nullable|string|max:255','estado'=>'nullable|boolean']; }
}
