<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAffectationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'enseignant_id' => ['required', 'integer', 'exists:enseignants,id'],
            'element_module_id' => [
                'required', 'integer', 'exists:element_modules,id',
                Rule::unique('affectations')
                    ->where(fn ($q) => $q->where('enseignant_id', $this->input('enseignant_id')))->ignore($this->route('affectation')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'element_module_id.required' => 'L\'élément de module est obligatoire.',
            'element_module_id.exists' => 'L\'élément de module sélectionné n\'existe pas.',
            'element_module_id.unique' => 'Cet enseignant est déjà affecté à cet élément de module.',
        ];
    }
}
