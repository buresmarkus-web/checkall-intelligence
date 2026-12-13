<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Märkte, für die ein Kunde das Wochenbriefing bekommt (je Markt eine eigene Mail). Leer = nur der erste Markt wie bisher. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->json('briefing_markets')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('briefing_markets'));
    }
};
