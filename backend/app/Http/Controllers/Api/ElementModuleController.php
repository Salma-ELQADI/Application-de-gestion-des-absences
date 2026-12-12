<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreElementModuleRequest;
use App\Http\Requests\UpdateElementModuleRequest;
use App\Models\ElementModule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ElementModuleController extends Controller
{
    /**
     * Liste paginée des éléments de module avec recherche et filtres (module, filière).
     */
    public function index(Request $request): JsonResponse
    {
        $query = ElementModule::with('module.filiere');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('module_id')) {
            $query->where('module_id', $request->input('module_id'));
        }

        if ($request->filled('filiere_id')) {
            $filiereId = $request->input('filiere_id');
            $query->whereHas('module', fn ($q) => $q->where('filiere_id', $filiereId));
        }

        $elements = $query->orderBy('created_at', 'desc')
                          ->paginate($request->input('per_page', 10));

        return response()->json($elements, 200);
    }

    /**
     * Créer un élément de module rattaché à un module.
     */
    public function store(StoreElementModuleRequest $request): JsonResponse
    {
        $element = ElementModule::create($request->validated());
        $element->load('module.filiere');

        return response()->json([
            'message' => 'Élément de module créé avec succès.',
            'data' => $element,
        ], 201);
    }

    /**
     * Consulter un élément de module.
     */
    public function show(ElementModule $elementModule): JsonResponse
    {
        $elementModule->load('module.filiere.departement');

        return response()->json([
            'data' => $elementModule,
        ], 200);
    }

    /**
     * Mettre à jour un élément de module.
     */
    public function update(UpdateElementModuleRequest $request, ElementModule $elementModule): JsonResponse
    {
        $elementModule->update($request->validated());

        return response()->json([
            'message' => 'Élément de module mis à jour avec succès.',
            'data' => $elementModule->fresh(['module.filiere']),
        ], 200);
    }

    /**
     * Supprimer un élément de module.
     */
    public function destroy(ElementModule $elementModule): JsonResponse
    {
        $elementModule->delete();

        return response()->json([
            'message' => 'Élément de module supprimé avec succès.',
        ], 200);
    }
}
