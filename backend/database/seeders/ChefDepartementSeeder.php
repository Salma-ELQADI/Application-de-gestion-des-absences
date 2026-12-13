<?php

namespace Database\Seeders;

use App\Models\Departement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ChefDepartementSeeder extends Seeder
{
    /**
     * Chef de démonstration, rattaché au premier département.
     */
    public function run(): void
    {
        $departement = Departement::orderBy('id')->first();
        if (! $departement) {
            return;
        }

        User::firstOrNew(['email' => 'chef@gestion-absences.ma'])->forceFill(
            [
                'name' => 'Chef de département',
                'password' => Hash::make('Chef@1234'),
                'role' => 'chef_departement',
                'departement_id' => $departement->id,
            ]
        )->save();
    }
}
