<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absence extends Model
{
    protected $fillable = [
        'etudiant_id', 'element_module_id', 'enseignant_id',
        'date', 'seance', 'justifiee',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'justifiee' => 'boolean',
    ];

    public function etudiant()
    {
        return $this->belongsTo(Etudiant::class);
    }

    public function elementModule()
    {
        return $this->belongsTo(ElementModule::class);
    }

    public function enseignant()
    {
        return $this->belongsTo(Enseignant::class);
    }
}