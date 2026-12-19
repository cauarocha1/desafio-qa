<?php

namespace Database\Factories;

use App\Models\Medicao;
use App\Models\Obra;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Medicao>
 */
class MedicaoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'obra_id' => Obra::factory(),
            'user_id' => User::factory(),
            'placa' => 'ABC1D23',
            'temperatura' => 160.0,
            'medido_em' => now()->subHour(),
            'status' => 'aprovado',
            'observacao' => null,
        ];
    }
}
