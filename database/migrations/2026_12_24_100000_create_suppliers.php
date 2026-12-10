<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('country', 2);                       // ISO2, siehe config/supplier.php
            $t->string('place', 80)->nullable();            // Ort/Region (Freitext, nur Anzeige)
            $t->string('goods', 120)->nullable();           // was geliefert wird
            $t->string('importance', 4)->default('mid');    // high | mid | low
            $t->boolean('replacement')->default(false);     // Ersatzlieferant vorhanden
            $t->timestamps();
            $t->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
