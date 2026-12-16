<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gasto_pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gasto_id')->constrained('gastos')->cascadeOnDelete();
            $table->foreignId('metodo_pago_id')->constrained('metodos_pago');
            $table->decimal('monto', 10, 2);
            $table->string('referencia', 120)->nullable();
            $table->timestamps();
        });

        // Migrar gastos existentes a gasto_pagos (mantiene metodo_pago_id original)
        DB::statement("
            INSERT INTO gasto_pagos (gasto_id, metodo_pago_id, monto, created_at, updated_at)
            SELECT id, metodo_pago_id, monto, created_at, updated_at
            FROM gastos
            WHERE metodo_pago_id IS NOT NULL
        ");

        // Permitir null en metodo_pago_id para los nuevos gastos multi-método
        Schema::table('gastos', function (Blueprint $table) {
            $table->unsignedBigInteger('metodo_pago_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gasto_pagos');

        Schema::table('gastos', function (Blueprint $table) {
            $table->unsignedBigInteger('metodo_pago_id')->nullable(false)->change();
        });
    }
};
