<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateAdminRoleRequest extends FormRequest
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
        $roleId = $this->route('role');

        return [
            'display_name' => ['sometimes', 'required', 'string', 'max:100'],
            'name' => [
                'sometimes', 'required', 'string', 'max:100',
                Rule::unique('roles', 'name')->ignore($roleId),
            ],
            'desc' => ['nullable', 'string', 'max:255'],
            'checkedIds' => ['sometimes', 'array'],
            'checkedIds.*' => ['string'],
        ];
    }
}
