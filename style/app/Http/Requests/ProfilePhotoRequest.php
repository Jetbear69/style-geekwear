<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfilePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'profile_photo' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'profile_photo.required' => 'Debes seleccionar una imagen.',
            'profile_photo.image' => 'El archivo debe ser una imagen válida.',
            'profile_photo.mimes' => 'Formato no permitido. Solo se aceptan JPG, JPEG, PNG y WEBP.',
            'profile_photo.max' => 'El archivo supera el tamaño máximo permitido de 2 MB.',
        ];
    }
}
