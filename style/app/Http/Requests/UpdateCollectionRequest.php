<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('collections', 'name')->ignore($this->route('id'))->whereNull('deleted_at'),
            ],
            'status' => 'required|in:ACTIVE,INACTIVE',
        ];
    }
}
