<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FiliereTest extends TestCase
{
    use RefreshDatabase;

    public function test_acces_refuse_sans_connexion(): void
    {
        $this->getJson('/api/filieres')->assertStatus(401);
    }

    public function test_liste_des_filieres_pour_utilisateur_connecte(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/filieres')->assertStatus(200);
    }
}
