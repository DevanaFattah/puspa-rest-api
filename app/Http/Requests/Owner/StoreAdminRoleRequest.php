<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreAdminRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $displayName = $this->input('display_name');

        if (is_string($displayName) && trim($displayName) !== '') {
            $trimmed = trim($displayName);
            $this->merge([
                'display_name' => $trimmed,
                'name' => Str::slug($trimmed),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'desc' => ['nullable', 'string', 'max:255'],
            'checkedIds' => ['nullable', 'array'],
            'checkedIds.*' => ['string'],
        ];
    }

    public function messages(): array
    {
        return [
            'display_name.required' => 'Nama jenis admin wajib diisi.',
            'name.unique' => 'Nama jenis admin tersebut sudah terdaftar.',
        ];
    }
}
