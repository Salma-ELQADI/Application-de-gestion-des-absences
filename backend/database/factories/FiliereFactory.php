<?php

namespace Database\Factories;

use App\Models\Departement;
use Illuminate\Database\Eloquent\Factories\Factory;

class FiliereFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('????')),   // code unique
            'nom' => fake()->unique()->words(2, true),
            'departement_id' => Departement::factory(),               // crée un département si besoin
        ];
    }
}
