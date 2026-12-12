<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateModuleRequest extends FormRequest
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
                Rule::unique('modules', 'code')->ignore($this->route('module')),
            ],
            'semestre' => ['required', 'integer', 'between:1,10'],
            'filiere_id' => ['required', 'integer', 'exists:filieres,id'],
        ];
    }

    public function messages(): array
    {
        return (new StoreModuleRequest())->messages();
    }
}
