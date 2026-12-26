<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('empresa_id')
                ->constrained('categorias')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            $table->dropForeignIdFor(\App\Models\Categoria::class, 'parent_id');
            $table->dropColumn('parent_id');
        });
    }
};
