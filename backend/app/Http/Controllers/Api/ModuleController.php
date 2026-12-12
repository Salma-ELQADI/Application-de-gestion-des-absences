<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreModuleRequest;
use App\Http\Requests\UpdateModuleRequest;
use App\Models\Module;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    /**
     * Liste paginée des modules avec recherche et filtres (filière, semestre).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Module::with('filiere.departement')->withCount('elements');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('filiere_id')) {
            $query->where('filiere_id', $request->input('filiere_id'));
        }

        if ($request->filled('semestre')) {
            $query->where('semestre', $request->input('semestre'));
        }

        $modules = $query->orderBy('created_at', 'desc')
                         ->paginate($request->input('per_page', 10));

        return response()->json($modules, 200);
    }

    /**
     * Créer un module rattaché à une filière.
     */
    public function store(StoreModuleRequest $request): JsonResponse
    {
        $module = Module::create($request->validated());
        $module->load('filiere.departement')->loadCount('elements');

        return response()->json([
            'message' => 'Module créé avec succès.',
            'data' => $module,
        ], 201);
    }

    /**
     * Consulter un module avec ses éléments.
     */
    public function show(Module $module): JsonResponse
    {
        $module->load(['filiere.departement', 'elements'])->loadCount('elements');

        return response()->json([
            'data' => $module,
        ], 200);
    }

    /**
     * Mettre à jour un module.
     */
    public function update(UpdateModuleRequest $request, Module $module): JsonResponse
    {
        $module->update($request->validated());

        return response()->json([
            'message' => 'Module mis à jour avec succès.',
            'data' => $module->fresh(['filiere.departement'])->loadCount('elements'),
        ], 200);
    }

    /**
     * Supprimer un module.
     * Bloqué si des éléments de module y sont rattachés.
     */
    public function destroy(Module $module): JsonResponse
    {
        $elementsCount = $module->elements()->count();

        if ($elementsCount > 0) {
            return response()->json([
                'message' => "Impossible de supprimer ce module : il contient {$elementsCount} élément(s) de module. Veuillez d'abord supprimer ou déplacer ces éléments.",
                'elements_count' => $elementsCount,
            ], 422);
        }

        $module->delete();

        return response()->json([
            'message' => 'Module supprimé avec succès.',
        ], 200);
    }

    /**
     * Liste simple pour les listes déroulantes (filtrable par filière).
     */
    public function list(Request $request): JsonResponse
    {
        $query = Module::with('filiere:id,nom,code')
            ->select('id', 'nom', 'code', 'semestre', 'filiere_id');

        if ($request->filled('filiere_id')) {
            $query->where('filiere_id', $request->input('filiere_id'));
        }

        return response()->json([
            'data' => $query->orderBy('code')->get(),
        ], 200);
    }
}
