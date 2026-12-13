<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Departement extends Model
{
    use HasFactory;

    protected $table = 'departements';

    protected $fillable = [
        'nom',
        'description',
    ];

    /**
     * Un département possède plusieurs filières.
     */
    public function filieres(): HasMany
    {
        return $this->hasMany(Filiere::class, 'departement_id');
    }

    /**
     * Un département possède plusieurs enseignants.
     */
    public function enseignants(): HasMany
    {
        return $this->hasMany(Enseignant::class, 'departement_id');
    }

    /** Une entité possède plusieurs étudiants. */
    public function etudiants(): HasMany
    {
        return $this->hasMany(Etudiant::class);
    }
}
