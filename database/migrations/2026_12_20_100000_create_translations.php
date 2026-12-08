<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $t) {
            $t->id();
            $t->char('hash', 40)->unique();     // sha1 des deutschen Textes (Zahlen als Platzhalter)
            $t->text('de');                      // deutscher Text mit Platzhaltern {1}, {2} für Zahlen
            $t->text('en');                      // englischer Text mit denselben Platzhaltern
            $t->boolean('manual')->default(false);   // vom Betreiber korrigiert: wird nie überschrieben
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->string('locale', 2)->default('de');   // gewählte Sprache (für Mails)
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('locale'));
        Schema::dropIfExists('translations');
    }
};
