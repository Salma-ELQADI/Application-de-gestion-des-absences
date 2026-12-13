<?php

namespace Tests\Feature;

use App\Models\{Departement, Etudiant, Filiere, Groupe, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PorteeChefTest extends TestCase
{
    use RefreshDatabase;

    private Filiere $mienne;
    private Filiere $autre;

    protected function setUp(): void
    {
        parent::setUp();
        $dep = Departement::factory()->create();
        $this->mienne = Filiere::factory()->create(['departement_id' => $dep->id]);
        $this->autre = Filiere::factory()->create();
        Sanctum::actingAs(User::factory()->create(['role' => 'chef_departement', 'departement_id' => $dep->id]));
    }

    public function test_chef_ne_voit_que_ses_filieres_et_son_departement(): void
    {
        $this->getJson('/api/filieres')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/departements-list')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_chef_ne_peut_pas_supprimer_une_autre_filiere(): void
    {
        $this->deleteJson("/api/filieres/{$this->autre->id}")->assertNotFound();
    }

    public function test_chef_ne_peut_pas_creer_dans_un_autre_departement(): void
    {
        $this->postJson('/api/filieres', [
            'nom' => 'X', 'code' => 'XX', 'departement_id' => $this->autre->departement_id,
        ])->assertForbidden();
    }

    public function test_chef_ne_peut_pas_creer_un_departement(): void
    {
        $this->postJson('/api/departements', ['nom' => 'X'])->assertForbidden();
    }

    public function test_chef_gere_les_etudiants_de_son_departement_seulement(): void
    {
        $base = ['nom' => 'A', 'prenom' => 'B'];

        $this->postJson('/api/etudiants', $base + ['cne' => 'R1', 'filiere_id' => $this->mienne->id])
            ->assertCreated();
        $this->postJson('/api/etudiants', $base + ['cne' => 'R2', 'filiere_id' => $this->autre->id])
            ->assertForbidden();
    }

    public function test_chef_ne_peut_pas_prendre_un_etudiant_d_un_autre_departement(): void
    {
        $groupe = Groupe::factory()->create(['filiere_id' => $this->mienne->id]);
        $etudiant = Etudiant::factory()->create(['filiere_id' => $this->autre->id]);

        $this->postJson("/api/groupes/{$groupe->id}/etudiants", ['etudiant_ids' => [$etudiant->id]])
            ->assertForbidden();
    }
}
