<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // KI je Bereich (Radar) ein-/ausschalten. Ohne Zeile ist die KI eingeschaltet.
        Schema::create('ai_switches', function (Blueprint $t) {
            $t->string('radar', 20)->primary();
            $t->boolean('enabled')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_switches');
    }
};
