<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGroupeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type'       => 'required|in:TD,TP',
            'filiere_id' => 'required|exists:filieres,id',
            'nom'        => [
                'required', 'string', 'max:50',
                Rule::unique('groupes', 'nom')
                    ->where(fn ($q) => $q->where('filiere_id', $this->filiere_id)->where('type', $this->type))
                    ->ignore($this->route('groupe')),   // ignore le groupe modifié
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.unique' => 'Ce nom de groupe existe déjà pour cette filière et ce type.',
            'type.in'    => 'Le type doit être TD ou TP.',
        ];
    }
}
