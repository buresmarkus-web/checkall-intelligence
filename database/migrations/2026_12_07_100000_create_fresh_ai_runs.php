<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ein KI-Lauf je Warengruppe und Funktion, mit gemessenem Verbrauch und nur den im Code belegten Aussagen.
        Schema::create('fresh_ai_runs', function (Blueprint $t) {
            $t->id();
            $t->string('group');
            $t->string('function', 16);          // achtung | ausblick | nachrichten
            $t->string('model');
            $t->string('status', 12);            // ok | error | budget
            $t->timestamp('started_at');
            $t->unsignedInteger('input_tokens')->default(0);
            $t->unsignedInteger('output_tokens')->default(0);
            $t->unsignedInteger('web_searches')->default(0);
            $t->decimal('cost_eur', 8, 4)->default(0);
            $t->json('items')->nullable();       // belegte Aussagen
            $t->json('dropped')->nullable();     // verworfene Aussagen mit Grund
            $t->json('meta')->nullable();        // Zusammenfassung/Unsicherheit, Zahl der Fakten, Stand der Berechnung
            $t->text('message')->nullable();
            $t->index(['group', 'function', 'started_at']);
            $t->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fresh_ai_runs');
    }
};
