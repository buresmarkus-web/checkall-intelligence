<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lieferanten: Warengruppe. Strecken: Von/Nach als Land + Ort (Name der Strecke bleibt, wird aber aus Von/Nach gebildet, wenn leer). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $t) {
            $t->string('category', 30)->nullable();
        });
        Schema::table('logistics_routes', function (Blueprint $t) {
            $t->string('from_country', 2)->nullable();
            $t->string('from_place', 80)->nullable();
            $t->string('to_country', 2)->nullable();
            $t->string('to_place', 80)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('logistics_routes', fn (Blueprint $t) => $t->dropColumn(['from_country', 'from_place', 'to_country', 'to_place']));
        Schema::table('suppliers', fn (Blueprint $t) => $t->dropColumn('category'));
    }
};
