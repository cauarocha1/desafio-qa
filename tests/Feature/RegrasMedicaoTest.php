<?php

use App\Models\Medicao;
use App\Models\Obra;
use App\Models\User;

// Regras 1, 3, 4 e 5 de docs/regras.md, no registro da medição (POST).

beforeEach(function () {
    $this->usuario = User::factory()->create();
    $this->obra = Obra::factory()->create(['empresa_id' => $this->usuario->empresa_id]);
});

function medicaoValida(int $obraId, array $campos = []): array
{
    return array_merge([
        'obra_id' => $obraId,
        'placa' => 'ABC1D23',
        'temperatura' => 160,
        'medido_em' => '2026-12-01 08:00',
    ], $campos);
}

// Regra 1: aprovada entre 150 e 170 °C, incluindo 150 e 170.

it('calcula o status pela faixa de 150 a 170 °C, com os limites incluídos', function (float $temperatura, string $status) {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', medicaoValida($this->obra->id, ['temperatura' => $temperatura]))
        ->assertCreated()
        ->assertJsonPath('data.status', $status);
})->with([
    'logo abaixo do mínimo (149,9)' => [149.9, 'reprovado'],
    'no mínimo (150)' => [150.0, 'aprovado'],
    'no máximo (170)' => [170.0, 'aprovado'],
    'logo acima do máximo (170,1)' => [170.1, 'reprovado'],
]);

// Regra 3: número entre 0 e 300 °C, com no máximo uma casa decimal.

it('recusa temperatura inválida e não grava nada', function (mixed $temperatura) {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', medicaoValida($this->obra->id, ['temperatura' => $temperatura]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('temperatura');

    expect(Medicao::count())->toBe(0);
})->with([
    'texto' => ['abc'],
    'negativa' => [-5],
    'acima de 300' => [300.1],
    'duas casas decimais' => [160.55],
]);

it('aceita os limites de temperatura 0 e 300 °C', function (float $temperatura) {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', medicaoValida($this->obra->id, ['temperatura' => $temperatura]))
        ->assertCreated();
})->with([
    'zero' => [0.0],
    'trezentos' => [300.0],
]);

// Regra 4: medido_em não pode estar no futuro.

it('recusa medido_em no futuro e não grava nada', function () {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', medicaoValida($this->obra->id, [
            'medido_em' => now()->addDay()->format('Y-m-d H:i'),
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('medido_em');

    expect(Medicao::count())->toBe(0);
});

it('aceita medido_em de poucos minutos atrás', function () {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', medicaoValida($this->obra->id, [
            'medido_em' => now()->subMinutes(5)->format('Y-m-d H:i'),
        ]))
        ->assertCreated();
});

// Regra 5: 7 caracteres, sem hífen, no formato ABC1D23 ou ABC1234.

it('recusa placa fora do formato e não grava nada', function (string $placa) {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', medicaoValida($this->obra->id, ['placa' => $placa]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('placa');

    expect(Medicao::count())->toBe(0);
})->with([
    'com hífen' => ['ABC-1234'],
    'curta demais' => ['X'],
    'longa demais' => ['ABC1D234'],
    'só números' => ['1234567'],
]);

it('aceita placa nos formatos ABC1D23 e ABC1234', function (string $placa) {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', medicaoValida($this->obra->id, ['placa' => $placa]))
        ->assertCreated()
        ->assertJsonPath('data.placa', $placa);
})->with([
    'Mercosul' => ['ABC1D23'],
    'antigo' => ['ABC1234'],
]);

// Decisão: placa em minúsculas é o mesmo dado; é gravada em maiúsculas.
it('grava em maiúsculas a placa enviada em minúsculas', function () {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', medicaoValida($this->obra->id, ['placa' => 'abc1d23']))
        ->assertCreated()
        ->assertJsonPath('data.placa', 'ABC1D23');
});

// Regra 8: obra_id em lista passava pela regra de existência e quebrava na gravação (500).
it('recusa obra_id enviado como lista sem responder 500', function () {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', medicaoValida($this->obra->id, ['obra_id' => [$this->obra->id]]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('obra_id');
});
