<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bewertungen je Markt (AT, DE, CH). Bisherige Zeilen gehören zu Österreich.
        Schema::table('fresh_scores', function (Blueprint $t) {
            $t->string('market', 2)->default('AT')->after('product_id');
            $t->index(['market', 'calculated_at']);
        });

        // Beobachtungen, die vom Markt abhängen (Importe, Verbraucherpreise, Strom, Diesel …), tragen den Markt; Eindeutigkeit schließt ihn ein.
        Schema::table('fresh_observations', function (Blueprint $t) {
            $t->string('market', 2)->default('AT')->after('source_key');
            $t->dropUnique('fresh_obs_unique');
        });
        // Auf MySQL mit Präfixlängen, damit der Schlüssel unter dem Größenlimit bleibt. Gelingt das nicht, bleibt ein normaler Index:
        // eine fehlgeschlagene Migration würde sonst den Deploy beschädigen. Eindeutigkeit sichert zusätzlich der Abrufablauf (Sperre je Quelle).
        try {
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                DB::statement('CREATE UNIQUE INDEX fresh_obs_unique_m ON fresh_observations (source_key(60), market, subject_type(30), subject_key(120), metric(60), period(60))');
            } else {
                Schema::table('fresh_observations', fn (Blueprint $t) => $t->unique(['source_key', 'market', 'subject_type', 'subject_key', 'metric', 'period'], 'fresh_obs_unique_m'));
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Eindeutiger Index fresh_obs_unique_m nicht angelegt: '.$e->getMessage());
            Schema::table('fresh_observations', fn (Blueprint $t) => $t->index(['source_key', 'market', 'metric'], 'fresh_obs_lookup_m'));
        }

        // Sichtbare Märkte je Benutzer (wie die Radare); Administratoren sehen immer alle.
        Schema::table('users', function (Blueprint $t) {
            $t->json('markets')->nullable()->after('radars');
            $t->string('default_market', 2)->nullable()->after('markets');
        });
        DB::table('users')->where('role', 'user')->update(['markets' => json_encode(['AT']), 'default_market' => 'AT']);

        // Anzeigenamen je Markt (nur wo sie vom österreichischen Namen abweichen).
        Schema::table('fresh_products', function (Blueprint $t) {
            $t->json('names')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fresh_products', fn (Blueprint $t) => $t->dropColumn('names'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['markets', 'default_market']));
        foreach (['fresh_obs_unique_m' => 'dropUnique', 'fresh_obs_lookup_m' => 'dropIndex'] as $name => $method) {
            try {
                Schema::table('fresh_observations', fn (Blueprint $t) => $t->$method($name));
            } catch (\Throwable) {
            }
        }
        Schema::table('fresh_observations', function (Blueprint $t) {
            $t->dropColumn('market');
            $t->unique(['source_key', 'subject_type', 'subject_key', 'metric', 'period'], 'fresh_obs_unique');
        });
        Schema::table('fresh_scores', function (Blueprint $t) {
            $t->dropIndex(['market', 'calculated_at']);
            $t->dropColumn('market');
        });
    }
};
