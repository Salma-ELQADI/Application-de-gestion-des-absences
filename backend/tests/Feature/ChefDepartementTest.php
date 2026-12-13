<?php

namespace Tests\Feature;

use App\Models\Departement;
use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\Groupe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChefDepartementTest extends TestCase
{
    use RefreshDatabase;

    private function chef(Departement $dep): User
    {
        return User::factory()->create(['role' => 'chef_departement', 'departement_id' => $dep->id]);
    }

    public function test_chef_ne_voit_que_les_groupes_de_son_departement(): void
    {
        $dep = Departement::factory()->create();
        $filiere = Filiere::factory()->create(['departement_id' => $dep->id]);
        Groupe::factory()->create(['filiere_id' => $filiere->id]);
        Groupe::factory()->count(2)->create();   // autres départements

        Sanctum::actingAs($this->chef($dep));

        $this->getJson('/api/groupes')->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_admin_voit_tous_les_groupes(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Groupe::factory()->count(3)->create();

        $this->getJson('/api/groupes')->assertStatus(200)->assertJsonCount(3, 'data');
    }

    public function test_chef_cree_un_groupe_dans_son_departement(): void
    {
        $dep = Departement::factory()->create();
        $filiere = Filiere::factory()->create(['departement_id' => $dep->id]);
        Sanctum::actingAs($this->chef($dep));

        $this->postJson('/api/groupes', ['nom' => 'G1', 'type' => 'TD', 'filiere_id' => $filiere->id])
            ->assertStatus(201);
    }

    public function test_chef_ne_peut_pas_creer_un_groupe_dans_un_autre_departement(): void
    {
        $dep = Departement::factory()->create();
        $autre = Filiere::factory()->create();   // autre département
        Sanctum::actingAs($this->chef($dep));

        $this->postJson('/api/groupes', ['nom' => 'G1', 'type' => 'TD', 'filiere_id' => $autre->id])
            ->assertStatus(403);
    }

    public function test_chef_ne_peut_pas_affecter_dans_un_groupe_d_un_autre_departement(): void
    {
        $dep = Departement::factory()->create();
        $groupe = Groupe::factory()->create();   // autre département
        $etudiant = Etudiant::factory()->create(['filiere_id' => $groupe->filiere_id]);
        Sanctum::actingAs($this->chef($dep));

        $this->postJson("/api/groupes/{$groupe->id}/etudiants", ['etudiant_ids' => [$etudiant->id]])
            ->assertStatus(403);
    }

    public function test_chef_ne_peut_pas_repartir_une_autre_filiere(): void
    {
        $dep = Departement::factory()->create();
        $autre = Filiere::factory()->create();
        Sanctum::actingAs($this->chef($dep));

        $this->postJson('/api/groupes/repartir', ['filiere_id' => $autre->id, 'type' => 'TD'])
            ->assertStatus(403);
    }

    public function test_chef_ne_voit_que_les_etudiants_de_son_departement(): void
    {
        $dep = Departement::factory()->create();
        $filiere = Filiere::factory()->create(['departement_id' => $dep->id]);
        Etudiant::factory()->create(['filiere_id' => $filiere->id]);
        Etudiant::factory()->count(2)->create();   // autres départements
        Sanctum::actingAs($this->chef($dep));

        $this->getJson('/api/etudiants')->assertStatus(200)->assertJsonCount(1, 'data');
    }
}
