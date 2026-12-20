<?php

use App\Models\Medicao;
use App\Models\Obra;
use App\Models\User;

// Edição da medição (PUT): regras 2, 3, 4, 5 e 8 de docs/regras.md.

beforeEach(function () {
    $this->usuario = User::factory()->create();
    $this->obra = Obra::factory()->create(['empresa_id' => $this->usuario->empresa_id]);

    $this->aprovada = Medicao::factory()->create([
        'obra_id' => $this->obra->id,
        'user_id' => $this->usuario->id,
        'temperatura' => 160.0,
        'status' => 'aprovado',
    ]);

    $this->reprovada = Medicao::factory()->create([
        'obra_id' => $this->obra->id,
        'user_id' => $this->usuario->id,
        'temperatura' => 140.0,
        'status' => 'reprovado',
    ]);
});

// Regra 2: o status é sempre calculado pelo sistema. Ninguém informa o status.

it('ignora o status enviado e mantém o calculado', function () {
    $this->actingAs($this->usuario)
        ->putJson("/api/medicoes/{$this->reprovada->id}", ['status' => 'aprovado'])
        ->assertOk()
        ->assertJsonPath('data.status', 'reprovado');

    expect($this->reprovada->fresh()->status)->toBe('reprovado');
});

it('recalcula o status quando a temperatura muda', function (string $medicao, float $temperatura, string $status) {
    $this->actingAs($this->usuario)
        ->putJson("/api/medicoes/{$this->{$medicao}->id}", ['temperatura' => $temperatura])
        ->assertOk()
        ->assertJsonPath('data.status', $status);

    expect($this->{$medicao}->fresh()->status)->toBe($status);
})->with([
    'aprovada passa para 185' => ['aprovada', 185.0, 'reprovado'],
    'reprovada passa para 155' => ['reprovada', 155.0, 'aprovado'],
    'reprovada passa para o limite de 150' => ['reprovada', 150.0, 'aprovado'],
]);

it('recalcula o status mesmo quando o status também é enviado', function () {
    $this->actingAs($this->usuario)
        ->putJson("/api/medicoes/{$this->aprovada->id}", ['temperatura' => 185, 'status' => 'aprovado'])
        ->assertOk()
        ->assertJsonPath('data.status', 'reprovado');
});

// Regras 3, 4, 5 e 8: dado inválido recebe 422 e nada é gravado (nunca 500).

it('recusa dado inválido na edição e não altera nada', function (string $campo, mixed $valor) {
    $this->actingAs($this->usuario)
        ->putJson("/api/medicoes/{$this->aprovada->id}", [$campo => $valor])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($campo);

    $depois = $this->aprovada->fresh();

    expect($depois->only(['placa', 'temperatura', 'status']))
        ->toEqual(['placa' => 'ABC1D23', 'temperatura' => 160.0, 'status' => 'aprovado'])
        ->and($depois->medido_em->isPast())->toBeTrue();
})->with([
    'temperatura em texto' => ['temperatura', 'abc'],
    'temperatura acima de 300' => ['temperatura', 300.1],
    'temperatura com duas casas decimais' => ['temperatura', 160.55],
    'data no futuro' => ['medido_em', '2030-01-01 08:00'],
    'data que não é data (antes dava 500)' => ['medido_em', 'xyz'],
    'placa fora do formato' => ['placa', 'X'],
]);

it('grava em maiúsculas a placa editada em minúsculas', function () {
    $this->actingAs($this->usuario)
        ->putJson("/api/medicoes/{$this->aprovada->id}", ['placa' => 'xyz9a87'])
        ->assertOk()
        ->assertJsonPath('data.placa', 'XYZ9A87');
});

// Controle: a edição continua parcial; só o que foi enviado muda.
it('edita só a observação sem exigir os outros campos', function () {
    $this->actingAs($this->usuario)
        ->putJson("/api/medicoes/{$this->aprovada->id}", ['observacao' => 'Caminhão chegou com lona rasgada'])
        ->assertOk()
        ->assertJsonPath('data.observacao', 'Caminhão chegou com lona rasgada')
        ->assertJsonPath('data.status', 'aprovado');
});
