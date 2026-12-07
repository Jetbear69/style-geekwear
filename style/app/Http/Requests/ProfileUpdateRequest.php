<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'phone' => ['nullable', 'digits:9'],
            'username' => [
                'nullable',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'profile_photo' => ['nullable', function (string $attribute, $value, \Closure $fail) {
                if (!$value instanceof \Illuminate\Http\UploadedFile) {
                    return;
                }

                if (!file_exists($value->getRealPath())) {
                    return;
                }

                if (!$value->isValid()) {
                    $fail('El archivo subido no es válido.');

                    return;
                }

                $mime = $value->getMimeType();

                if (!in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], true)) {
                    $fail('Formato no permitido. Solo se aceptan JPG, JPEG, PNG y WEBP.');

                    return;
                }

                if ($value->getSize() > 2 * 1024 * 1024) {
                    $fail('El archivo supera el tamaño máximo permitido de 2 MB.');
                }
            }],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    public function prepareForValidation(): void
    {
        $username = $this->input('username');

        if ($this->user()->username !== null) {
            // Si el usuario ya tiene username, conservarlo si no envía uno nuevo
            if ($username === '' || $username === null) {
                $this->merge(['username' => $this->user()->username]);
            }
        } else {
            // Si el usuario no tiene username, puede establecerlo una vez
            if ($username === '' || $username === null) {
                $this->merge(['username' => null]);
            }
        }
    }

    public function messages(): array
    {
        return [
            'phone.digits' => 'El celular debe tener 9 dígitos numéricos.',
            'username.unique' => 'Este nombre de usuario ya está en uso.',
            'username.alpha_dash' => 'El nombre de usuario solo puede contener letras, números y guiones, sin espacios ni acentos.',
            'username.max' => 'El nombre de usuario no puede tener más de 50 caracteres.',
        ];
    }
}
