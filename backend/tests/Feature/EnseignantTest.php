<?php

namespace Tests\Feature;

use App\Models\Departement;
use App\Models\Enseignant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EnseignantTest extends TestCase
{
    use RefreshDatabase;

    public function test_acces_refuse_sans_connexion(): void
    {
        $this->getJson('/api/enseignants')->assertStatus(401);
    }

    public function test_liste_des_enseignants(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Enseignant::factory()->count(3)->create();

        $this->getJson('/api/enseignants')
            ->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_creation_d_un_enseignant(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $departement = Departement::factory()->create();

        $this->postJson('/api/enseignants', [
            'nom' => 'Alami',
            'prenom' => 'Karim',
            'email' => 'karim@test.ma',
            'departement_id' => $departement->id,
        ])->assertStatus(201);

        $this->assertDatabaseHas('enseignants', ['email' => 'karim@test.ma']);
    }

    public function test_champs_obligatoires(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/enseignants', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nom', 'prenom', 'email', 'departement_id']);
    }

    public function test_email_deja_utilise_refuse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enseignant = Enseignant::factory()->create();

        $this->postJson('/api/enseignants', [
            'nom' => 'Test',
            'prenom' => 'Test',
            'email' => $enseignant->email,
            'departement_id' => $enseignant->departement_id,
        ])->assertStatus(422);
    }

    public function test_consultation_d_un_enseignant(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enseignant = Enseignant::factory()->create();

        $this->getJson("/api/enseignants/{$enseignant->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $enseignant->id);
    }

    public function test_modification_d_un_enseignant(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enseignant = Enseignant::factory()->create();

        $this->putJson("/api/enseignants/{$enseignant->id}", [
            'nom' => 'Nouveau',
            'prenom' => $enseignant->prenom,
            'email' => $enseignant->email,
            'departement_id' => $enseignant->departement_id,
        ])->assertStatus(200);

        $this->assertDatabaseHas('enseignants', ['id' => $enseignant->id, 'nom' => 'Nouveau']);
    }

    public function test_suppression_d_un_enseignant(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enseignant = Enseignant::factory()->create();

        $this->deleteJson("/api/enseignants/{$enseignant->id}")->assertStatus(200);

        $this->assertDatabaseMissing('enseignants', ['id' => $enseignant->id]);
    }

    public function test_departement_avec_enseignants_non_supprimable(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enseignant = Enseignant::factory()->create();

        $this->deleteJson("/api/departements/{$enseignant->departement_id}")
            ->assertStatus(422);

        $this->assertDatabaseHas('departements', ['id' => $enseignant->departement_id]);
    }

    public function test_liste_deroulante_des_enseignants(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Enseignant::factory()->count(2)->create();

        $this->getJson('/api/enseignants-list')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }
}
