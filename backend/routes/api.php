<?php

use App\Http\Controllers\Api\AffectationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DepartementController;
use App\Http\Controllers\Api\ElementModuleController;
use App\Http\Controllers\Api\EnseignantController;
use App\Http\Controllers\Api\FiliereController;
use App\Http\Controllers\Api\ModuleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes API — Gestion des Absences
|--------------------------------------------------------------------------
*/

// Routes publiques (authentification)
Route::post('/login', [AuthController::class, 'login']);

// Routes protégées par Sanctum
Route::middleware(['auth:sanctum', \App\Http\Middleware\VerifierPortee::class])->group(function () {

    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Tableau de bord
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

    // Départements
    Route::apiResource('departements', DepartementController::class)->only(['index', 'show']);
    Route::apiResource('departements', DepartementController::class)->except(['index', 'show'])
        ->middleware(\App\Http\Middleware\EnsureAdmin::class);

    // Filières
    Route::apiResource('filieres', FiliereController::class);

    // Modules
    Route::get('/modules-list', [ModuleController::class, 'list']);
    Route::apiResource('modules', ModuleController::class);

    // Éléments de module
    Route::apiResource('element-modules', ElementModuleController::class);

    // Enseignants
    Route::get('/enseignants-list', function () {
        $enseignants = \App\Models\Enseignant::select('id', 'nom', 'prenom')
            ->orderBy('nom')
            ->get();

        return response()->json(['data' => $enseignants], 200);
    });
    Route::apiResource('enseignants', EnseignantController::class);
// Étudiants
Route::post('etudiants/import', [\App\Http\Controllers\Api\EtudiantController::class, 'import']);
Route::apiResource('etudiants', \App\Http\Controllers\Api\EtudiantController::class);

Route::post('groupes/repartir', [\App\Http\Controllers\Api\GroupeController::class, 'repartir']);
Route::apiResource('groupes', \App\Http\Controllers\Api\GroupeController::class);
Route::post('groupes/{groupe}/etudiants', [\App\Http\Controllers\Api\GroupeController::class, 'affecter']);
Route::delete('groupes/{groupe}/etudiants/{etudiant}', [\App\Http\Controllers\Api\GroupeController::class, 'retirer']);
    // Absences
    Route::apiResource('absences', \App\Http\Controllers\Api\AbsenceController::class)->except(['show']);
        // États
    Route::get('/etats', [\App\Http\Controllers\Api\EtatController::class, 'index']);
    Route::get('/etats/export', [\App\Http\Controllers\Api\EtatController::class, 'export']);

    // Backup (admin seulement)
    Route::get('/backup/absences', [\App\Http\Controllers\Api\BackupController::class, 'absences'])
        ->middleware(\App\Http\Middleware\EnsureAdmin::class);
    // Affectations
    Route::apiResource('affectations', AffectationController::class)->except(['show']);

    // Liste des filières pour les listes déroulantes (modules)
    Route::get('/filieres-list', function () {
        $filieres = \App\Models\Filiere::select('id', 'nom', 'code')
            ->when(request()->user()?->role === 'chef_departement',
                fn ($q) => $q->where('departement_id', request()->user()->departement_id))
            ->orderBy('nom')
            ->get();

        return response()->json(['data' => $filieres], 200);
    });

    // Liste des départements pour la liste déroulante (filières)
    Route::get('/departements-list', function () {
        $departements = \App\Models\Departement::select('id', 'nom')
            ->orderBy('nom')
            ->get();

        return response()->json(['data' => $departements], 200);
    });
});
