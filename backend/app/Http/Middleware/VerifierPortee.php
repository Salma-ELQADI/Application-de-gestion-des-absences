<?php

namespace App\Http\Middleware;

use App\Models\{Departement, ElementModule, Enseignant, Etudiant, Filiere, Module};
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;

/** Empêche un chef d'écrire des données rattachées à un autre département. */
class VerifierPortee
{
    private const CHAMPS = [
        'departement_id' => Departement::class,
        'filiere_id' => Filiere::class,
        'module_id' => Module::class,
        'element_module_id' => ElementModule::class,
        'enseignant_id' => Enseignant::class,
        'etudiant_ids' => Etudiant::class,
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->role === 'chef_departement') {
            abort_if($user->departement_id === null, 403, "Aucun département n'est rattaché à ce compte.");

            if (! $request->isMethod('GET')) {
                foreach (self::CHAMPS as $champ => $modele) {
                    $ids = array_unique(array_filter(Arr::wrap($request->input($champ))));
                    abort_if($ids && $modele::whereKey($ids)->count() !== count($ids), 403,
                        "Cet élément n'appartient pas à votre département.");
                }
            }
        }

        return $next($request);
    }
}
