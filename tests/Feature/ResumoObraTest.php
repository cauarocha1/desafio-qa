<?php

use App\Models\Medicao;
use App\Models\Obra;
use App\Models\User;

// Regra 7 de docs/regras.md: o resumo mostra total, aprovadas, reprovadas, percentual
// e a temperatura média das cargas, aprovadas e reprovadas. Obra sem medição mostra tudo zerado.
// Aqui nenhuma carga foi medida de novo; o caso com remedição está em RemedicaoTest.

beforeEach(function () {
    $this->usuario = User::factory()->create();
    $this->obra = Obra::factory()->create(['empresa_id' => $this->usuario->empresa_id]);
});

it('calcula a temperatura média com todas as medições, não só as aprovadas', function () {
    foreach ([[160.0, 'aprovado'], [150.0, 'aprovado'], [140.0, 'reprovado'], [180.0, 'reprovado']] as [$temperatura, $status]) {
        Medicao::factory()->create([
            'obra_id' => $this->obra->id,
            'user_id' => $this->usuario->id,
            'temperatura' => $temperatura,
            'status' => $status,
        ]);
    }

    // Medição de outra obra da mesma empresa não entra no resumo desta obra.
    $outraObra = Obra::factory()->create(['empresa_id' => $this->usuario->empresa_id]);
    Medicao::factory()->create(['obra_id' => $outraObra->id, 'user_id' => $this->usuario->id, 'temperatura' => 300.0]);

    // Média de todas: (160 + 150 + 140 + 180) / 4 = 157,5. Só das aprovadas daria 155.
    $this->actingAs($this->usuario)
        ->getJson("/api/obras/{$this->obra->id}/resumo")
        ->assertOk()
        ->assertJsonPath('total', 4)
        ->assertJsonPath('aprovadas', 2)
        ->assertJsonPath('reprovadas', 2)
        ->assertJsonPath('percentual_aprovado', 50)
        ->assertJsonPath('temperatura_media', 157.5);
});

it('mostra tudo zerado para obra sem medição, sem responder 500', function () {
    $this->actingAs($this->usuario)
        ->getJson("/api/obras/{$this->obra->id}/resumo")
        ->assertOk()
        ->assertJson([
            'total' => 0,
            'aprovadas' => 0,
            'reprovadas' => 0,
            'percentual_aprovado' => 0,
            'temperatura_media' => 0,
        ]);
});
