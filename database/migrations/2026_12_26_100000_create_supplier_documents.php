<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nachweise je Lieferant (privat: gehören dem Nutzer, nie sichtbar für andere) + eigene Notiz am Lieferanten. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $t->string('type', 30);
            $t->string('issuer', 80)->nullable();
            $t->string('reference', 80)->nullable();
            $t->date('valid_until');
            $t->string('note', 300)->nullable();
            $t->smallInteger('reminded_stage')->nullable();   // zuletzt erinnerte Stufe (60/30/7/0), damit jede Stufe nur einmal gemeldet wird
            $t->timestamps();
            $t->index(['user_id', 'supplier_id']);
        });
        Schema::table('suppliers', function (Blueprint $t) {
            $t->string('note', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', fn (Blueprint $t) => $t->dropColumn('note'));
        Schema::dropIfExists('supplier_documents');
    }
};
