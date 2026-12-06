<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fresh_products', function (Blueprint $t) {
            $t->unsignedTinyInteger('weight_override')->nullable();   // 1–5, vom Administrator; null = automatisch aus Importwert/Ernte
        });
    }

    public function down(): void
    {
        Schema::table('fresh_products', fn (Blueprint $t) => $t->dropColumn('weight_override'));
    }
};
