<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_me_refuse_sans_connexion(): void
    {
        $this->getJson('/api/me')->assertStatus(401);
    }

    public function test_me_renvoie_l_utilisateur_connecte(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/me')->assertStatus(200);
    }
}
