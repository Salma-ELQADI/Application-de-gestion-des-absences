<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreElementModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:element_modules,code', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'volume_horaire' => ['nullable', 'integer', 'min:1', 'max:500'],
            'module_id' => ['required', 'integer', 'exists:modules,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom de l\'élément de module est obligatoire.',
            'nom.max' => 'Le nom ne doit pas dépasser 255 caractères.',
            'code.required' => 'Le code de l\'élément de module est obligatoire.',
            'code.unique' => 'Ce code est déjà utilisé par un autre élément de module.',
            'code.regex' => 'Le code ne doit contenir que des lettres, chiffres, tirets et underscores.',
            'code.max' => 'Le code ne doit pas dépasser 50 caractères.',
            'volume_horaire.integer' => 'Le volume horaire doit être un nombre entier.',
            'volume_horaire.min' => 'Le volume horaire doit être supérieur à 0.',
            'volume_horaire.max' => 'Le volume horaire ne doit pas dépasser 500 heures.',
            'module_id.required' => 'Le module est obligatoire.',
            'module_id.exists' => 'Le module sélectionné n\'existe pas.',
        ];
    }
}
