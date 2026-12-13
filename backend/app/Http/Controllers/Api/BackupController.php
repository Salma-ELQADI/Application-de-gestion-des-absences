<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BackupController extends Controller
{
    public function absences(Request $request)
    {
        $data = $request->validate(['annee' => 'nullable|integer|min:2000|max:2100']);

        $lignes = DB::table('absences')
            ->join('etudiants', 'etudiants.id', '=', 'absences.etudiant_id')
            ->join('element_modules', 'element_modules.id', '=', 'absences.element_module_id')
            ->join('enseignants', 'enseignants.id', '=', 'absences.enseignant_id')
            ->when(isset($data['annee']), fn ($q) => $q->whereYear('absences.date', $data['annee']))
            ->orderBy('absences.date')
            ->select('absences.id', 'etudiants.cne', 'etudiants.nom', 'etudiants.prenom',
                'element_modules.nom as element', 'enseignants.nom as enseignant',
                'absences.date', 'absences.seance', 'absences.justifiee')
            ->get();

        $nom = 'backup-absences-' . ($data['annee'] ?? 'toutes') . '.csv';

        return response()->streamDownload(function () use ($lignes) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['id', 'cne', 'nom', 'prenom', 'element_module', 'enseignant', 'date', 'seance', 'justifiee'], ';');
            foreach ($lignes as $l) {
                fputcsv($out, [$l->id, $l->cne, $l->nom, $l->prenom, $l->element,
                    $l->enseignant, $l->date, $l->seance, $l->justifiee ? 'oui' : 'non'], ';');
            }
            fclose($out);
        }, $nom, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}