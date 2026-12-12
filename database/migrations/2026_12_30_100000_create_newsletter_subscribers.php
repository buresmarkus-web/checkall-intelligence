<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Newsletter-Abonnenten – bewusst getrennt von den Benutzern (users). Ob jemand auch Benutzer ist, ergibt sich aus der
 * E-Mail-Adresse. Es gibt keine Token-Spalte: Bestätigungs- und Abmeldelinks werden mit dem APP_KEY signiert.
 * Einwilligungsnachweis: Zeitpunkte, Textfassung, Herkunft und ein nicht umkehrbarer Hash der IP-Adresse.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('newsletter_subscribers', function (Blueprint $t) {
            $t->id();
            $t->string('email', 190)->unique();
            $t->string('name', 120)->nullable();
            $t->string('source', 20);                       // website | konto | admin
            $t->string('status', 20)->default('pending');   // pending | active | unsubscribed
            $t->string('locale', 5)->default('de');
            $t->string('consent_version', 40)->nullable();
            $t->string('consent_ip_hash', 64)->nullable();
            $t->timestamp('requested_at')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('unsubscribed_at')->nullable();
            $t->timestamps();
            $t->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');
    }
};
