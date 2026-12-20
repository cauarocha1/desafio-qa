<?php

use App\Models\Medicao;
use App\Models\Obra;
use App\Models\User;

// Regra 6 de docs/regras.md: cada empresa vê, cria, altera e exclui só o que é dela.

beforeEach(function () {
    $this->dono = User::factory()->create();
    $this->obra = Obra::factory()->create(['empresa_id' => $this->dono->empresa_id]);
    $this->medicao = Medicao::factory()->create([
        'obra_id' => $this->obra->id,
        'user_id' => $this->dono->id,
        'observacao' => 'original',
    ]);

    $this->outraPessoa = User::factory()->create();
    $this->obraDeOutraEmpresa = Obra::factory()->create(['empresa_id' => $this->outraPessoa->empresa_id]);
});

it('responde 404 quando outra empresa consulta a medição pelo id', function () {
    $this->actingAs($this->outraPessoa)
        ->getJson("/api/medicoes/{$this->medicao->id}")
        ->assertNotFound();
});

it('responde 404 e não altera quando outra empresa edita a medição', function () {
    $this->actingAs($this->outraPessoa)
        ->putJson("/api/medicoes/{$this->medicao->id}", ['observacao' => 'alterada'])
        ->assertNotFound();

    expect($this->medicao->fresh()->observacao)->toBe('original');
});

it('responde 404 e não exclui quando outra empresa apaga a medição', function () {
    $this->actingAs($this->outraPessoa)
        ->deleteJson("/api/medicoes/{$this->medicao->id}")
        ->assertNotFound();

    $this->assertModelExists($this->medicao);
});

it('recusa criar medição em obra de outra empresa', function () {
    $this->actingAs($this->outraPessoa)
        ->postJson('/api/medicoes', [
            'obra_id' => $this->obra->id,
            'placa' => 'ABC1D23',
            'temperatura' => 160,
            'medido_em' => '2026-12-01 08:00',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('obra_id');

    expect(Medicao::count())->toBe(1);
});

it('recusa mover a medição para obra de outra empresa', function () {
    $this->actingAs($this->dono)
        ->putJson("/api/medicoes/{$this->medicao->id}", ['obra_id' => $this->obraDeOutraEmpresa->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('obra_id');

    expect($this->medicao->fresh()->obra_id)->toEqual($this->obra->id);
});

it('recusa obra inexistente na edição sem responder 500', function () {
    $this->actingAs($this->dono)
        ->putJson("/api/medicoes/{$this->medicao->id}", ['obra_id' => 999999])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('obra_id');
});

it('ignora o user_id enviado na edição', function () {
    $this->actingAs($this->dono)
        ->putJson("/api/medicoes/{$this->medicao->id}", [
            'user_id' => $this->outraPessoa->id,
            'observacao' => 'alterada',
        ])
        ->assertOk()
        ->assertJsonPath('data.registrado_por', $this->dono->name);

    expect($this->medicao->fresh()->user_id)->toEqual($this->dono->id);
});

it('ignora user_id inexistente na edição sem responder 500', function () {
    $this->actingAs($this->dono)
        ->putJson("/api/medicoes/{$this->medicao->id}", ['user_id' => 999999])
        ->assertOk();

    expect($this->medicao->fresh()->user_id)->toEqual($this->dono->id);
});

// Controle: a correção não pode bloquear a própria empresa.
it('deixa a própria empresa ver, editar e excluir a medição', function () {
    $outraObraDaEmpresa = Obra::factory()->create(['empresa_id' => $this->dono->empresa_id]);

    $this->actingAs($this->dono)
        ->getJson("/api/medicoes/{$this->medicao->id}")
        ->assertOk();

    $this->actingAs($this->dono)
        ->putJson("/api/medicoes/{$this->medicao->id}", ['obra_id' => $outraObraDaEmpresa->id])
        ->assertOk()
        ->assertJsonPath('data.obra_id', $outraObraDaEmpresa->id);

    $this->actingAs($this->dono)
        ->deleteJson("/api/medicoes/{$this->medicao->id}")
        ->assertNoContent();

    $this->assertModelMissing($this->medicao);
});
