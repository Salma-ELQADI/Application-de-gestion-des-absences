<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGroupeRequest;
use App\Http\Requests\UpdateGroupeRequest;
use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\Groupe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GroupeController extends Controller
{
    /**
     * Département du chef connecté (null pour un administrateur : accès à tout).
     */
    private function departementDuChef(Request $request): ?int
    {
        $user = $request->user();

        if ($user?->role !== 'chef_departement') {
            return null;
        }

        abort_if($user->departement_id === null, 403, "Aucun département n'est rattaché à ce compte.");

        return $user->departement_id;
    }

    /** Refuse (403) si la filière n'appartient pas au département du chef. */
    private function autoriserFiliere(Request $request, int $filiereId): void
    {
        $dep = $this->departementDuChef($request);
        if ($dep !== null && Filiere::withoutGlobalScopes()->findOrFail($filiereId)->departement_id !== $dep) {
            abort(403, "Cette filière n'appartient pas à votre département.");
        }
    }

    /** Refuse (403) si le groupe n'appartient pas au département du chef. */
    private function autoriserGroupe(Request $request, Groupe $groupe): void
    {
        $this->autoriserFiliere($request, $groupe->filiere_id);
    }

    /**
     * Liste paginée avec recherche et filtres (type, filière, département).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Groupe::with('filiere')->withCount('etudiants');

        if ($request->filled('search')) {
            $query->where('nom', 'like', '%' . $request->input('search') . '%');
        }
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('filiere_id')) {
            $query->where('filiere_id', $request->input('filiere_id'));
        }

        // Un chef ne voit que son département ; l'admin peut filtrer par département
        $dep = $this->departementDuChef($request) ?? $request->input('departement_id');
        if ($dep) {
            $query->whereHas('filiere', fn ($q) => $q->where('departement_id', $dep));
        }

        $groupes = $query->orderBy('filiere_id')->orderBy('type')->orderBy('nom')
                         ->paginate($request->input('per_page', 10));

        return response()->json($groupes, 200);
    }

    public function store(StoreGroupeRequest $request): JsonResponse
    {
        $this->autoriserFiliere($request, (int) $request->input('filiere_id'));

        $groupe = Groupe::create($request->validated())->load('filiere')->loadCount('etudiants');

        return response()->json([
            'message' => 'Groupe créé avec succès.',
            'data' => $groupe,
        ], 201);
    }

    /**
     * Consulter un groupe avec la liste de ses étudiants.
     */
    public function show(Request $request, Groupe $groupe): JsonResponse
    {
        $this->autoriserGroupe($request, $groupe);

        $groupe->load(['filiere', 'etudiants'])->loadCount('etudiants');

        return response()->json(['data' => $groupe], 200);
    }

    public function update(UpdateGroupeRequest $request, Groupe $groupe): JsonResponse
    {
        $this->autoriserGroupe($request, $groupe);                          // groupe actuel
        $this->autoriserFiliere($request, (int) $request->input('filiere_id')); // nouvelle filière

        $groupe->update($request->validated());

        return response()->json([
            'message' => 'Groupe mis à jour avec succès.',
            'data' => $groupe->fresh(['filiere'])->loadCount('etudiants'),
        ], 200);
    }

    public function destroy(Request $request, Groupe $groupe): JsonResponse
    {
        $this->autoriserGroupe($request, $groupe);

        $groupe->delete();   // les affectations disparaissent avec lui (cascade)

        return response()->json(['message' => 'Groupe supprimé avec succès.'], 200);
    }

    /**
     * Affecter des étudiants à un groupe (répartition manuelle).
     * Un étudiant déjà dans un autre groupe du même type est déplacé.
     */
    public function affecter(Request $request, Groupe $groupe): JsonResponse
    {
        $this->autoriserGroupe($request, $groupe);

        $data = $request->validate([
            'etudiant_ids'   => 'required|array|min:1',
            'etudiant_ids.*' => 'integer|exists:etudiants,id',
        ]);

        // Les étudiants doivent appartenir à la filière du groupe
        $horsFiliere = Etudiant::whereIn('id', $data['etudiant_ids'])
            ->where('filiere_id', '!=', $groupe->filiere_id)->count();

        if ($horsFiliere > 0) {
            return response()->json([
                'message' => "{$horsFiliere} étudiant(s) n'appartiennent pas à la filière de ce groupe.",
            ], 422);
        }

        DB::transaction(function () use ($groupe, $data) {
            // autres groupes de même filière et même type
            $autres = Groupe::where('filiere_id', $groupe->filiere_id)
                ->where('type', $groupe->type)
                ->where('id', '!=', $groupe->id)
                ->pluck('id');

            // retirer ces étudiants des autres groupes (déplacement)
            DB::table('etudiant_groupe')
                ->whereIn('groupe_id', $autres)
                ->whereIn('etudiant_id', $data['etudiant_ids'])
                ->delete();

            $groupe->etudiants()->syncWithoutDetaching($data['etudiant_ids']);
        });

        return response()->json([
            'message' => 'Étudiant(s) affecté(s) avec succès.',
            'data' => $groupe->fresh(['filiere'])->loadCount('etudiants'),
        ], 200);
    }

    /**
     * Retirer un étudiant d'un groupe.
     */
    public function retirer(Request $request, Groupe $groupe, Etudiant $etudiant): JsonResponse
    {
        $this->autoriserGroupe($request, $groupe);

        $groupe->etudiants()->detach($etudiant->id);

        return response()->json(['message' => 'Étudiant retiré du groupe.'], 200);
    }

    /**
     * Répartition automatique et équilibrée des étudiants d'une filière
     * dans les groupes d'un type donné (TD ou TP).
     */
    public function repartir(Request $request): JsonResponse
    {
        $data = $request->validate([
            'filiere_id' => 'required|exists:filieres,id',
            'type'       => 'required|in:TD,TP',
        ]);

        $this->autoriserFiliere($request, (int) $data['filiere_id']);

        $groupes = Groupe::where('filiere_id', $data['filiere_id'])
            ->where('type', $data['type'])->orderBy('nom')->get();

        if ($groupes->isEmpty()) {
            return response()->json([
                'message' => "Aucun groupe {$data['type']} pour cette filière. Créez d'abord des groupes.",
            ], 422);
        }

        $etudiantIds = Etudiant::where('filiere_id', $data['filiere_id'])
            ->orderBy('nom')->orderBy('prenom')->pluck('id');

        DB::transaction(function () use ($groupes, $etudiantIds) {
            // vider les anciennes affectations de ces groupes
            DB::table('etudiant_groupe')->whereIn('groupe_id', $groupes->pluck('id'))->delete();

            // distribuer à tour de rôle : 1er -> groupe 1, 2e -> groupe 2, ... puis on recommence
            foreach ($etudiantIds as $i => $etudiantId) {
                $groupes[$i % $groupes->count()]->etudiants()->attach($etudiantId);
            }
        });

        return response()->json([
            'message' => "{$etudiantIds->count()} étudiant(s) réparti(s) dans {$groupes->count()} groupe(s) {$data['type']}.",
        ], 200);
    }
}
