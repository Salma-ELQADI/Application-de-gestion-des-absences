<?php

namespace Tests\Feature;

use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\Groupe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GroupeTest extends TestCase
{
    use RefreshDatabase;

    public function test_acces_refuse_sans_connexion(): void
    {
        $this->getJson('/api/groupes')->assertStatus(401);
    }

    public function test_creation_d_un_groupe(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $filiere = Filiere::factory()->create();

        $this->postJson('/api/groupes', ['nom' => 'G1', 'type' => 'TD', 'filiere_id' => $filiere->id])
            ->assertStatus(201);

        $this->assertDatabaseHas('groupes', ['nom' => 'G1', 'type' => 'TD']);
    }

    public function test_nom_en_double_refuse_pour_meme_filiere_et_type(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $groupe = Groupe::factory()->create(['nom' => 'G1', 'type' => 'TD']);

        $this->postJson('/api/groupes', ['nom' => 'G1', 'type' => 'TD', 'filiere_id' => $groupe->filiere_id])
            ->assertStatus(422)->assertJsonValidationErrors(['nom']);
    }

    public function test_type_invalide_refuse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $filiere = Filiere::factory()->create();

        $this->postJson('/api/groupes', ['nom' => 'G1', 'type' => 'COURS', 'filiere_id' => $filiere->id])
            ->assertStatus(422)->assertJsonValidationErrors(['type']);
    }

    public function test_affectation_manuelle(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $groupe = Groupe::factory()->create(['type' => 'TD']);
        $etudiants = Etudiant::factory()->count(2)->create(['filiere_id' => $groupe->filiere_id]);

        $this->postJson("/api/groupes/{$groupe->id}/etudiants", ['etudiant_ids' => $etudiants->pluck('id')->all()])
            ->assertStatus(200);

        $this->assertDatabaseHas('etudiant_groupe', ['groupe_id' => $groupe->id, 'etudiant_id' => $etudiants[0]->id]);
        $this->assertEquals(2, $groupe->etudiants()->count());
    }

    public function test_affectation_refusee_si_autre_filiere(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $groupe = Groupe::factory()->create();
        $etudiant = Etudiant::factory()->create();   // autre filière

        $this->postJson("/api/groupes/{$groupe->id}/etudiants", ['etudiant_ids' => [$etudiant->id]])
            ->assertStatus(422);
    }

    public function test_un_etudiant_est_deplace_entre_groupes_du_meme_type(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $g1 = Groupe::factory()->create(['type' => 'TD']);
        $g2 = Groupe::factory()->create(['type' => 'TD', 'filiere_id' => $g1->filiere_id]);
        $etudiant = Etudiant::factory()->create(['filiere_id' => $g1->filiere_id]);

        $this->postJson("/api/groupes/{$g1->id}/etudiants", ['etudiant_ids' => [$etudiant->id]])->assertStatus(200);
        $this->postJson("/api/groupes/{$g2->id}/etudiants", ['etudiant_ids' => [$etudiant->id]])->assertStatus(200);

        $this->assertDatabaseMissing('etudiant_groupe', ['groupe_id' => $g1->id, 'etudiant_id' => $etudiant->id]);
        $this->assertDatabaseHas('etudiant_groupe', ['groupe_id' => $g2->id, 'etudiant_id' => $etudiant->id]);
    }

    public function test_retrait_d_un_etudiant(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $groupe = Groupe::factory()->create();
        $etudiant = Etudiant::factory()->create(['filiere_id' => $groupe->filiere_id]);
        $groupe->etudiants()->attach($etudiant->id);

        $this->deleteJson("/api/groupes/{$groupe->id}/etudiants/{$etudiant->id}")->assertStatus(200);

        $this->assertDatabaseMissing('etudiant_groupe', ['groupe_id' => $groupe->id]);
    }

    public function test_repartition_automatique_equilibree(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $filiere = Filiere::factory()->create();
        $g1 = Groupe::factory()->create(['filiere_id' => $filiere->id, 'type' => 'TP', 'nom' => 'A']);
        $g2 = Groupe::factory()->create(['filiere_id' => $filiere->id, 'type' => 'TP', 'nom' => 'B']);
        Etudiant::factory()->count(5)->create(['filiere_id' => $filiere->id]);

        $this->postJson('/api/groupes/repartir', ['filiere_id' => $filiere->id, 'type' => 'TP'])
            ->assertStatus(200);

        $effectifs = collect([$g1->etudiants()->count(), $g2->etudiants()->count()])->sort()->values()->all();
        $this->assertEquals([2, 3], $effectifs);   // 5 étudiants -> 3 + 2
    }

    public function test_repartition_sans_groupes_refusee(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $filiere = Filiere::factory()->create();

        $this->postJson('/api/groupes/repartir', ['filiere_id' => $filiere->id, 'type' => 'TD'])
            ->assertStatus(422);
    }

    public function test_filiere_avec_groupes_non_supprimable(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $groupe = Groupe::factory()->create();

        $this->deleteJson("/api/filieres/{$groupe->filiere_id}")->assertStatus(422);
    }
}
