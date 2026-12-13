<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\Departement;
use App\Models\ElementModule;
use App\Models\Enseignant;
use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AbsencesEtEtatsTest extends TestCase
{
    use RefreshDatabase;

    private Departement $dep;
    private Departement $autreDep;
    private Etudiant $etudiant;
    private Etudiant $etudiantAutreDep;
    private Enseignant $enseignant;
    private ElementModule $element;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dep = Departement::factory()->create();
        $this->autreDep = Departement::factory()->create();

        $filiere = Filiere::factory()->create(['departement_id' => $this->dep->id]);
        $autreFiliere = Filiere::factory()->create(['departement_id' => $this->autreDep->id]);

        $module = Module::create([
            'nom' => 'Module test', 'code' => 'MT1', 'semestre' => 'S1', 'filiere_id' => $filiere->id,
        ]);
        $this->element = ElementModule::create([
            'nom' => 'Element test', 'code' => 'ET1', 'volume_horaire' => 20, 'module_id' => $module->id,
        ]);

        $this->etudiant = Etudiant::factory()->create([
            'filiere_id' => $filiere->id, 'departement_id' => $this->dep->id,
        ]);
        $this->etudiantAutreDep = Etudiant::factory()->create([
            'filiere_id' => $autreFiliere->id, 'departement_id' => $this->autreDep->id,
        ]);

        $this->enseignant = Enseignant::factory()->create();
        DB::table('affectations')->insert([
            'enseignant_id' => $this->enseignant->id,
            'element_module_id' => $this->element->id,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'departement_id' => null]);
    }

    private function chef(): User
    {
        return User::factory()->create(['role' => 'chef_departement', 'departement_id' => $this->dep->id]);
    }

    private function payload(array $etudiantIds, array $extra = []): array
    {
        return array_merge([
            'element_module_id' => $this->element->id,
            'enseignant_id' => $this->enseignant->id,
            'date' => now()->toDateString(),
            'seance' => '08:30-10:30',
            'etudiant_ids' => $etudiantIds,
        ], $extra);
    }

    private function absence(string $date, bool $justifiee = false): Absence
    {
        return Absence::create([
            'etudiant_id' => $this->etudiant->id,
            'element_module_id' => $this->element->id,
            'enseignant_id' => $this->enseignant->id,
            'date' => $date,
            'seance' => '08:30-10:30',
            'justifiee' => $justifiee,
        ]);
    }

    public function test_admin_enregistre_une_absence(): void
    {
        Sanctum::actingAs($this->admin());

        $this->postJson('/api/absences', $this->payload([$this->etudiant->id]))->assertCreated();

        $this->assertDatabaseCount('absences', 1);
        $this->assertDatabaseHas('absences', ['etudiant_id' => $this->etudiant->id, 'justifiee' => false]);
    }

    public function test_pas_de_doublon_pour_meme_seance(): void
    {
        Sanctum::actingAs($this->admin());

        $this->postJson('/api/absences', $this->payload([$this->etudiant->id]))->assertCreated();
        $this->postJson('/api/absences', $this->payload([$this->etudiant->id]))->assertCreated();

        $this->assertDatabaseCount('absences', 1);
    }

    public function test_enseignant_non_affecte_refuse(): void
    {
        Sanctum::actingAs($this->admin());
        $autre = Enseignant::factory()->create();

        $this->postJson('/api/absences', $this->payload([$this->etudiant->id], ['enseignant_id' => $autre->id]))
            ->assertStatus(422);

        $this->assertDatabaseCount('absences', 0);
    }

    public function test_date_future_refusee(): void
    {
        Sanctum::actingAs($this->admin());

        $this->postJson('/api/absences', $this->payload([$this->etudiant->id], [
            'date' => now()->addDays(3)->toDateString(),
        ]))->assertStatus(422);
    }

    public function test_modification_du_type_justifiee(): void
    {
        Sanctum::actingAs($this->admin());
        $absence = $this->absence(now()->toDateString());

        $this->putJson("/api/absences/{$absence->id}", ['justifiee' => true])->assertOk();

        $this->assertTrue($absence->fresh()->justifiee);
    }

    public function test_suppression_d_une_absence(): void
    {
        Sanctum::actingAs($this->admin());
        $absence = $this->absence(now()->toDateString());

        $this->deleteJson("/api/absences/{$absence->id}")->assertOk();

        $this->assertDatabaseCount('absences', 0);
    }

    public function test_chef_ne_saisit_pas_un_etudiant_d_un_autre_departement(): void
    {
        Sanctum::actingAs($this->chef());

        $this->postJson('/api/absences', $this->payload([$this->etudiantAutreDep->id]))->assertStatus(403);

        $this->assertDatabaseCount('absences', 0);
    }

    public function test_chef_ne_supprime_pas_une_absence_d_un_autre_departement(): void
    {
        $absence = Absence::create([
            'etudiant_id' => $this->etudiantAutreDep->id,
            'element_module_id' => $this->element->id,
            'enseignant_id' => $this->enseignant->id,
            'date' => now()->toDateString(),
            'seance' => '08:30-10:30',
        ]);
        Sanctum::actingAs($this->chef());

        $this->deleteJson("/api/absences/{$absence->id}")->assertStatus(403);

        $this->assertDatabaseCount('absences', 1);
    }

    public function test_etat_compte_les_absences_et_depasse_le_seuil(): void
    {
        Sanctum::actingAs($this->admin());
        $this->absence('2026-10-01');
        $this->absence('2026-10-02');
        $this->absence('2026-10-03');
        $this->absence('2026-10-04', true);

        $reponse = $this->getJson('/api/etats?niveau=element&debut=2026-09-01&fin=2026-12-31&seuil=3');

        $reponse->assertOk()
            ->assertJsonPath('data.0.total', 4)
            ->assertJsonPath('data.0.justifiees', 1)
            ->assertJsonPath('data.0.non_justifiees', 3)
            ->assertJsonPath('data.0.depasse', true);
    }

    public function test_etat_sous_le_seuil_n_est_pas_mis_en_evidence(): void
    {
        Sanctum::actingAs($this->admin());
        $this->absence('2026-10-01');

        $this->getJson('/api/etats?niveau=filiere&debut=2026-09-01&fin=2026-12-31&seuil=3')
            ->assertOk()
            ->assertJsonPath('data.0.depasse', false);
    }

    public function test_chef_est_limite_a_un_etat_mensuel(): void
    {
        Sanctum::actingAs($this->chef());

        $this->getJson('/api/etats?niveau=filiere&debut=2026-09-01&fin=2026-12-31')->assertStatus(422);
        $this->getJson('/api/etats?niveau=filiere&debut=2026-12-01&fin=2026-12-31')->assertOk();
    }

    public function test_backup_reserve_a_l_administrateur(): void
    {
        Sanctum::actingAs($this->chef());
        $this->get('/api/backup/absences')->assertStatus(403);

        Sanctum::actingAs($this->admin());
        $this->get('/api/backup/absences')->assertOk();
    }
}