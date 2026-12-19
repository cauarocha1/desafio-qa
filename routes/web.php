<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'sistema' => 'Pista',
        'descricao' => 'Controle de temperatura de massa asfáltica (sistema de exemplo)',
        'api' => url('/api'),
    ]);
});
