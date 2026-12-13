<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Imports\EtudiantsImport;
use App\Http\Requests\StoreEtudiantRequest;
use App\Http\Requests\UpdateEtudiantRequest;
use App\Models\Etudiant;
use App\Models\Filiere;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class EtudiantController extends Controller
{
    /**
     * Liste paginée avec recherche et filtre par filière.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Etudiant::with(['filiere', 'departement']);

        // Un chef de département ne voit que les étudiants de son département
        $user = $request->user();
        if ($user && $user->role === 'chef_departement') {
            $query->where('departement_id', $user->departement_id);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                  ->orWhere('prenom', 'like', "%{$search}%")
                  ->orWhere('cne', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('filiere_id')) {
            $query->where('filiere_id', $request->input('filiere_id'));
        }

        $etudiants = $query->orderBy('nom')->orderBy('prenom')
                           ->paginate($request->input('per_page', 10));

        return response()->json($etudiants, 200);
    }

    /**
     * Créer un étudiant (le département est déduit de la filière).
     */
    public function store(StoreEtudiantRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['departement_id'] = Filiere::findOrFail($data['filiere_id'])->departement_id;

        $etudiant = Etudiant::create($data)->load(['filiere', 'departement']);

        return response()->json([
            'message' => 'Étudiant créé avec succès.',
            'data' => $etudiant,
        ], 201);
    }

    /**
     * Consulter un étudiant.
     */
    public function show(Etudiant $etudiant): JsonResponse
    {
        return response()->json([
            'data' => $etudiant->load(['filiere', 'departement']),
        ], 200);
    }

    /**
     * Mettre à jour un étudiant.
     */
    public function update(UpdateEtudiantRequest $request, Etudiant $etudiant): JsonResponse
    {
        $data = $request->validated();
        $data['departement_id'] = Filiere::findOrFail($data['filiere_id'])->departement_id;

        $etudiant->update($data);

        return response()->json([
            'message' => 'Étudiant mis à jour avec succès.',
            'data' => $etudiant->fresh(['filiere', 'departement']),
        ], 200);
    }

    /**
     * Supprimer un étudiant.
     */
    public function destroy(Etudiant $etudiant): JsonResponse
    {
        $etudiant->delete();

        return response()->json([
            'message' => 'Étudiant supprimé avec succès.',
        ], 200);
    }

    /**
     * Importer des étudiants depuis un fichier Excel (xlsx, xls) ou CSV.
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|extensions:xlsx,xls,csv|max:5120',   // 5 Mo maximum
        ], [
            'file.required'   => 'Le fichier est obligatoire.',
            'file.extensions' => 'Le fichier doit être au format xlsx, xls ou csv.',
            'file.max'        => 'Le fichier ne doit pas dépasser 5 Mo.',
        ]);

        $import = new EtudiantsImport();
        Excel::import($import, $request->file('file'));

        $erreurs = count($import->errors);

        return response()->json([
            'message' => "{$import->imported} étudiant(s) importé(s), {$erreurs} ligne(s) en erreur.",
            'imported' => $import->imported,
            'errors' => $import->errors,
        ], 200);
    }
}
