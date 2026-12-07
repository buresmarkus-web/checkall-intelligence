<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_requests', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('company', 160)->nullable();
            $t->string('email', 190);
            $t->text('interest')->nullable();
            $t->string('status', 10)->default('new');        // new | approved | rejected
            $t->timestamp('consent_at');                     // Einwilligung in die Speicherung zur Bearbeitung der Anfrage
            $t->string('mail_status', 20)->nullable();       // sent | failed | not_configured (Benachrichtigung an das Postfach)
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('handled_at')->nullable();
            $t->text('note')->nullable();                    // interne Notiz, nie sichtbar für den Anfragenden
            $t->timestamps();
            $t->index(['status', 'created_at']);
            $t->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_requests');
    }
};
