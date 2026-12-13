<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEtudiantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cne'        => 'required|string|max:50|unique:etudiants,cne',
            'nom'        => 'required|string|max:100',
            'prenom'     => 'required|string|max:100',
            'email'      => 'nullable|email|unique:etudiants,email',
            'filiere_id' => 'required|exists:filieres,id',
        ];
    }

    public function messages(): array
    {
        return [
            'cne.unique'          => 'Ce CNE existe déjà.',
            'filiere_id.required' => 'La filière est obligatoire.',
        ];
    }
}
