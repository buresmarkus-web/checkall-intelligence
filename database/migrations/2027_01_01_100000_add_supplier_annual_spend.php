<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Jahreseinkauf je Lieferant in Euro (freiwillige Eingabe des Kunden) – Grundlage der Euro-Wirkung („Einkaufsvolumen bei Risiko“). */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('suppliers', fn (Blueprint $t) => $t->unsignedBigInteger('annual_spend')->nullable());
    }

    public function down(): void
    {
        Schema::table('suppliers', fn (Blueprint $t) => $t->dropColumn('annual_spend'));
    }
};
