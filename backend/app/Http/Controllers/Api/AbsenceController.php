<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Affectation;
use App\Models\Etudiant;
use Illuminate\Http\Request;

class AbsenceController extends Controller
{
    // chef de departement: ghir les absences dyal departement dyalo
    private function requete(Request $request)
    {
        $user = $request->user();

        return Absence::query()->when(
            $user->role === 'chef_departement',
            fn ($q) => $q->whereHas('etudiant',
                fn ($e) => $e->where('departement_id', $user->departement_id))
        );
    }

    public function index(Request $request)
    {
        $query = $this->requete($request)->with(['etudiant', 'elementModule', 'enseignant']);

        foreach (['element_module_id', 'etudiant_id', 'date', 'seance'] as $champ) {
            if ($request->filled($champ)) {
                $query->where($champ, $request->input($champ));
            }
        }

        return response()->json($query->latest('date')->paginate($request->input('per_page', 10)));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'element_module_id' => 'required|exists:element_modules,id',
            'enseignant_id' => 'required|exists:enseignants,id',
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'seance' => 'required|string|max:20',
            'etudiant_ids' => 'required|array|min:1',
            'etudiant_ids.*' => 'distinct|exists:etudiants,id',
        ]);

        $affecte = Affectation::where('enseignant_id', $data['enseignant_id'])
            ->where('element_module_id', $data['element_module_id'])
            ->exists();
        abort_unless($affecte, 422, "Cet enseignant n'est pas affecté à cet élément de module.");

        $user = $request->user();
        if ($user->role === 'chef_departement') {
            $autres = Etudiant::whereIn('id', $data['etudiant_ids'])
                ->where('departement_id', '!=', $user->departement_id)
                ->exists();
            abort_if($autres, 403, "Étudiant hors de votre département.");
        }

        foreach ($data['etudiant_ids'] as $etudiantId) {
            Absence::firstOrCreate(
                [
                    'etudiant_id' => $etudiantId,
                    'element_module_id' => $data['element_module_id'],
                    'date' => $data['date'],
                    'seance' => $data['seance'],
                ],
                ['enseignant_id' => $data['enseignant_id']]
            );
        }

        return response()->json(['message' => 'Absences enregistrées.'], 201);
    }

    public function update(Request $request, Absence $absence)
    {
        abort_unless($this->requete($request)->whereKey($absence->id)->exists(), 403);

        $absence->update($request->validate(['justifiee' => 'required|boolean']));

        return response()->json(['message' => 'Absence modifiée.', 'data' => $absence]);
    }

    public function destroy(Request $request, Absence $absence)
    {
        abort_unless($this->requete($request)->whereKey($absence->id)->exists(), 403);

        $absence->delete();

        return response()->json(['message' => 'Absence supprimée.']);
    }
}