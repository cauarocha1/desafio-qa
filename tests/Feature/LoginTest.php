<?php

use App\Models\User;

it('entra com e-mail e senha corretos e recebe um token', function () {
    $usuario = User::factory()->create(['email' => 'ana@alfa.test']);

    $resposta = $this->postJson('/api/login', ['email' => 'ana@alfa.test', 'senha' => 'senha123']);

    $resposta->assertOk()->assertJsonStructure(['token', 'usuario' => ['id', 'nome', 'empresa']]);
    expect($resposta->json('usuario.id'))->toBe($usuario->id);
});

it('recusa senha errada', function () {
    User::factory()->create(['email' => 'ana@alfa.test']);

    $this->postJson('/api/login', ['email' => 'ana@alfa.test', 'senha' => 'outra'])->assertUnauthorized();
});
