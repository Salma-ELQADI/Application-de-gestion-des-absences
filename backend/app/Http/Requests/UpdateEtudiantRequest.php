<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEtudiantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $etudiant = $this->route('etudiant');   // l'étudiant modifié (ignoré pour l'unicité)

        return [
            'cne'        => ['required', 'string', 'max:50', Rule::unique('etudiants', 'cne')->ignore($etudiant)],
            'nom'        => 'required|string|max:100',
            'prenom'     => 'required|string|max:100',
            'email'      => ['nullable', 'email', Rule::unique('etudiants', 'email')->ignore($etudiant)],
            'filiere_id' => 'required|exists:filieres,id',
        ];
    }
}
