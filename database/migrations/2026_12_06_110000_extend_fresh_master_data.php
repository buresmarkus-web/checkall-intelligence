<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fresh_countries', function (Blueprint $t) {
            $t->string('iso2', 2)->primary();
            $t->string('iso3', 3);
            $t->string('name_de');
            $t->string('name_en');
            $t->string('meteoalarm_slug')->nullable(); // null = nicht abgedeckt (nie „keine Warnung“)
            $t->string('currency', 3)->nullable();     // null = keine Zuordnung vorhanden
            $t->string('risk_level')->nullable();      // redaktionell
            $t->text('risk_note')->nullable();         // redaktionell
            $t->timestamps();
        });

        Schema::create('fresh_regions', function (Blueprint $t) {
            $t->id();
            $t->string('label');
            $t->string('type');                        // anbau_at | import | alternative
            $t->string('country_iso2', 2);
            $t->decimal('lat', 8, 4);
            $t->decimal('lon', 8, 4);
            $t->boolean('eu')->default(false);
            $t->timestamps();
            $t->unique(['label', 'type']);
        });

        Schema::table('fresh_products', function (Blueprint $t) {
            $t->string('category')->nullable();        // obst | gemuese
            $t->string('family')->nullable();
            $t->string('durability')->nullable();      // kurz | mittel | lang
            $t->boolean('storable')->default(false);   // Lagerware
            $t->json('season_months')->nullable();     // AT-Saison; leer = reine Importware
            $t->foreignId('region_at_id')->nullable()->constrained('fresh_regions')->nullOnDelete();
            $t->foreignId('region_import_id')->nullable()->constrained('fresh_regions')->nullOnDelete();
            $t->string('hs_note')->nullable();
            $t->string('culture_code')->nullable();    // Eurostat apro_cpsh1; null = keine AT-Erntemenge abrufbar
            $t->string('icon')->nullable();
            $t->string('dg_agri_name')->nullable();
            $t->json('editorial')->nullable();         // redaktionelle Einschätzungen, nicht gemessen
        });

        Schema::create('fresh_product_alternatives', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained('fresh_products')->cascadeOnDelete();
            $t->foreignId('region_id')->constrained('fresh_regions')->cascadeOnDelete();
            $t->unique(['product_id', 'region_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fresh_product_alternatives');
        Schema::table('fresh_products', function (Blueprint $t) {
            $t->dropConstrainedForeignId('region_at_id');
            $t->dropConstrainedForeignId('region_import_id');
            $t->dropColumn(['category', 'family', 'durability', 'storable', 'season_months', 'hs_note', 'culture_code', 'icon', 'dg_agri_name', 'editorial']);
        });
        Schema::dropIfExists('fresh_regions');
        Schema::dropIfExists('fresh_countries');
    }
};
