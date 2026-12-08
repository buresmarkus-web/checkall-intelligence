<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->json('briefing_radars')->nullable();   // Radare, für die das Wochenbriefing gewünscht ist (leer = kein Briefing)
        });
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('briefing'));
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('briefing')->default(false);
            $t->dropColumn('briefing_radars');
        });
    }
};
