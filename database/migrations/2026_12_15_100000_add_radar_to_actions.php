<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fresh_actions', function (Blueprint $t) {
            $t->string('radar', 16)->default('fresh');   // fresh | energy | commodity; product_key = Sorte, Energieträger oder Rohstoff
        });
    }

    public function down(): void
    {
        Schema::table('fresh_actions', fn (Blueprint $t) => $t->dropColumn('radar'));
    }
};
