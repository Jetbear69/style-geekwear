<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'district' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
            'type' => ['required', 'in:Venta,Servicio'],
            'attention' => ['required', 'string', 'max:255'],
            'origin' => ['required', 'string', 'max:50'],
            'payment_status' => ['required', 'string', 'max:50'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'shipping_type' => ['nullable', 'in:COURIER,EXPRESS,Courier,Express'],
            'items' => ['required', 'array'],
            'items.*.product_id' => ['required_if:type,Venta', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.size' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'El cliente es obligatorio.',
            'customer_id.exists' => 'El cliente seleccionado no existe.',
            'address.required' => 'La dirección es obligatoria.',
            'type.required' => 'El tipo es obligatorio.',
            'type.in' => 'Tipo no válido.',
            'attention.required' => 'El campo atención es obligatorio.',
            'origin.required' => 'El origen es obligatorio.',
            'payment_status.required' => 'El estado de pago es obligatorio.',
            'items.required' => 'Debe agregar al menos un artículo.',
            'items.array' => 'Los artículos deben ser un arreglo.',
        ];
    }
}
