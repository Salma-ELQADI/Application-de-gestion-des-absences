<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEnseignantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'email', 'max:150',
                'unique:enseignants,email,' . $this->route('enseignant')->id,
            ],
            'telephone' => ['nullable', 'string', 'max:20'],
            'departement_id' => ['required', 'integer', 'exists:departements,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom de l\'enseignant est obligatoire.',
            'prenom.required' => 'Le prénom de l\'enseignant est obligatoire.',
            'email.required' => 'L\'email est obligatoire.',
            'email.email' => 'L\'email n\'est pas valide.',
            'email.unique' => 'Cet email est déjà utilisé par un autre enseignant.',
            'departement_id.required' => 'Le département est obligatoire.',
            'departement_id.exists' => 'Le département sélectionné n\'existe pas.',
        ];
    }
}
