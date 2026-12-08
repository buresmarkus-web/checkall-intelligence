<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('level_alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('radar', 16);                         // fresh | energy | commodity
            $t->string('subject', 60);                       // Sorte, Energieträger oder Rohstoff
            $t->string('min_level', 10);                     // watch | elevated | critical
            $t->boolean('armed')->default(true);             // scharf: meldet beim nächsten Erreichen der Stufe; nach Meldung aus, bis die Lage wieder darunter liegt
            $t->timestamp('last_sent_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'radar', 'subject']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('level_alerts');
    }
};
