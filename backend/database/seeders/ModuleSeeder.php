<?php

namespace Database\Seeders;

use App\Models\ElementModule;
use App\Models\Filiere;
use App\Models\Module;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    /**
     * Données de démonstration — ne pas utiliser comme données réelles de l'établissement.
     */
    public function run(): void
    {
        $modules = [
            // Génie Logiciel
            ['filiere' => 'GL', 'code' => 'GL-M1', 'nom' => 'Programmation Orientée Objet', 'semestre' => 1, 'elements' => [
                ['code' => 'GL-M1-E1', 'nom' => 'Java', 'volume_horaire' => 30],
                ['code' => 'GL-M1-E2', 'nom' => 'UML et conception', 'volume_horaire' => 24],
            ]],
            ['filiere' => 'GL', 'code' => 'GL-M2', 'nom' => 'Bases de données', 'semestre' => 1, 'elements' => [
                ['code' => 'GL-M2-E1', 'nom' => 'SQL et modélisation', 'volume_horaire' => 30],
                ['code' => 'GL-M2-E2', 'nom' => 'Administration MySQL', 'volume_horaire' => 20],
            ]],
            ['filiere' => 'GL', 'code' => 'GL-M3', 'nom' => 'Développement Web', 'semestre' => 2, 'elements' => [
                ['code' => 'GL-M3-E1', 'nom' => 'HTML, CSS et JavaScript', 'volume_horaire' => 28],
                ['code' => 'GL-M3-E2', 'nom' => 'Frameworks Laravel et React', 'volume_horaire' => 36],
            ]],

            // Réseaux et Télécommunications
            ['filiere' => 'RT', 'code' => 'RT-M1', 'nom' => 'Réseaux informatiques', 'semestre' => 1, 'elements' => [
                ['code' => 'RT-M1-E1', 'nom' => 'Modèles OSI et TCP/IP', 'volume_horaire' => 26],
                ['code' => 'RT-M1-E2', 'nom' => 'Routage et commutation', 'volume_horaire' => 30],
            ]],

            // Mathématiques Appliquées
            ['filiere' => 'MA', 'code' => 'MA-M1', 'nom' => 'Analyse', 'semestre' => 1, 'elements' => [
                ['code' => 'MA-M1-E1', 'nom' => 'Analyse réelle', 'volume_horaire' => 30],
                ['code' => 'MA-M1-E2', 'nom' => 'Suites et séries', 'volume_horaire' => 24],
            ]],
        ];

        $nbModules = 0;
        $nbElements = 0;

        foreach ($modules as $data) {
            $filiere = Filiere::where('code', $data['filiere'])->first();

            if (! $filiere) {
                continue;
            }

            $module = Module::firstOrCreate(
                ['code' => $data['code']],
                [
                    'nom' => $data['nom'],
                    'semestre' => $data['semestre'],
                    'filiere_id' => $filiere->id,
                ]
            );
            $nbModules++;

            foreach ($data['elements'] as $element) {
                ElementModule::firstOrCreate(
                    ['code' => $element['code']],
                    [
                        'nom' => $element['nom'],
                        'volume_horaire' => $element['volume_horaire'],
                        'module_id' => $module->id,
                    ]
                );
                $nbElements++;
            }
        }

        $this->command->info("{$nbModules} module(s) et {$nbElements} élément(s) de module de démonstration insérés.");
    }
}
