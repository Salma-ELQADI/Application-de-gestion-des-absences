<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateElementModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_\-]+$/',
                Rule::unique('element_modules', 'code')->ignore($this->route('element_module')),
            ],
            'volume_horaire' => ['nullable', 'integer', 'min:1', 'max:500'],
            'module_id' => ['required', 'integer', 'exists:modules,id'],
        ];
    }

    public function messages(): array
    {
        return (new StoreElementModuleRequest())->messages();
    }
}
