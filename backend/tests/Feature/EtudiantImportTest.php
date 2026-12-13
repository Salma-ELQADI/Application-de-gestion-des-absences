<?php

namespace Tests\Feature;

use App\Models\Filiere;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EtudiantImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_acces_refuse_sans_connexion(): void
    {
        $this->postJson('/api/etudiants/import')->assertStatus(401);
    }

    public function test_import_avec_lignes_valides_et_en_erreur(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $filiere = Filiere::factory()->create(['code' => 'DAIA']);

        $csv = "cne,nom,prenom,email,filiere_code\n"
             . "R1,Alami,Sara,sara@x.ma,DAIA\n"      // ligne 2 : valide
             . "R2,Bennis,Ali,ali@x.ma,XXX\n"        // ligne 3 : filière inconnue
             . "R1,Doublon,Test,t@x.ma,DAIA\n";      // ligne 4 : CNE en double
        $file = UploadedFile::fake()->createWithContent('etudiants.csv', $csv);

        $this->postJson('/api/etudiants/import', ['file' => $file])
            ->assertStatus(200)
            ->assertJsonPath('imported', 1)
            ->assertJsonCount(2, 'errors')
            ->assertJsonPath('errors.0.ligne', 3)
            ->assertJsonPath('errors.1.ligne', 4);

        // le département est bien déduit de la filière
        $this->assertDatabaseHas('etudiants', [
            'cne' => 'R1',
            'filiere_id' => $filiere->id,
            'departement_id' => $filiere->departement_id,
        ]);
        $this->assertDatabaseMissing('etudiants', ['cne' => 'R2']);
    }

    public function test_colonnes_manquantes(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $file = UploadedFile::fake()->createWithContent('etudiants.csv', "cne,nom\nR1,Alami\n");

        $this->postJson('/api/etudiants/import', ['file' => $file])
            ->assertStatus(200)
            ->assertJsonPath('imported', 0)
            ->assertJsonCount(1, 'errors');
    }

    public function test_format_de_fichier_refuse(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/etudiants/import', ['file' => UploadedFile::fake()->create('doc.pdf', 10)])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file']);
    }

    public function test_fichier_obligatoire(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/etudiants/import', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file']);
    }
}
