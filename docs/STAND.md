# Stand und Merkzettel – CHECKALL Intelligence (Obst & Gemüse)

Stand: 07.12.2026. Diese Datei ist das Gedächtnis des Projekts: Entscheidungen, Betrieb, offene Punkte. Bei neuer Sitzung zuerst lesen (zusammen mit `CLAUDE.md`, `docs/CHANGELOG.md`).

## Arbeitsweise (Auftraggeber ist kein Entwickler)
- Einfaches Deutsch, kurze Schritte, ein fertiger Befehl statt Erklärungen. Terminal des Auftraggebers: Mac, zsh, SSH-Schlüssel `~/.ssh/checkall_deploy`, Host `www56.world4you.com`, Port 22.
- Zugangsdaten nie im Chat: Server-Zugänge nur GitHub-Secrets/`.env`; Fremd-API-Keys trägt er im Admin ein (Datenquellen → Zugang eintragen).
- Erst Tests (Exit-Code prüfen, nicht nur Ausgabe), dann Push auf `main` (Deploy nach grünem CI), dann mit curl prüfen. Pull Requests nur auf Wunsch.
- Transportbörse und 21n.at sind getrennte Projekte: nichts übernehmen.
- Datenlücke statt Ersatzwert, jede Zahl mit Quelle und Stand, KI nie im Score und nur mit Beleg.

## Entscheidungen des Auftraggebers
- Preisrichtung: nur Preis**anstieg** zählt als Risiko (bestätigt).
- Klumpen: ab 5 Sorten je Herkunftsland (Startwert); nach 4 Wochen Echtdaten prüfen, danach nach Wichtigkeit gewichten.
- KI: je Warengruppe Achtung, Ausblick, Nachrichten; 6 Gruppen; Tagesbudget 2 €; Modell Sonnet 5.5.
- Methodik-Seite nur für Administratoren (Eigentum des Betreibers).
- Alle Benutzer sehen alle Dashboards; Einschränkungen später.
- Anfragen an `office@checkall.at` (nur in der `.env`, nie sichtbar). Freischaltung per Einladungs-Mail, Link 3 Tage gültig, Passwort legt die Person selbst fest; Eingangsbestätigung an den Anfragenden.
- Impressum/Datenschutz: Text kommt vom Betreiber (offen).

## Betrieb (Stand)
- Hosting World4You, kein Cron: GitHub Actions per SSH. Datenabruf alle 15 Min (nur Fälliges), KI täglich, Backup täglich (14 Tage auf dem Server).
- Frische-Kontrolle: `https://checkall.at/status` (200 frisch / 503 Verzug) – externen Uptime-Monitor mit E-Mail einrichten.
- Zusätzlicher Anstoß (drei Jobs bei cron-job.org, siehe `docs/DEPLOY.md`: `/cron/run` alle 10 Min, `/cron/ki` morgens, `/cron/backup` täglich) **ohne Token** (cron-job.org verbietet Zugangsdaten in Adresse/Header; der Aufruf ist deshalb harmlos gebaut, siehe `docs/DEPLOY.md`), von cron-job.org alle 10 Min, kostenlos – noch einzurichten.
- Hauptursache früherer „Unklar“: MeteoAlarm-Speicherabbruch (behoben, Streaming + Prozess je Quelle) und unzuverlässige GitHub-Zeitpläne.
- Mailversand: SMTP-Daten des Postfachs fehlen noch auf dem Server (siehe `docs/DEPLOY.md`). Vorschlag: GitHub-Secrets für die Mail (`MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`; für Cron kein Secret nötig) und ein Deploy-Schritt, der sie in die `.env` schreibt – wartet auf das „Ja“ des Auftraggebers.

## Offene Aufgaben für den Auftraggeber
1. SMTP-Daten des Postfachs bereitstellen (siehe oben), Test-Anfrage mit zweiter Adresse durchspielen.
2. Impressum und Datenschutzerklärung liefern.
3. cron-job.org und Uptime-Monitor einrichten; Backup-Workflow einmal von Hand starten und Ergebnis melden.
4. Open-Meteo: kostenlose Nutzung ist nur nicht-kommerziell; für den Betrieb kommerziellen Plan wählen und Key eintragen. Comext und Open-Meteo einmal abrufen.
5. Entscheidungen: Seewege als gedeckelter Zusatz im Score? Wetter nach Anbauphase (braucht agronomische Vorgaben)? ASFINAG-Registrierung?
6. Stammdaten ergänzen: Ausweichregionen fehlen bei vielen Sorten (z. B. 9 von 15 Spanien-Sorten).

## Spätere Liste (bewusst zurückgestellt)
- Mailversand einrichten (SMTP/GitHub-Secrets) und darauf aufbauend das **Tagesbriefing per Mail**.
- **Export** (PDF/CSV) der Entscheidungen – Mockup liegt in `docs/mockups/export-entscheidungen.html`, wartet auf Freigabe.
- Eigene Lieferanten/Spediteure je Sorte (SCRM-Kern, braucht Daten des Einkaufs).
- Seewege als Zusatz im Score, Wetter nach Anbauphase, RASFF je Sorte auch im Score (nach Validierung).

- Weitere Datenquellen (Recherche, Prioritäten, Einbindung): `docs/DATENQUELLEN_IDEEN.md`.
- Preismodell (Entwurf, zu validieren): siehe `docs/PREISMODELL.md`.

## Technik-Hinweise
- Modularer Monolith `app/Modules/FreshRadar`; Methodik versioniert (`config/freshradar_methodik.php`, aktuell 3.1.2), Änderungen im `docs/CHANGELOG.md`.
- Benutzerseite `/app/obst-gemuese/…`, Admin `/admin` (nur aktive Administratoren). Neue Warengruppe = Eintrag in `config/radars.php` mit `home`-Route.
- Karten: `tools/build_maps.py` (Natural Earth). Teststand: 182 Tests. Menü: Heute · Sorten · Regionen · Maßnahmen · KI (Umschalter für Unteransichten im Layout `resources/views/layouts/app.blade.php`).
