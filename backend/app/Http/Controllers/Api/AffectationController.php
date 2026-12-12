<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAffectationRequest;
use App\Http\Requests\UpdateAffectationRequest;
use App\Models\Affectation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AffectationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Affectation::with('elementModule.module');

        if ($request->filled('enseignant_id')) {
            $query->where('enseignant_id', $request->input('enseignant_id'));
        }

        return response()->json($query->latest()->paginate($request->input('per_page', 10)), 200);
    }

    public function store(StoreAffectationRequest $request): JsonResponse
    {
        $affectation = Affectation::create($request->validated());

        return response()->json([
            'message' => 'Affectation créée avec succès.',
            'data' => $affectation->load('elementModule.module'),
        ], 201);
    }

    public function update(UpdateAffectationRequest $request, Affectation $affectation): JsonResponse
    {
        $affectation->update($request->validated());

        return response()->json([
            'message' => 'Affectation modifiée avec succès.',
            'data' => $affectation->fresh(['elementModule.module']),
        ], 200);
    }

    public function destroy(Affectation $affectation): JsonResponse
    {
        $affectation->delete();

        return response()->json(['message' => 'Affectation supprimée avec succès.'], 200);
    }
}
