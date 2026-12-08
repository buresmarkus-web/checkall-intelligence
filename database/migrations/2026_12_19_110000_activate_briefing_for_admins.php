<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Auftrag des Auftraggebers (09.12.2026): Das Wochenbriefing ist für die Administratoren sofort aktiv (alle Bereiche). Kunden aktivieren es selbst. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'admin')->whereNull('briefing_radars')->update(['briefing_radars' => json_encode(['fresh', 'energy', 'commodity'])]);
    }

    public function down(): void
    {
        // bewusst leer: die Auswahl der Personen bleibt erhalten
    }
};
