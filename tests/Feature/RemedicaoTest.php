<?php

use App\Models\Medicao;
use App\Models\Obra;
use App\Models\User;

// Pedido novo (docs/pedido-novo.md): lançar a nova medição da mesma carga ligada à primeira.

beforeEach(function () {
    $this->usuario = User::factory()->create();
    $this->obra = Obra::factory()->create(['empresa_id' => $this->usuario->empresa_id]);

    $this->original = Medicao::factory()->create([
        'obra_id' => $this->obra->id,
        'user_id' => $this->usuario->id,
        'placa' => 'ABC1D23',
        'temperatura' => 140.0,
        'status' => 'reprovado',
        'medido_em' => '2026-12-01 08:00',
    ]);
});

function remedicaoDe(Medicao $original, array $campos = []): array
{
    return array_merge([
        'obra_id' => $original->obra_id,
        'placa' => $original->placa,
        'temperatura' => 158,
        'medido_em' => '2026-12-01 08:10',
        'medicao_original_id' => $original->id,
    ], $campos);
}

it('liga a nova medição à medição original', function () {
    $resposta = $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', remedicaoDe($this->original))
        ->assertCreated()
        ->assertJsonPath('data.medicao_original_id', $this->original->id);

    expect(Medicao::find($resposta->json('data.id'))->medicao_original_id)->toEqual($this->original->id);
});

// Controle: medição sem original continua funcionando como antes.
it('registra medição comum sem medição original', function () {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', remedicaoDe($this->original, ['medicao_original_id' => null]))
        ->assertCreated()
        ->assertJsonPath('data.medicao_original_id', null);
});

it('recusa medição original de outra empresa', function () {
    $outraPessoa = User::factory()->create();
    $obraAlheia = Obra::factory()->create(['empresa_id' => $outraPessoa->empresa_id]);
    $medicaoAlheia = Medicao::factory()->create(['obra_id' => $obraAlheia->id, 'user_id' => $outraPessoa->id]);

    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', remedicaoDe($this->original, ['medicao_original_id' => $medicaoAlheia->id]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('medicao_original_id');
});

it('recusa medição original que não existe', function () {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', remedicaoDe($this->original, ['medicao_original_id' => 999999]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('medicao_original_id');
});

it('recusa nova medição em obra diferente da original', function () {
    $outraObra = Obra::factory()->create(['empresa_id' => $this->usuario->empresa_id]);

    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', remedicaoDe($this->original, ['obra_id' => $outraObra->id]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('obra_id');
});

it('recusa nova medição com placa diferente da original', function () {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', remedicaoDe($this->original, ['placa' => 'XYZ9A87']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('placa');
});

it('recusa nova medição feita antes da original', function () {
    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', remedicaoDe($this->original, ['medido_em' => '2026-12-01 07:50']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('medido_em');
});

// Decisão: a ligação é sempre com a primeira medição da carga, nunca com outra remedição.
it('recusa ligar a uma medição que já é remedição', function () {
    $remedicao = Medicao::factory()->create([
        'obra_id' => $this->obra->id,
        'user_id' => $this->usuario->id,
        'placa' => 'ABC1D23',
        'medido_em' => '2026-12-01 08:05',
        'medicao_original_id' => $this->original->id,
    ]);

    $this->actingAs($this->usuario)
        ->postJson('/api/medicoes', remedicaoDe($remedicao))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('medicao_original_id');
});

it('não deixa trocar a medição original pela edição', function () {
    $outra = Medicao::factory()->create(['obra_id' => $this->obra->id, 'user_id' => $this->usuario->id]);

    $this->actingAs($this->usuario)
        ->putJson("/api/medicoes/{$outra->id}", ['medicao_original_id' => $this->original->id])
        ->assertOk();

    expect($outra->fresh()->medicao_original_id)->toBeNull();
});

// Decisão: apagar a primeira medição apaga as remedições da mesma carga.
it('apaga as remedições junto com a medição original', function () {
    $remedicao = Medicao::factory()->create([
        'obra_id' => $this->obra->id,
        'user_id' => $this->usuario->id,
        'placa' => 'ABC1D23',
        'medido_em' => '2026-12-01 08:10',
        'medicao_original_id' => $this->original->id,
    ]);

    $this->actingAs($this->usuario)
        ->deleteJson("/api/medicoes/{$this->original->id}")
        ->assertNoContent();

    $this->assertModelMissing($remedicao);
});
