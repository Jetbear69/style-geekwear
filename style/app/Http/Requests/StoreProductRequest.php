<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'collection_id' => ['nullable', 'exists:collections,id'],
            'color_id' => ['nullable', 'exists:colors,id'],
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:180', 'unique:products,slug'],
            'short_description' => ['nullable', 'string', 'max:255'],

            'gender' => ['nullable', 'in:WOMAN,MAN,KIDS'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost' => ['required', 'numeric', 'min:0'],
            'featured' => ['boolean'],
            'status' => ['required', 'in:ACTIVE,INACTIVE'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'La categoría es obligatoria.',
            'category_id.exists' => 'La categoría seleccionada no existe.',

            'sku.required' => 'El SKU es obligatorio.',
            'sku.unique' => 'Ya existe un producto con ese SKU.',
            'name.required' => 'El nombre es obligatorio.',
            'slug.required' => 'El slug es obligatorio.',
            'slug.unique' => 'Ya existe un producto con ese slug.',
            'price.required' => 'El precio es obligatorio.',
            'cost.required' => 'El costo es obligatorio.',
        ];
    }
}
