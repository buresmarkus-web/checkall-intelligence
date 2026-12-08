<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commodity_scores', function (Blueprint $t) {
            $t->id();
            $t->string('market', 2);
            $t->string('commodity', 30);
            $t->timestamp('calculated_at');
            $t->string('methodology', 20);
            $t->string('level', 12);
            $t->string('urgency', 12);
            $t->unsignedSmallInteger('score')->nullable();
            $t->unsignedSmallInteger('max')->nullable();
            $t->longText('result');   // komprimiert (CompressedJson)
            $t->longText('input');    // Eingabewerte der Engine, damit jede Bewertung nachvollziehbar bleibt
            $t->timestamps();
            $t->index(['market', 'commodity', 'calculated_at']);
            $t->index('calculated_at');
        });

        // „Meine Rohstoffe“: Merkliste je Benutzer mit optionalem Kostenanteil in Prozent.
        Schema::create('commodity_watch', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('commodity', 30);
            $t->decimal('cost_share', 5, 2)->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'commodity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commodity_watch');
        Schema::dropIfExists('commodity_scores');
    }
};
