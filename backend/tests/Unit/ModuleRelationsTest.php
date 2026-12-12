<?php

namespace Tests\Unit;

use App\Models\Departement;
use App\Models\ElementModule;
use App\Models\Filiere;
use App\Models\Module;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_relations_filiere_module_element(): void
    {
        $departement = Departement::create(['nom' => 'Informatique']);
        $filiere = Filiere::create(['nom' => 'Génie Logiciel', 'code' => 'GL', 'departement_id' => $departement->id]);
        $module = Module::create(['nom' => 'POO', 'code' => 'POO', 'semestre' => 1, 'filiere_id' => $filiere->id]);
        $element = ElementModule::create(['nom' => 'Java', 'code' => 'JAVA', 'module_id' => $module->id]);

        $this->assertTrue($filiere->modules->contains($module));
        $this->assertTrue($module->filiere->is($filiere));
        $this->assertTrue($module->elements->contains($element));
        $this->assertTrue($element->module->is($module));
    }

    public function test_la_base_refuse_de_supprimer_un_module_qui_a_des_elements(): void
    {
        $departement = Departement::create(['nom' => 'Informatique']);
        $filiere = Filiere::create(['nom' => 'GL', 'code' => 'GL', 'departement_id' => $departement->id]);
        $module = Module::create(['nom' => 'POO', 'code' => 'POO', 'semestre' => 1, 'filiere_id' => $filiere->id]);
        ElementModule::create(['nom' => 'Java', 'code' => 'JAVA', 'module_id' => $module->id]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        // Garde-fou au niveau base de données (restrictOnDelete), en plus du contrôle de l'API
        $module->delete();
    }
}
