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

class ElementModuleTest extends TestCase
{
    use RefreshDatabase;

    private function creerModule(string $codeFiliere = 'GL', string $codeModule = 'M1'): Module
    {
        $departement = Departement::firstOrCreate(['nom' => 'Informatique']);
        $filiere = Filiere::firstOrCreate(
            ['code' => $codeFiliere],
            ['nom' => "Filière {$codeFiliere}", 'departement_id' => $departement->id]
        );

        return Module::create([
            'nom' => "Module {$codeModule}",
            'code' => $codeModule,
            'semestre' => 1,
            'filiere_id' => $filiere->id,
        ]);
    }

    private function creerElement(Module $module, string $code = 'E1'): ElementModule
    {
        return ElementModule::create([
            'nom' => "Élément {$code}",
            'code' => $code,
            'volume_horaire' => 20,
            'module_id' => $module->id,
        ]);
    }

    private function connecter(): void
    {
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_acces_refuse_sans_connexion(): void
    {
        $this->getJson('/api/element-modules')->assertStatus(401);
        $this->postJson('/api/element-modules', [])->assertStatus(401);
    }

    public function test_liste_des_elements_de_module(): void
    {
        $this->connecter();
        $module = $this->creerModule();
        $this->creerElement($module, 'E1');
        $this->creerElement($module, 'E2');

        $this->getJson('/api/element-modules')
            ->assertStatus(200)
            ->assertJsonPath('total', 2);
    }

    public function test_creation_d_un_element_valide(): void
    {
        $this->connecter();
        $module = $this->creerModule();

        $this->postJson('/api/element-modules', [
            'nom' => 'Java',
            'code' => 'JAVA',
            'volume_horaire' => 30,
            'module_id' => $module->id,
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.code', 'JAVA')
            ->assertJsonPath('data.module.id', $module->id);

        $this->assertDatabaseHas('element_modules', ['code' => 'JAVA', 'module_id' => $module->id]);
    }

    public function test_le_volume_horaire_est_optionnel(): void
    {
        $this->connecter();
        $module = $this->creerModule();

        $this->postJson('/api/element-modules', [
            'nom' => 'Java', 'code' => 'JAVA', 'module_id' => $module->id,
        ])->assertStatus(201);
    }

    public function test_creation_refusee_sans_module(): void
    {
        $this->connecter();

        $this->postJson('/api/element-modules', ['nom' => 'X', 'code' => 'X1'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['module_id']);
    }

    public function test_creation_refusee_avec_module_inexistant(): void
    {
        $this->connecter();

        $this->postJson('/api/element-modules', ['nom' => 'X', 'code' => 'X1', 'module_id' => 999])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['module_id']);
    }

    public function test_creation_refusee_avec_code_deja_utilise(): void
    {
        $this->connecter();
        $module = $this->creerModule();
        $this->creerElement($module, 'DUP');

        $this->postJson('/api/element-modules', ['nom' => 'Autre', 'code' => 'DUP', 'module_id' => $module->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);
    }

    public function test_creation_refusee_avec_volume_horaire_invalide(): void
    {
        $this->connecter();
        $module = $this->creerModule();

        $this->postJson('/api/element-modules', [
            'nom' => 'X', 'code' => 'X1', 'volume_horaire' => -5, 'module_id' => $module->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['volume_horaire']);
    }

    public function test_filtrage_par_module(): void
    {
        $this->connecter();
        $m1 = $this->creerModule('GL', 'M1');
        $m2 = $this->creerModule('GL', 'M2');
        $this->creerElement($m1, 'E1');
        $this->creerElement($m1, 'E2');
        $this->creerElement($m2, 'E3');

        $this->getJson('/api/element-modules?module_id=' . $m1->id)->assertJsonPath('total', 2);
    }

    public function test_filtrage_par_filiere(): void
    {
        $this->connecter();
        $gl = $this->creerModule('GL', 'GL1');
        $rt = $this->creerModule('RT', 'RT1');
        $this->creerElement($gl, 'E1');
        $this->creerElement($rt, 'E2');
        $this->creerElement($rt, 'E3');

        $this->getJson('/api/element-modules?filiere_id=' . $rt->filiere_id)->assertJsonPath('total', 2);
    }

    public function test_modification_d_un_element(): void
    {
        $this->connecter();
        $module = $this->creerModule();
        $element = $this->creerElement($module, 'E1');
        $autre = $this->creerModule('GL', 'M2');

        // Le code est conservé, l'élément est déplacé vers un autre module
        $this->putJson("/api/element-modules/{$element->id}", [
            'nom' => 'Renommé',
            'code' => 'E1',
            'volume_horaire' => 40,
            'module_id' => $autre->id,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.nom', 'Renommé')
            ->assertJsonPath('data.module_id', $autre->id);
    }

    public function test_consultation_d_un_element(): void
    {
        $this->connecter();
        $element = $this->creerElement($this->creerModule(), 'E1');

        $this->getJson("/api/element-modules/{$element->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.code', 'E1')
            ->assertJsonPath('data.module.filiere.code', 'GL');
    }

    public function test_suppression_d_un_element(): void
    {
        $this->connecter();
        $module = $this->creerModule();
        $element = $this->creerElement($module, 'E1');

        $this->deleteJson("/api/element-modules/{$element->id}")->assertStatus(200);

        $this->assertDatabaseMissing('element_modules', ['id' => $element->id]);
        // Le module, lui, est conservé
        $this->assertDatabaseHas('modules', ['id' => $module->id]);
    }

    public function test_le_module_redevient_supprimable_apres_suppression_de_ses_elements(): void
    {
        $this->connecter();
        $module = $this->creerModule();
        $element = $this->creerElement($module, 'E1');

        $this->deleteJson("/api/modules/{$module->id}")->assertStatus(422);
        $this->deleteJson("/api/element-modules/{$element->id}")->assertStatus(200);
        $this->deleteJson("/api/modules/{$module->id}")->assertStatus(200);
    }
}
