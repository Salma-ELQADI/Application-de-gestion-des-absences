<?php

namespace App\Imports;

use App\Models\Etudiant;
use App\Models\Filiere;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class EtudiantsImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;   // nombre de lignes importées
    public array $errors = [];  // lignes en erreur : ['ligne' => n, 'erreur' => '...']

    // ": void" est obligatoire avec maatwebsite/excel 4
    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            $this->errors[] = ['ligne' => 1, 'erreur' => 'Le fichier est vide.'];
            return;
        }

        // 1. Vérifier que les colonnes obligatoires existent dans l'en-tête
        $colonnes = array_keys($rows->first()->toArray());
        $manquantes = array_diff(['cne', 'nom', 'prenom', 'filiere_code'], $colonnes);
        if (! empty($manquantes)) {
            $this->errors[] = ['ligne' => 1, 'erreur' => 'Colonnes manquantes : ' . implode(', ', $manquantes)];
            return;
        }

        // 2. Charger les filières une seule fois (recherche rapide par code)
        $filieres = Filiere::all()->keyBy(fn ($f) => strtoupper($f->code));
        $cnesVus = [];    // CNE déjà lus dans ce fichier (détecte les doublons internes)
        $emailsVus = [];

        foreach ($rows as $index => $row) {
            $ligne = $index + 2;   // +1 pour l'en-tête, +1 car l'index commence à 0

            // Nettoyer les valeurs (Excel peut renvoyer des nombres)
            $data = [
                'cne'          => trim((string) ($row['cne'] ?? '')),
                'nom'          => trim((string) ($row['nom'] ?? '')),
                'prenom'       => trim((string) ($row['prenom'] ?? '')),
                'email'        => trim((string) ($row['email'] ?? '')) ?: null,
                'filiere_code' => strtoupper(trim((string) ($row['filiere_code'] ?? ''))),
            ];

            // Ignorer les lignes totalement vides
            if (! array_filter($data)) {
                continue;
            }

            // 3. Validation des champs
            $validator = Validator::make($data, [
                'cne'          => 'required|max:50',
                'nom'          => 'required|max:100',
                'prenom'       => 'required|max:100',
                'email'        => 'nullable|email',
                'filiere_code' => 'required',
            ], [
                'required' => 'Le champ :attribute est obligatoire.',
                'email'    => 'L\'adresse email est invalide.',
                'max'      => 'Le champ :attribute est trop long.',
            ]);

            if ($validator->fails()) {
                $this->errors[] = ['ligne' => $ligne, 'erreur' => $validator->errors()->first()];
                continue;
            }

            // 4. La filière doit exister
            $filiere = $filieres->get($data['filiere_code']);
            if (! $filiere) {
                $this->errors[] = ['ligne' => $ligne, 'erreur' => "Filière introuvable : {$data['filiere_code']}."];
                continue;
            }

            // 5. CNE et email uniques (dans le fichier ET dans la base)
            if (isset($cnesVus[$data['cne']]) || Etudiant::withoutGlobalScopes()->where('cne', $data['cne'])->exists()) {
                $this->errors[] = ['ligne' => $ligne, 'erreur' => "CNE déjà existant : {$data['cne']}."];
                continue;
            }
            if ($data['email'] && (isset($emailsVus[$data['email']]) || Etudiant::withoutGlobalScopes()->where('email', $data['email'])->exists())) {
                $this->errors[] = ['ligne' => $ligne, 'erreur' => "Email déjà utilisé : {$data['email']}."];
                continue;
            }

            // 6. Création, avec rattachement automatique au département de la filière
            Etudiant::create([
                'cne'            => $data['cne'],
                'nom'            => $data['nom'],
                'prenom'         => $data['prenom'],
                'email'          => $data['email'],
                'filiere_id'     => $filiere->id,
                'departement_id' => $filiere->departement_id,
            ]);

            $cnesVus[$data['cne']] = true;
            if ($data['email']) {
                $emailsVus[$data['email']] = true;
            }
            $this->imported++;
        }
    }
}
