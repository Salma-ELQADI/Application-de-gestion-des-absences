<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EtatController extends Controller
{
    private function calculer(Request $request): array
    {
        $data = $request->validate([
            'niveau' => 'required|in:filiere,module,element',
            'debut' => 'required|date_format:Y-m-d',
            'fin' => 'required|date_format:Y-m-d|after_or_equal:debut',
            'seuil' => 'nullable|integer|min:1',
        ]);

        $user = $request->user();
        $seuil = (int) ($data['seuil'] ?? 3);

        // chef de departement: etat mensuel (meme mois) w ghir departement dyalo
        if ($user->role === 'chef_departement') {
            abort_unless(substr($data['debut'], 0, 7) === substr($data['fin'], 0, 7), 422,
                'Le chef de département consulte un état mensuel.');
        }

        $lignes = DB::table('absences')
            ->join('element_modules', 'element_modules.id', '=', 'absences.element_module_id')
            ->join('modules', 'modules.id', '=', 'element_modules.module_id')
            ->join('filieres', 'filieres.id', '=', 'modules.filiere_id')
            ->whereBetween('absences.date', [$data['debut'], $data['fin']])
            ->when($user->role === 'chef_departement',
                fn ($q) => $q->where('filieres.departement_id', $user->departement_id))
            ->select(
                'absences.etudiant_id', 'absences.justifiee',
                'filieres.id as filiere_id', 'filieres.nom as filiere',
                'modules.id as module_id', 'modules.nom as module',
                'element_modules.id as element_id', 'element_modules.nom as element'
            )
            ->get();

        [$cle, $libelle] = match ($data['niveau']) {
            'filiere' => ['filiere_id', fn ($l) => $l->filiere],
            'module' => ['module_id', fn ($l) => $l->module . ' (' . $l->filiere . ')'],
            'element' => ['element_id', fn ($l) => $l->element . ' - ' . $l->module],
        };

        $lignesEtat = $lignes->groupBy($cle)->map(function ($groupe) use ($libelle, $seuil) {
            $nonJustifiees = $groupe->filter(fn ($l) => (int) $l->justifiee === 0);

            // etudiants li dépassaw seuil dyal absences non justifiées
            $depassements = $nonJustifiees->groupBy('etudiant_id')
                ->filter(fn ($a) => $a->count() >= $seuil)
                ->count();

            return [
                'libelle' => $libelle($groupe->first()),
                'total' => $groupe->count(),
                'justifiees' => $groupe->count() - $nonJustifiees->count(),
                'non_justifiees' => $nonJustifiees->count(),
                'etudiants_depassant_seuil' => $depassements,
                'depasse' => $depassements > 0,
            ];
        })->sortByDesc('non_justifiees')->values();

        return [$lignesEtat, $seuil];
    }

    public function index(Request $request)
    {
        [$lignes, $seuil] = $this->calculer($request);

        return response()->json(['seuil' => $seuil, 'data' => $lignes]);
    }

    public function export(Request $request)
    {
        [$lignes] = $this->calculer($request);

        return response()->streamDownload(function () use ($lignes) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 pour Excel
            fputcsv($out, ['Libellé', 'Total', 'Justifiées', 'Non justifiées', 'Étudiants au-dessus du seuil'], ';');
            foreach ($lignes as $l) {
                fputcsv($out, [$l['libelle'], $l['total'], $l['justifiees'],
                    $l['non_justifiees'], $l['etudiants_depassant_seuil']], ';');
            }
            fclose($out);
        }, 'etat-absences.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}