<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Heimische Anbauregion je Markt außerhalb Österreichs: {"DE": region_id, "CH": region_id} (Österreich: weiter region_at_id).
        Schema::table('fresh_products', function (Blueprint $t) {
            $t->json('domestic')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fresh_products', fn (Blueprint $t) => $t->dropColumn('domestic'));
    }
};
