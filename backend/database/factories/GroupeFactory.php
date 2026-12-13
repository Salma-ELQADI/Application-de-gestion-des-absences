<?php

namespace Database\Factories;

use App\Models\Filiere;
use Illuminate\Database\Eloquent\Factories\Factory;

class GroupeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nom' => 'G' . fake()->unique()->numberBetween(1, 99999),
            'type' => fake()->randomElement(['TD', 'TP']),
            'filiere_id' => Filiere::factory(),
        ];
    }
}
