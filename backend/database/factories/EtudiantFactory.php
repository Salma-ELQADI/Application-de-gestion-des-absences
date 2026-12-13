<?php

namespace Database\Factories;

use App\Models\Filiere;
use Illuminate\Database\Eloquent\Factories\Factory;

class EtudiantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cne' => fake()->unique()->bothify('R#########'),
            'nom' => fake()->lastName(),
            'prenom' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'filiere_id' => Filiere::factory(),
            // même département que la filière
            'departement_id' => fn (array $attrs) => Filiere::withoutGlobalScopes()->find($attrs['filiere_id'])->departement_id,
        ];
    }
}
