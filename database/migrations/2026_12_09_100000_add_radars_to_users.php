<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('radars')->nullable()->after('active');   // freigeschaltete Radare (Schlüssel aus config/radars.php); Administratoren sehen immer alle
        });
        // Bisher sahen alle Benutzer das FreshRadar – das bleibt so, bis der Administrator es ändert.
        DB::table('users')->where('role', 'user')->update(['radars' => json_encode(['fresh'])]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('radars'));
    }
};
