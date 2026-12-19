<?php

use App\Models\Medicao;
use App\Models\Obra;
use App\Models\User;

beforeEach(function () {
    $this->usuario = User::factory()->create();
    $this->obra = Obra::factory()->create(['empresa_id' => $this->usuario->empresa_id]);
});

function medicaoComTemperatura(float $temperatura, int $obraId): array
{
    return [
        'obra_id' => $obraId,
        'placa' => 'ABC1D23',
        'temperatura' => $temperatura,
        'medido_em' => '2026-12-01 08:00',
    ];
}

it('exige login para listar as medições', function () {
    $this->getJson('/api/medicoes')->assertUnauthorized();
});

it('registra como aprovada a medição dentro da faixa', function () {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', medicaoComTemperatura(160, $this->obra->id))
        ->assertCreated()
        ->assertJsonPath('data.status', 'aprovado');
});

it('registra como reprovada a medição abaixo da faixa', function () {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', medicaoComTemperatura(140, $this->obra->id))
        ->assertCreated()
        ->assertJsonPath('data.status', 'reprovado');
});

it('registra como reprovada a medição acima da faixa', function () {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', medicaoComTemperatura(185, $this->obra->id))
        ->assertCreated()
        ->assertJsonPath('data.status', 'reprovado');
});

it('lista só as medições da empresa de quem está logado', function () {
    Medicao::factory()->count(2)->create(['obra_id' => $this->obra->id, 'user_id' => $this->usuario->id]);
    Medicao::factory()->create();

    $this->actingAs($this->usuario)
        ->getJson('/api/medicoes')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});
