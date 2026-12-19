<?php

namespace Database\Seeders;

use App\Models\Empresa;
use App\Models\Medicao;
use App\Models\Obra;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Dados de exemplo: duas construtoras, três pessoas, três obras e as medições já lançadas.
     */
    public function run(): void
    {
        $alfa = Empresa::create(['nome' => 'Construtora Alfa']);
        $beta = Empresa::create(['nome' => 'Construtora Beta']);

        $ana = User::create(['name' => 'Ana Lima', 'email' => 'ana@alfa.test', 'password' => 'senha123', 'empresa_id' => $alfa->id]);
        $bruno = User::create(['name' => 'Bruno Souza', 'email' => 'bruno@alfa.test', 'password' => 'senha123', 'empresa_id' => $alfa->id]);
        $carla = User::create(['name' => 'Carla Dias', 'email' => 'carla@beta.test', 'password' => 'senha123', 'empresa_id' => $beta->id]);

        $recapeamento = Obra::create(['empresa_id' => $alfa->id, 'nome' => 'Recapeamento da SP-000, km 10 ao km 25']);
        Obra::create(['empresa_id' => $alfa->id, 'nome' => 'Duplicação da SP-000, km 40 ao km 52']);
        $restauracao = Obra::create(['empresa_id' => $beta->id, 'nome' => 'Restauração da PR-000, km 5 ao km 18']);

        $daAlfa = [
            ['RTA1A10', 149.9, '2026-12-01 08:10', 'reprovado', $ana],
            ['RTA1A11', 150.0, '2026-12-01 08:35', 'reprovado', $ana],
            ['RTB2B20', 152.3, '2026-12-01 09:05', 'aprovado', $bruno],
            ['RTB2B21', 158.4, '2026-12-01 09:40', 'aprovado', $bruno],
            ['RTC3C30', 160.5, '2026-12-02 08:15', 'aprovado', $ana],
            ['RTC3C31', 163.0, '2026-12-02 08:50', 'aprovado', $ana],
            ['RTD4D40', 167.8, '2026-12-02 09:30', 'aprovado', $bruno],
            ['RTD4D41', 170.0, '2026-12-02 10:05', 'reprovado', $bruno],
            ['RTE5E50', 170.1, '2026-12-03 08:20', 'reprovado', $ana],
            ['RTE5E51', 174.6, '2026-12-03 08:55', 'reprovado', $ana],
        ];

        foreach ($daAlfa as [$placa, $temperatura, $medidoEm, $status, $pessoa]) {
            Medicao::create([
                'obra_id' => $recapeamento->id,
                'user_id' => $pessoa->id,
                'placa' => $placa,
                'temperatura' => $temperatura,
                'medido_em' => $medidoEm,
                'status' => $status,
            ]);
        }

        $daBeta = [
            ['PRF6F60', 155.0, '2026-12-01 07:50', 'aprovado'],
            ['PRF6F61', 162.2, '2026-12-01 08:25', 'aprovado'],
            ['PRG7G70', 148.0, '2026-12-02 07:55', 'reprovado'],
            ['PRG7G71', 168.9, '2026-12-02 08:30', 'aprovado'],
        ];

        foreach ($daBeta as [$placa, $temperatura, $medidoEm, $status]) {
            Medicao::create([
                'obra_id' => $restauracao->id,
                'user_id' => $carla->id,
                'placa' => $placa,
                'temperatura' => $temperatura,
                'medido_em' => $medidoEm,
                'status' => $status,
            ]);
        }
    }
}
