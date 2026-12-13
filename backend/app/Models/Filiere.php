<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Filiere extends Model
{
    use HasFactory;

    protected $table = 'filieres';

    protected $fillable = [
        'nom',
        'code',
        'departement_id',
    ];

    /**
     * Une filière appartient à un département.
     */
    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class, 'departement_id');
    }

    /**
     * Une filière possède plusieurs modules.
     */
    public function modules(): HasMany
    {
        return $this->hasMany(Module::class, 'filiere_id');
    }

    /** Une entité possède plusieurs étudiants. */
    public function etudiants(): HasMany
    {
        return $this->hasMany(Etudiant::class);
    }

    /** Une filière possède plusieurs groupes. */
    public function groupes(): HasMany
    {
        return $this->hasMany(Groupe::class, 'filiere_id');
    }
}
