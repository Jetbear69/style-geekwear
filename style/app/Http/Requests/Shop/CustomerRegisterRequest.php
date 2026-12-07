<?php

namespace App\Http\Requests\Shop;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class CustomerRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ\' ]+$/u'],
            'last_name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ\' ]+$/u'],
            'email' => ['required', 'string', 'email', 'max:150', function ($attribute, $value, $fail) {
                $exists = Customer::where('email', strtolower(trim((string) $value)))->exists();

                if ($exists) {
                    $fail('Ya existe una cuenta con ese correo. Inicia sesión o recupera tu contraseña.');
                }
            }],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'El nombre es obligatorio.',
            'first_name.min' => 'El nombre debe tener al menos 2 letras.',
            'first_name.regex' => 'El nombre solo admite letras y espacios.',
            'last_name.required' => 'Los apellidos son obligatorios.',
            'last_name.min' => 'Los apellidos deben tener al menos 2 letras.',
            'last_name.regex' => 'Los apellidos solo admiten letras y espacios.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo válido, ej. tucorreo@email.com.',
            'email.unique' => 'Ya existe una cuenta con ese correo. Inicia sesión.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
            'password.letters' => 'La contraseña debe contener al menos una letra.',
            'password.numbers' => 'La contraseña debe contener al menos un número.',
            'password.mixed' => 'La contraseña debe tener al menos una mayúscula y una minúscula.',
            'password.symbols' => 'La contraseña debe contener al menos un símbolo.',
        ];
    }

    /**
     * Crea el cliente de la tienda. Las cuentas creadas manualmente por el
     * admin se recuperan con el flujo de restablecimiento de contraseña,
     * nunca reclamándolas desde el registro público sin verificar el correo.
     */
    public function createCustomer(): Customer
    {
        return Customer::create([
            'first_name' => trim($this->input('first_name')),
            'last_name' => trim($this->input('last_name')),
            'email' => strtolower(trim($this->input('email'))),
            'password' => $this->input('password'),
            'status' => 'ACTIVE',
            'password_set_at' => now(),
        ]);
    }
}
