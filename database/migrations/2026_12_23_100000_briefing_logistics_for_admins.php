<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

/** Neues Radar „Logistik“: Administratoren, die das Briefing für alle bisherigen Bereiche haben, bekommen es auch dafür. Eine eigene engere Auswahl bleibt unberührt. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (User::where('role', 'admin')->get() as $u) {
            $sel = (array) $u->briefing_radars;
            if (count(array_intersect($sel, ['fresh', 'energy', 'commodity'])) === 3 && ! in_array('logistics', $sel, true)) {
                $u->forceFill(['briefing_radars' => [...$sel, 'logistics']])->save();
            }
        }
    }

    public function down(): void
    {
    }
};
