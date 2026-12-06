<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fresh_watchlist', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('product_key');
            $t->timestamps();
            $t->unique(['user_id', 'product_key']);
        });

        Schema::create('fresh_actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('product_key')->nullable();
            $t->string('title', 160);
            $t->string('owner', 80)->nullable();          // Besitzer (Verantwortliche/r), Freitext
            $t->date('due_date')->nullable();
            $t->string('status', 10)->default('open');    // open | doing | done
            $t->text('note')->nullable();
            $t->boolean('shared')->default(false);        // für alle Angemeldeten sichtbar (mit Verfasser)
            $t->timestamps();
            $t->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fresh_actions');
        Schema::dropIfExists('fresh_watchlist');
    }
};
