<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('customer')->check();
    }

    public function rules(): array
    {
        $customerId = auth('customer')->id();

        return [
            'first_name' => ['required', 'string', 'min:2', 'max:100', "regex:/^(?=.*\p{L})[\p{L}\s'.-]+$/u"],
            'last_name' => ['required', 'string', 'min:2', 'max:100', "regex:/^(?=.*\p{L})[\p{L}\s'.-]+$/u"],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('customers', 'email')->ignore($customerId)],
            'dni' => ['nullable', 'string', 'size:8', 'regex:/^[0-9]+$/', Rule::unique('customers', 'dni')->ignore($customerId)],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^(?=(?:\D*\d){6,15}\D*$)[0-9+\s()-]+$/'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'El nombre es obligatorio.',
            'first_name.min' => 'El nombre debe tener al menos 2 letras.',
            'first_name.regex' => 'El nombre solo admite letras, espacios, apóstrofes, puntos y guiones.',
            'last_name.required' => 'Los apellidos son obligatorios.',
            'last_name.min' => 'Los apellidos deben tener al menos 2 letras.',
            'last_name.regex' => 'Los apellidos solo admiten letras, espacios, apóstrofes, puntos y guiones.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo válido.',
            'email.unique' => 'Ese correo ya está en uso por otra cuenta.',
            'dni.size' => 'El DNI debe tener 8 dígitos.',
            'dni.regex' => 'El DNI solo admite números.',
            'dni.unique' => 'Ese DNI ya está registrado.',
            'phone.regex' => 'El teléfono debe tener entre 6 y 15 dígitos y solo admite números, espacios y los símbolos + - ( ).',
            'profile_photo.image' => 'El avatar debe ser una imagen.',
            'profile_photo.mimes' => 'Formatos permitidos: JPG, PNG o WebP.',
            'profile_photo.max' => 'La imagen no debe superar 2 MB.',
        ];
    }
}
