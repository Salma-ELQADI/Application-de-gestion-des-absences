<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:modules,code', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'semestre' => ['required', 'integer', 'between:1,10'],
            'filiere_id' => ['required', 'integer', 'exists:filieres,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom du module est obligatoire.',
            'nom.max' => 'Le nom ne doit pas dépasser 255 caractères.',
            'code.required' => 'Le code du module est obligatoire.',
            'code.unique' => 'Ce code est déjà utilisé par un autre module.',
            'code.regex' => 'Le code ne doit contenir que des lettres, chiffres, tirets et underscores.',
            'code.max' => 'Le code ne doit pas dépasser 50 caractères.',
            'semestre.required' => 'Le semestre est obligatoire.',
            'semestre.integer' => 'Le semestre doit être un nombre entier.',
            'semestre.between' => 'Le semestre doit être compris entre 1 et 10.',
            'filiere_id.required' => 'La filière est obligatoire.',
            'filiere_id.exists' => 'La filière sélectionnée n\'existe pas.',
        ];
    }
}
