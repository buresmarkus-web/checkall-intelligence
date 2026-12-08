<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_scores', function (Blueprint $t) {
            $t->id();
            $t->string('market', 2);
            $t->string('mode', 12);
            $t->timestamp('calculated_at');
            $t->string('methodology', 20);
            $t->string('level', 12);
            $t->string('urgency', 12);
            $t->unsignedSmallInteger('score')->nullable();
            $t->unsignedSmallInteger('max')->nullable();
            $t->longText('result');   // komprimiert (CompressedJson)
            $t->longText('input');    // Eingabewerte der Engine – damit jede Zahl nachvollziehbar bleibt
            $t->timestamps();
            $t->index(['market', 'mode', 'calculated_at']);
            $t->index('calculated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_scores');
    }
};
