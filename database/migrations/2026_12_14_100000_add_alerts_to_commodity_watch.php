<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commodity_watch', function (Blueprint $t) {
            $t->decimal('alert_pct', 5, 1)->nullable();            // Schwelle der Preisänderung zum Vormonat in %; null = Alarm aus
            $t->string('alert_dir', 8)->default('both');           // up | down | both
            $t->string('alert_last_period', 7)->nullable();        // Monat (YYYY-MM), für den der Alarm zuletzt ausgelöst wurde – ein Alarm je Monatswert
        });
    }

    public function down(): void
    {
        Schema::table('commodity_watch', function (Blueprint $t) {
            $t->dropColumn(['alert_pct', 'alert_dir', 'alert_last_period']);
        });
    }
};
