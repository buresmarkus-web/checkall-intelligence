<?php

/**
 * Newsletter (nur Anmeldung/Abmeldung; Inhalt und Versand folgen später).
 * Der Einwilligungstext ist versioniert: ändert sich der Wortlaut, wird `consent_version` erhöht, damit der Nachweis
 * zeigt, welchem Text jemand zugestimmt hat.
 */
return [
    'consent_version' => '2026-12-12-1',
    'consent_text' => 'Ich möchte den Newsletter von CHECKALL Intelligence per E-Mail erhalten. Ich kann mich jederzeit mit einem Klick abmelden – in jeder E-Mail und auf checkall.at.',
    'confirm_days' => 7,        // Bestätigungslink gültig; unbestätigte Adressen werden danach gelöscht
    'resend_minutes' => 10,     // frühestens nach so vielen Minuten wieder eine Bestätigungsmail an dieselbe Adresse
];
