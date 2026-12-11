<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Optionale Angaben je Lieferant: Einkaufsanteil (%) und Lagerreichweite (Tage). Leer = keine Angabe, keine Wirkung. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $t) {
            $t->unsignedTinyInteger('share_pct')->nullable();
            $t->unsignedSmallInteger('stock_days')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', fn (Blueprint $t) => $t->dropColumn(['share_pct', 'stock_days']));
    }
};
