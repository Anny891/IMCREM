<?php

namespace App\Http\Requests\Concerns;

trait SpanishIdentifierMessages
{
    public function messages(): array
    {
        return [
            'dni.regex' => 'El DNI debe contener exactamente 13 dígitos numéricos.',
            'dni.digits' => 'El DNI debe contener exactamente 13 dígitos numéricos.',
            'rtn.regex' => 'El RTN debe contener exactamente 14 dígitos numéricos.',
            'telefono.regex' => 'El teléfono debe contener exactamente 8 dígitos nacionales.',
            'whatsapp.regex' => 'El WhatsApp debe contener exactamente 8 dígitos nacionales.',
            'telefono_cliente.regex' => 'El teléfono debe contener exactamente 8 dígitos nacionales.',
            'rtn_cliente.regex' => 'El RTN debe contener exactamente 14 dígitos numéricos.',
        ];
    }
}
