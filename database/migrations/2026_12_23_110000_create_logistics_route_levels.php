<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tägliche Lage je Strecke (letzter Stand des Tages) – für den Verlauf in „Meine Routen“. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_route_levels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('route_id')->constrained('logistics_routes')->cascadeOnDelete();
            $t->date('day');
            $t->string('level', 12);
            $t->string('urgency', 12);
            $t->timestamps();
            $t->unique(['route_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_route_levels');
    }
};
