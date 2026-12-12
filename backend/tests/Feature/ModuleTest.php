<?php

namespace Tests\Feature;

use App\Models\Departement;
use App\Models\ElementModule;
use App\Models\Filiere;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ModuleTest extends TestCase
{
    use RefreshDatabase;

    private function creerFiliere(string $code = 'GL'): Filiere
    {
        $departement = Departement::firstOrCreate(['nom' => 'Informatique']);

        return Filiere::create([
            'nom' => "Filière {$code}",
            'code' => $code,
            'departement_id' => $departement->id,
        ]);
    }

    private function creerModule(Filiere $filiere, string $code = 'M1', int $semestre = 1): Module
    {
        return Module::create([
            'nom' => "Module {$code}",
            'code' => $code,
            'semestre' => $semestre,
            'filiere_id' => $filiere->id,
        ]);
    }

    private function connecter(): void
    {
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_acces_refuse_sans_connexion(): void
    {
        $this->getJson('/api/modules')->assertStatus(401);
        $this->postJson('/api/modules', [])->assertStatus(401);
    }

    public function test_liste_des_modules(): void
    {
        $this->connecter();
        $filiere = $this->creerFiliere();
        $this->creerModule($filiere, 'M1');
        $this->creerModule($filiere, 'M2');

        $this->getJson('/api/modules')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('total', 2);
    }

    public function test_creation_d_un_module_valide(): void
    {
        $this->connecter();
        $filiere = $this->creerFiliere();

        $this->postJson('/api/modules', [
            'nom' => 'Programmation Objet',
            'code' => 'POO',
            'semestre' => 2,
            'filiere_id' => $filiere->id,
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.code', 'POO')
            ->assertJsonPath('data.filiere.id', $filiere->id);

        $this->assertDatabaseHas('modules', ['code' => 'POO', 'filiere_id' => $filiere->id]);
    }

    public function test_creation_refusee_sans_filiere(): void
    {
        $this->connecter();

        $this->postJson('/api/modules', ['nom' => 'X', 'code' => 'X1', 'semestre' => 1])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['filiere_id']);
    }

    public function test_creation_refusee_avec_filiere_inexistante(): void
    {
        $this->connecter();

        $this->postJson('/api/modules', ['nom' => 'X', 'code' => 'X1', 'semestre' => 1, 'filiere_id' => 999])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['filiere_id']);
    }

    public function test_creation_refusee_avec_code_deja_utilise(): void
    {
        $this->connecter();
        $filiere = $this->creerFiliere();
        $this->creerModule($filiere, 'DUP');

        $this->postJson('/api/modules', [
            'nom' => 'Autre', 'code' => 'DUP', 'semestre' => 1, 'filiere_id' => $filiere->id,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);
    }

    public function test_creation_refusee_avec_semestre_invalide(): void
    {
        $this->connecter();
        $filiere = $this->creerFiliere();

        $this->postJson('/api/modules', [
            'nom' => 'X', 'code' => 'X1', 'semestre' => 11, 'filiere_id' => $filiere->id,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['semestre']);
    }

    public function test_filtrage_par_filiere(): void
    {
        $this->connecter();
        $gl = $this->creerFiliere('GL');
        $rt = $this->creerFiliere('RT');
        $this->creerModule($gl, 'GL1');
        $this->creerModule($gl, 'GL2');
        $this->creerModule($rt, 'RT1');

        $this->getJson('/api/modules?filiere_id=' . $gl->id)
            ->assertStatus(200)
            ->assertJsonPath('total', 2);
    }

    public function test_recherche_par_nom_ou_code(): void
    {
        $this->connecter();
        $filiere = $this->creerFiliere();
        Module::create(['nom' => 'Algorithmique', 'code' => 'ALGO', 'semestre' => 1, 'filiere_id' => $filiere->id]);
        Module::create(['nom' => 'Réseaux', 'code' => 'RES', 'semestre' => 1, 'filiere_id' => $filiere->id]);

        $this->getJson('/api/modules?search=algo')->assertJsonPath('total', 1);
        $this->getJson('/api/modules?search=RES')->assertJsonPath('total', 1);
    }

    public function test_modification_d_un_module(): void
    {
        $this->connecter();
        $filiere = $this->creerFiliere();
        $module = $this->creerModule($filiere, 'M1');

        // Le code ne change pas : ne doit pas déclencher l'erreur d'unicité
        $this->putJson("/api/modules/{$module->id}", [
            'nom' => 'Nouveau nom',
            'code' => 'M1',
            'semestre' => 3,
            'filiere_id' => $filiere->id,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.nom', 'Nouveau nom')
            ->assertJsonPath('data.semestre', 3);
    }

    public function test_modification_vers_un_code_deja_pris_est_refusee(): void
    {
        $this->connecter();
        $filiere = $this->creerFiliere();
        $this->creerModule($filiere, 'M1');
        $m2 = $this->creerModule($filiere, 'M2');

        $this->putJson("/api/modules/{$m2->id}", [
            'nom' => 'M2', 'code' => 'M1', 'semestre' => 1, 'filiere_id' => $filiere->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['code']);
    }

    public function test_consultation_d_un_module_avec_ses_elements(): void
    {
        $this->connecter();
        $module = $this->creerModule($this->creerFiliere(), 'M1');
        ElementModule::create(['nom' => 'E1', 'code' => 'E1', 'module_id' => $module->id]);

        $this->getJson("/api/modules/{$module->id}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.elements')
            ->assertJsonPath('data.elements_count', 1);
    }

    public function test_suppression_d_un_module_vide(): void
    {
        $this->connecter();
        $module = $this->creerModule($this->creerFiliere(), 'M1');

        $this->deleteJson("/api/modules/{$module->id}")->assertStatus(200);

        $this->assertDatabaseMissing('modules', ['id' => $module->id]);
    }

    public function test_suppression_bloquee_si_le_module_contient_des_elements(): void
    {
        $this->connecter();
        $module = $this->creerModule($this->creerFiliere(), 'M1');
        ElementModule::create(['nom' => 'E1', 'code' => 'E1', 'module_id' => $module->id]);

        $this->deleteJson("/api/modules/{$module->id}")
            ->assertStatus(422)
            ->assertJsonPath('elements_count', 1);

        $this->assertDatabaseHas('modules', ['id' => $module->id]);
    }

    public function test_suppression_d_une_filiere_bloquee_si_elle_a_des_modules(): void
    {
        $this->connecter();
        $filiere = $this->creerFiliere();
        $this->creerModule($filiere, 'M1');

        $this->deleteJson("/api/filieres/{$filiere->id}")
            ->assertStatus(422)
            ->assertJsonPath('modules_count', 1);

        $this->assertDatabaseHas('filieres', ['id' => $filiere->id]);
    }

    public function test_suppression_d_une_filiere_sans_module(): void
    {
        $this->connecter();
        $filiere = $this->creerFiliere();

        $this->deleteJson("/api/filieres/{$filiere->id}")->assertStatus(200);
    }

    public function test_liste_deroulante_des_modules_filtrable_par_filiere(): void
    {
        $this->connecter();
        $gl = $this->creerFiliere('GL');
        $rt = $this->creerFiliere('RT');
        $this->creerModule($gl, 'GL1');
        $this->creerModule($rt, 'RT1');

        $this->getJson('/api/modules-list')->assertJsonCount(2, 'data');
        $this->getJson('/api/modules-list?filiere_id=' . $gl->id)->assertJsonCount(1, 'data');
    }

    public function test_liste_deroulante_des_filieres(): void
    {
        $this->connecter();
        $this->creerFiliere('GL');

        $this->getJson('/api/filieres-list')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }
}
