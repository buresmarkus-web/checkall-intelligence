<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // API-Zugänge Dritter. Wert verschlüsselt (APP_KEY aus der .env), nur schreibend, nie angezeigt.
        Schema::create('fresh_credentials', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value');
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fresh_credentials');
    }
};
