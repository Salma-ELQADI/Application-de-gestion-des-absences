<?php

namespace Tests\Feature;

use App\Models\Departement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DepartementTest extends TestCase
{
    use RefreshDatabase;

    public function test_acces_refuse_sans_connexion(): void
    {
        $this->getJson('/api/departements')->assertStatus(401);
    }

    public function test_liste_des_departements_pour_utilisateur_connecte(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/departements')->assertStatus(200);
    }

    public function test_liste_deroulante_des_departements(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/departements-list')
            ->assertStatus(200)
            ->assertJsonStructure(['data']);
    }
}
