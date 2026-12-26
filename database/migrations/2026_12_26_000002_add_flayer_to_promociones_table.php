<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promociones', function (Blueprint $table) {
            $table->string('flayer_imagen')->nullable()->after('imagen');
            $table->string('flayer_link')->nullable()->after('flayer_imagen');
        });
    }

    public function down(): void
    {
        Schema::table('promociones', function (Blueprint $table) {
            $table->dropColumn(['flayer_imagen', 'flayer_link']);
        });
    }
};
