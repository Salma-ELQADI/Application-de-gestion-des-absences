<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Etudiant extends Model
{
    use HasFactory;

    protected $table = 'etudiants';

    protected $fillable = ['cne', 'nom', 'prenom', 'email', 'filiere_id', 'departement_id'];

    /** Un étudiant appartient à une filière. */
    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class, 'filiere_id');
    }

    /** Un étudiant appartient à un département. */
    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class, 'departement_id');
    }

    /** Un étudiant peut être dans plusieurs groupes (un TD et un TP). */
    public function groupes(): BelongsToMany
    {
        return $this->belongsToMany(Groupe::class, 'etudiant_groupe');
    }
}
