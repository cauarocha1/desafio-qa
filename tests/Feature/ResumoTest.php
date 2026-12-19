<?php

use App\Models\Medicao;
use App\Models\Obra;
use App\Models\User;

it('mostra quantas medições a obra tem e quantas passaram', function () {
    $usuario = User::factory()->create();
    $obra = Obra::factory()->create(['empresa_id' => $usuario->empresa_id]);

    Medicao::factory()->count(3)->create(['obra_id' => $obra->id, 'user_id' => $usuario->id]);
    Medicao::factory()->create(['obra_id' => $obra->id, 'user_id' => $usuario->id, 'temperatura' => 140, 'status' => 'reprovado']);

    $this->actingAs($usuario)
        ->getJson("/api/obras/{$obra->id}/resumo")
        ->assertOk()
        ->assertJsonPath('total', 4)
        ->assertJsonPath('aprovadas', 3)
        ->assertJsonPath('reprovadas', 1);
});
