<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Rückmeldungen von Nutzern (Idee / Problem / Frage) – für Pilotkunden und Tests. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('kind', 12);
            $t->string('page', 120)->nullable();
            $t->text('text');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
