<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ergebnis je Sorte und Berechnungslauf, mit allen Eingangswerten und der Methodikversion (reproduzierbar).
        Schema::create('fresh_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained('fresh_products')->cascadeOnDelete();
            $t->timestamp('calculated_at');
            $t->string('methodology', 16);
            $t->string('level', 12);          // stable | watch | elevated | critical | unclear
            $t->decimal('score', 4, 1)->nullable();
            $t->decimal('coverage', 3, 2);
            $t->unsignedTinyInteger('impact');
            $t->string('urgency', 8);         // now | high | watch | normal | data
            $t->json('result');
            $t->json('input');
            $t->index(['product_id', 'calculated_at']);
            $t->index('calculated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fresh_scores');
    }
};
