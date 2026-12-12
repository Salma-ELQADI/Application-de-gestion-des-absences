<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnseignantRequest;
use App\Http\Requests\UpdateEnseignantRequest;
use App\Models\Enseignant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnseignantController extends Controller
{
    /**
     * Liste paginée des enseignants avec recherche et filtre par département.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Enseignant::with('departement');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                  ->orWhere('prenom', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('departement_id')) {
            $query->where('departement_id', $request->input('departement_id'));
        }

        $enseignants = $query->orderBy('created_at', 'desc')
                             ->paginate($request->input('per_page', 10));

        return response()->json($enseignants, 200);
    }

    /**
     * Créer un enseignant.
     */
    public function store(StoreEnseignantRequest $request): JsonResponse
    {
        $enseignant = Enseignant::create($request->validated());
        $enseignant->load('departement');

        return response()->json([
            'message' => 'Enseignant créé avec succès.',
            'data' => $enseignant,
        ], 201);
    }

    /**
     * Consulter un enseignant.
     */
    public function show(Enseignant $enseignant): JsonResponse
    {
        $enseignant->load('departement');

        return response()->json([
            'data' => $enseignant,
        ], 200);
    }

    /**
     * Mettre à jour un enseignant.
     */
    public function update(UpdateEnseignantRequest $request, Enseignant $enseignant): JsonResponse
    {
        $enseignant->update($request->validated());

        return response()->json([
            'message' => 'Enseignant mis à jour avec succès.',
            'data' => $enseignant->fresh(['departement']),
        ], 200);
    }

    /**
     * Supprimer un enseignant.
     */
    public function destroy(Enseignant $enseignant): JsonResponse
    {
        $enseignant->delete();

        return response()->json([
            'message' => 'Enseignant supprimé avec succès.',
        ], 200);
    }
}
