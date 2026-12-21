<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Pedido novo: a nova medição da mesma carga aponta para a primeira medição.
// Apagar a primeira medição apaga as remedições, para a carga não virar duas.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicoes', function (Blueprint $table) {
            $table->foreignId('medicao_original_id')->nullable()->constrained('medicoes')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('medicoes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('medicao_original_id');
        });
    }
};
