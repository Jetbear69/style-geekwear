<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'carrier_tracking' => ['nullable', 'string', 'max:100'],
            'courier_name' => ['nullable', 'string', 'max:120'],
            'delivery_person' => ['nullable', 'string', 'max:120'],
            'delivery_person_type' => ['nullable', 'string', 'in:Interno,Externo'],
            'vehicle' => ['nullable', 'string', 'max:50'],
            'shipped_at' => ['nullable', 'date'],
            'estimated_delivery' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'carrier_tracking.max' => 'El código de seguimiento no debe superar 100 caracteres.',
            'courier_name.max' => 'El nombre del courier no debe superar 120 caracteres.',
            'delivery_person.max' => 'El repartidor no debe superar 120 caracteres.',
            'delivery_person_type.in' => 'El tipo de repartidor seleccionado no es válido.',
            'vehicle.max' => 'El vehículo no debe superar 50 caracteres.',
            'shipped_at.date' => 'La fecha de envío no es válida.',
            'estimated_delivery.date' => 'La entrega estimada no es válida.',
            'estimated_delivery.after_or_equal' => 'La entrega estimada no puede ser anterior a hoy.',
            'notes.max' => 'Las observaciones no deben superar 500 caracteres.',
        ];
    }
}
