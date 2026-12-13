<?php

namespace App\Support;

use App\Models\{Affectation, Departement, ElementModule, Enseignant, Etudiant, Filiere, Module};
use Closure;
use Illuminate\Database\Eloquent\Builder;

/** Limite les données d'un chef de département à son département. */
class PorteeDepartement
{
    public static function enregistrer(): void
    {
        self::limiter(Departement::class, fn (Builder $q, $dep) => $q->where($q->qualifyColumn('id'), $dep));
        foreach ([Filiere::class, Enseignant::class, Etudiant::class] as $modele) {
            self::limiter($modele, fn (Builder $q, $dep) => $q->where($q->qualifyColumn('departement_id'), $dep));
        }
        self::limiter(Module::class, fn (Builder $q) => $q->whereHas('filiere'));
        self::limiter(ElementModule::class, fn (Builder $q) => $q->whereHas('module'));
        self::limiter(Affectation::class, fn (Builder $q) => $q->whereHas('enseignant')->whereHas('elementModule'));
    }

    private static function limiter(string $modele, Closure $filtre): void
    {
        $modele::addGlobalScope('departement', function (Builder $q) use ($filtre) {
            $user = auth()->user();
            if ($user?->role === 'chef_departement') {
                $filtre($q, $user->departement_id);
            }
        });
    }
}
