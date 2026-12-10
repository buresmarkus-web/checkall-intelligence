<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tägliche Lage je Lieferant (letzter Stand des Tages) – für den Verlauf. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_levels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $t->date('day');
            $t->string('level', 12);
            $t->string('urgency', 12);
            $t->timestamps();
            $t->unique(['supplier_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_levels');
    }
};
