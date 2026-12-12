<?php

namespace Tests\Feature;

use App\Models\Affectation;
use App\Models\ElementModule;
use App\Models\Enseignant;
use App\Models\Filiere;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AffectationTest extends TestCase
{
    use RefreshDatabase;

    private Enseignant $enseignant;

    private function preparer(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->enseignant = Enseignant::factory()->create();
    }

    private function element(string $code): ElementModule
    {
        $filiere = Filiere::firstOrCreate(
            ['code' => 'GL'],
            ['nom' => 'Génie logiciel', 'departement_id' => $this->enseignant->departement_id]
        );
        $module = Module::firstOrCreate(
            ['code' => 'M1'],
            ['nom' => 'Module 1', 'semestre' => 1, 'filiere_id' => $filiere->id]
        );

        return ElementModule::create(['nom' => "Élément {$code}", 'code' => $code, 'module_id' => $module->id]);
    }

    private function donnees(ElementModule $element): array
    {
        return ['enseignant_id' => $this->enseignant->id, 'element_module_id' => $element->id];
    }

    public function test_acces_refuse_sans_connexion(): void
    {
        $this->getJson('/api/affectations')->assertStatus(401);
    }

    public function test_creation_et_liste_d_une_affectation(): void
    {
        $this->preparer();

        $this->postJson('/api/affectations', $this->donnees($this->element('E1')))->assertStatus(201);

        $this->getJson("/api/affectations?enseignant_id={$this->enseignant->id}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_affectation_en_double_refusee(): void
    {
        $this->preparer();
        $donnees = $this->donnees($this->element('E1'));
        Affectation::create($donnees);

        $this->postJson('/api/affectations', $donnees)->assertStatus(422);
    }

    public function test_modification_d_une_affectation(): void
    {
        $this->preparer();
        $affectation = Affectation::create($this->donnees($this->element('E1')));
        $nouveau = $this->element('E2');

        $this->putJson("/api/affectations/{$affectation->id}", $this->donnees($nouveau))->assertStatus(200);

        $this->assertDatabaseHas('affectations', ['id' => $affectation->id, 'element_module_id' => $nouveau->id]);
    }

    public function test_suppression_d_une_affectation(): void
    {
        $this->preparer();
        $affectation = Affectation::create($this->donnees($this->element('E1')));

        $this->deleteJson("/api/affectations/{$affectation->id}")->assertStatus(200);

        $this->assertDatabaseMissing('affectations', ['id' => $affectation->id]);
    }
}
