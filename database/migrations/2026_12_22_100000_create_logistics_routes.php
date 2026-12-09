<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistics_routes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('name', 80);                         // z. B. „Hamburg → Wien“
            $t->string('mode', 12);                         // strasse | schiene | see | binnen | luft
            $t->json('nodes')->nullable();                  // Knoten auf der Strecke: „port:port446“, „gauge:RHEIN|KAUB“, „road:A3“, „airport:EDDF“, „choke:Suezkanal“
            $t->string('importance', 4)->default('mid');    // high | mid | low (Wichtigkeit für das Unternehmen)
            $t->timestamps();
            $t->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_routes');
    }
};
