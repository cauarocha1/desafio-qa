<?php

namespace Database\Factories;

use App\Models\Empresa;
use App\Models\Obra;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Obra>
 */
class ObraFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'empresa_id' => Empresa::factory(),
            'nome' => 'Recapeamento do km '.fake()->numberBetween(1, 200),
        ];
    }
}
