<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

/**
 * Nachbesserung: Administratoren, deren Auswahl noch leer war (auch „leere Liste“, z. B. nach dem Speichern des Benutzerformulars), bekommen das Briefing für alle Bereiche.
 * Eine bewusst getroffene Auswahl bleibt unberührt.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (User::where('role', 'admin')->get() as $u) {
            if (empty($u->briefing_radars)) {
                $u->forceFill(['briefing_radars' => ['fresh', 'energy', 'commodity']])->save();
            }
        }
    }

    public function down(): void
    {
    }
};
