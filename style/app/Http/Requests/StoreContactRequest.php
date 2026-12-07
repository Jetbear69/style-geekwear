<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80', 'regex:/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ\' ]+$/u', 'not_regex:/[0-9]/'],
            'email' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/'],
            'subject' => ['required', 'string', 'in:producto,pedido,envios,cambios,otro'],
            'message' => ['required', 'string', 'min:10', 'max:1000'],
            // Honeypot anti-spam: debe llegar vacío.
            'company' => ['nullable', 'string', 'max:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre completo es obligatorio.',
            'name.min' => 'Ingresa tu nombre (mínimo 2 letras).',
            'name.max' => 'El nombre no debe superar 80 caracteres.',
            'name.regex' => 'Usa solo letras y espacios, sin números ni símbolos.',
            'name.not_regex' => 'El nombre no debe contener números.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.regex' => 'Ingresa un correo válido, ej. tucorreo@email.com.',
            'email.max' => 'El correo no debe superar 120 caracteres.',
            'subject.required' => 'Selecciona el motivo de tu consulta.',
            'subject.in' => 'Selecciona un motivo válido.',
            'message.required' => 'El mensaje es obligatorio.',
            'message.min' => 'Cuéntanos un poco más (mínimo 10 caracteres).',
            'message.max' => 'El mensaje no debe superar 1000 caracteres.',
        ];
    }
}
