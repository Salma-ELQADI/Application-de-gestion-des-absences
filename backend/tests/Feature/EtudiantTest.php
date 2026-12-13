<?php

namespace Tests\Feature;

use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EtudiantTest extends TestCase
{
    use RefreshDatabase;

    public function test_acces_refuse_sans_connexion(): void
    {
        $this->getJson('/api/etudiants')->assertStatus(401);
    }

    public function test_liste_des_etudiants(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Etudiant::factory()->count(3)->create();

        $this->getJson('/api/etudiants')->assertStatus(200)->assertJsonCount(3, 'data');
    }

    public function test_creation_rattache_le_departement_de_la_filiere(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $filiere = Filiere::factory()->create();

        $this->postJson('/api/etudiants', [
            'cne' => 'R123456789', 'nom' => 'Alami', 'prenom' => 'Sara',
            'email' => 'sara@test.ma', 'filiere_id' => $filiere->id,
        ])->assertStatus(201);

        $this->assertDatabaseHas('etudiants', [
            'cne' => 'R123456789',
            'departement_id' => $filiere->departement_id,
        ]);
    }

    public function test_champs_obligatoires(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/etudiants', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cne', 'nom', 'prenom', 'filiere_id']);
    }

    public function test_cne_deja_utilise_refuse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $etudiant = Etudiant::factory()->create();

        $this->postJson('/api/etudiants', [
            'cne' => $etudiant->cne, 'nom' => 'X', 'prenom' => 'Y', 'filiere_id' => $etudiant->filiere_id,
        ])->assertStatus(422)->assertJsonValidationErrors(['cne']);
    }

    public function test_recherche_et_filtre_par_filiere(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $f1 = Filiere::factory()->create();
        Etudiant::factory()->create(['nom' => 'Zahraoui', 'filiere_id' => $f1->id, 'departement_id' => $f1->departement_id]);
        Etudiant::factory()->count(2)->create();

        $this->getJson('/api/etudiants?search=Zahraoui')->assertJsonCount(1, 'data');
        $this->getJson("/api/etudiants?filiere_id={$f1->id}")->assertJsonCount(1, 'data');
    }

    public function test_modification_d_un_etudiant(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $etudiant = Etudiant::factory()->create();

        $this->putJson("/api/etudiants/{$etudiant->id}", [
            'cne' => $etudiant->cne, 'nom' => 'Nouveau', 'prenom' => $etudiant->prenom,
            'email' => $etudiant->email, 'filiere_id' => $etudiant->filiere_id,
        ])->assertStatus(200);

        $this->assertDatabaseHas('etudiants', ['id' => $etudiant->id, 'nom' => 'Nouveau']);
    }

    public function test_suppression_d_un_etudiant(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $etudiant = Etudiant::factory()->create();

        $this->deleteJson("/api/etudiants/{$etudiant->id}")->assertStatus(200);
        $this->assertDatabaseMissing('etudiants', ['id' => $etudiant->id]);
    }

    public function test_filiere_avec_etudiants_non_supprimable(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $etudiant = Etudiant::factory()->create();

        $this->deleteJson("/api/filieres/{$etudiant->filiere_id}")->assertStatus(422);
    }
}
