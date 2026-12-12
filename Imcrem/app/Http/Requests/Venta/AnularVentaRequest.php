<?php
namespace App\Http\Requests\Venta;
use Illuminate\Foundation\Http\FormRequest;
class AnularVentaRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['motivo'=>'required|string|min:5|max:500']; }
}
