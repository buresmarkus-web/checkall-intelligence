<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sorten (Stammdaten). Werden aus der freigegebenen Sortenliste importiert, nie erfunden.
        Schema::create('fresh_products', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->string('name_de');
            $t->string('name_en')->nullable();
            $t->string('hs_code', 12)->nullable();
            $t->boolean('is_group_position')->default(false); // Sammelposition: keine sortenscharfe Menge
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        // Quellenstatus (Gesundheit). Konfiguration steht in config/freshradar.php.
        Schema::create('fresh_sources', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->string('status')->default('unknown'); // ok | error | unknown
            $t->timestamp('last_run_at')->nullable();
            $t->timestamp('last_ok_at')->nullable();
            $t->text('last_error')->nullable();
            $t->timestamps();
        });

        Schema::create('fresh_collector_runs', function (Blueprint $t) {
            $t->id();
            $t->string('source_key')->index();
            $t->timestamp('started_at');
            $t->timestamp('finished_at')->nullable();
            $t->string('status'); // ok | error
            $t->unsignedInteger('records')->default(0);
            $t->text('message')->nullable();
        });

        // Normalisierte Beobachtungen. Fehlt ein Wert: status = gap mit Grund, value = NULL (nie 0).
        Schema::create('fresh_observations', function (Blueprint $t) {
            $t->id();
            $t->string('source_key');
            $t->string('subject_type'); // country | product | region
            $t->string('subject_key');
            $t->string('metric');
            $t->string('period');       // Bezugszeitraum bzw. Ereignis-ID
            $t->decimal('value', 14, 4)->nullable();
            $t->string('status')->default('ok'); // ok | gap
            $t->string('gap_reason')->nullable();
            $t->timestamp('valid_until')->nullable();
            $t->timestamp('fetched_at');
            $t->json('payload')->nullable();
            $t->timestamps();
            $t->unique(['source_key', 'subject_type', 'subject_key', 'metric', 'period'], 'fresh_obs_unique');
            $t->index(['source_key', 'fetched_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fresh_observations');
        Schema::dropIfExists('fresh_collector_runs');
        Schema::dropIfExists('fresh_sources');
        Schema::dropIfExists('fresh_products');
    }
};
