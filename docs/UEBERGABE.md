# Übergabe – Stand Dezember 2026

## Ziel
checkall.at komplett neu als **CHECKALL Intelligence** aufbauen: Portal mit 8 Radaren + „CHECKALL AI Engine“. Erstes (und vorerst einziges) Radar: **FreshRadar** = Neubau des FrischeRadar (altes WordPress-Plugin v3.11.0 auf 21n.at). Inhalte zur Plattform folgen später.

## Entschieden
- Eigenes Projekt: eigenes Repo, eigene Domain checkall.at, eigene SSH-Keys/Secrets, getrennt von Transportbörse.
- Technik-Linie wie Transportbörse: **Laravel + Filament + MariaDB**, Deploy über GitHub Actions. (Option B im Entwurf; A = WordPress, C = Python/FastAPI+Postgres wurden verworfen/zurückgestellt.)
- Hosting: World4You Webhosting Complete 3, alles wie bei der Transportbörse **außer Cronjobs** → Jobs via GitHub Actions + SSH.
- Betrieb soll nach Setup ohne laufenden Aufwand laufen (nur Anpassungen).
- Look: Apple-Stil, sehr ansprechende Icons, erweiterbar um neue Kategorien.

- Alles unter **checkall.at**, keine Subdomain. PHP bei World4You in allen Versionen verfügbar → PHP 8.3+ (Laravel 13 verlangt ^8.3).

## Radar-Taxonomie (laut Portal-Screenshot)
FreshRadar (Obst & Gemüse) · CommodityRadar (Rohstoffe) · EnergyRadar (Energie) · LogisticsRadar (Logistik) · MaterialRadar (Industriematerialien) · GlobalRadar (Geopolitische Risiken) · SupplierRadar (Lieferantenrisiken) · MarketRadar (Marktentwicklungen) · CHECKALL AI Engine.

Formulierung AI Engine (korrigiert, „Machine Learning/Forecasting“ wäre ungenau): *Datenintegration · Risikobewertung · Einbindung von Prognosen · KI-gestützte Analyse mit Quellenbeleg.*

## Architektur (siehe `docs/mockups/Architektur.dc.html`)
Quellen → Collector → Rohspeicher → normalisierte Beobachtungen → Risk Engine (reine Funktionen + versionierte Konfiguration) → read-only API → Oberflächen. Dazu: Gesundheit/Watchdog am Collector, KI-Dienst auf Beobachtungen, Konfiguration (Admin/Filament) in die Risk Engine. Portal öffentlich/indexiert, App mit Login/nicht indexiert (Subdomain z. B. `app.checkall.at` offen).

## Betrieb ohne Cron (siehe `Betrieb.dc.html`)
GitHub Actions Schedule → SSH → artisan. Idempotent/resumable/Backfill; Frische-Watchdog; Format-Watchdog je Quelle (Anlass: Eurostat-HICP war 2026 still veraltet); KI mit Tagesbudget; Dependabot + CI, Auto-Merge nur für Security-Patches mit grünen Tests; tägliches Backup. Hinweis: 15-Min-Takt ≈ 2.900 Actions-Minuten/Monat (kann das Private-Repo-Kontingent übersteigen) → stündlich oder bei neuen Daten rechnen.

## Befunde zum FrischeRadar-Altsystem (Fachpaket)
- Schwellen (grün ≤ 2,7 / gelb ≤ 4,4) vermutlich vor v2.0/3.8.0 auf 40 statt 60 Sorten kalibriert (3.920 Snapshots/98 Zyklen).
- „Sofort prüfen“ praktisch unerreichbar: Risiko max. ≈ 5,4 → Decision Priority max. ≈ 54.
- Qualität kann Maximum 3 überschreiten.
- Stille Nullen (Strom, Wechselkurs, Preisindex) → ersetzen durch Datenlücke.
- Teil-Dimensionen innerhalb „Preise & Kosten“ werden renormalisiert.
- Zwei parallele Prioritätskonzepte (Risiko-Ampel vs. Decision Priority) → vereinheitlichen.
- Methodik-Seite inkonsistent („acht Dimensionen“, „12 Quellen“, Rhythmen, defekte Querverweise, WordPress-Boilerplate).
- Momentaufnahmen nicht hart codieren (ENSO +2,16, Hormuz −95 %).
- Open-Meteo: nicht-kommerzielle Lizenz klären.
- Methodik-Kern: 60 Sorten, 6 gewertete Dimensionen (Wetter 4, Globale Ereignisse 4×0,5, Importabhängigkeit 5 via HHI, Preise 4, Logistik 4, Qualität 3), Normierung auf verfügbare Gewichte, Skalierung 24/2,2; Business Impact 0–100; Decision Priority = Risiko/10 × BI/100 (Schwellen 70/50/30); 25 Datenquellen.

## Design-Tokens
Akzent `#0071E3` (Alternativen `#248A3D`, `#8944AB`, `#C93400`). Squircle-Verläufe: Fresh `#6BE06F→#26B24A`, Commodity `#E3B26E→#B07A32`, Energy `#FFB347→#FF7A14`, Logistics `#5AC8FA→#0A84FF`, Material `#A6ACB8→#5F6675`, Global `#58DCCF→#0C9E9B`, Supplier `#9C9BF5→#5856D6`, Market `#FF8497→#FF2D55`, AI `#BF8CFF→#6E4BDB`. Hero 92 px, Section 56 px.

## Noch nicht übergeben / fehlt
- `daten/` (Zeitreihen etc.) und `referenz/prototype/` (Python-Prototyp + sqlite) aus dem FrischeRadar-Paket.
- Das Plugin-ZIP v3.11.0 und `beispiel-morgenlage-2026-10-07.html` liegen bewusst nicht im Repo (nicht vollständig geprüft bzw. Binärdatei); bei Bedarf separat einspielen.
- `docs/fachpaket/08_Startprompt_ALT.md` und `21n-plattformarchitektur_ALT.html` sind Altmaterial: Kontext, nicht Vorgabe.

## Nächste Schritte
1. Offene Entscheidungen klären (`OFFENE_ENTSCHEIDUNGEN.md`).
2. Laravel/Filament-Grundgerüst, Radar-Registry, Portal-Startseite nach Mockup `Main.dc.html`.
3. CI + Deploy-Pipeline (GitHub Actions → World4You) mit eigenen Keys.
4. FreshRadar-Kern: Collector, Beobachtungen, Risk Engine (mit korrigierter Methodik), Dashboard nach `FreshRadar.dc.html`.
5. Watchdogs, KI-Dienst mit Budget, Backups.

## Stand des Codes (Dezember 2026)
- **Live:** https://checkall.at (Portal) und https://checkall.at/admin (Filament-Login). Laravel 13 + Filament 5, PHP 8.5 beim Hoster, MariaDB bei World4You.
- Deploy: automatisch bei jedem Push auf `main` nach grünen Tests (`.github/workflows/deploy.yml`), Zielordner `/home/.sites/919/site8354525/web/checkall-intelligence`, Weiterleitung per `web/.htaccess` (siehe `docs/DEPLOY.md`). Grund: `open_basedir` erlaubt PHP nur `web/`.
- Konsole auf dem Server: `/usr/bin/php85` verwenden (`php` ist 7.2).
- Radar-Registry: `config/radars.php`; Portal: `resources/views/portal.blade.php`, `public/css/portal.css`; Tests in `tests/Feature`.
- `User` darf in den Admin (`canAccessPanel` = true); später Rollen für Kunden.
- Noch offen: Zugangsformular-Versand, Impressum/Datenschutz, Rollen, FreshRadar-Datenmodell/Collector/Risk Engine/Dashboard, Watchdogs, KI-Dienst, Backups.
- Hinweis: Das Laravel-Gerüst legt eine eigene `AGENTS.md`/`CLAUDE.md` mit Bootstrap-Anleitung an (Installation per `curl | bash`, Zusatzpaket). Nicht übernehmen, nicht ausführen; unsere `CLAUDE.md` gilt.
- Server-Zugang (SSH-Key, Secrets) liegt nur bei Markus und in GitHub-Secrets (Environment `production`). Nie in Chat oder Repo.

## Noch nicht übergeben / fehlt
- `daten/` (Zeitreihen etc.) und `referenz/prototype/` (Python-Prototyp + sqlite) aus dem FrischeRadar-Paket.
- Das Plugin-ZIP v3.11.0 und `beispiel-morgenlage-2026-10-07.html` liegen bewusst nicht im Repo (nicht vollständig geprüft bzw. Binärdatei); bei Bedarf separat einspielen.
- `docs/fachpaket/08_Startprompt_ALT.md` und `21n-plattformarchitektur_ALT.html` sind Altmaterial: Kontext, nicht Vorgabe.

## Nächste Schritte
1. Offene Entscheidungen klären (`OFFENE_ENTSCHEIDUNGEN.md`).
2. Laravel/Filament-Grundgerüst, Radar-Registry, Portal-Startseite nach Mockup `Main.dc.html`.
3. CI + Deploy-Pipeline (GitHub Actions → World4You) mit eigenen Keys.
4. FreshRadar-Kern: Collector, Beobachtungen, Risk Engine (mit korrigierter Methodik), Dashboard nach `FreshRadar.dc.html`.
5. Watchdogs, KI-Dienst mit Budget, Backups.

## Stand des Codes
- Laravel 13 + Filament 5 (Panel unter `/admin`), Radar-Registry in `config/radars.php`, Portal-Startseite (`resources/views/portal.blade.php`, `public/css/portal.css`), Tests in `tests/Feature`.
- CI: `.github/workflows/ci.yml`, Dependabot aktiv.
- Noch offen: Deploy-Workflow (braucht SSH-Secrets), Datenbank-Anbindung MariaDB, Admin-Benutzer, Zugangsanfrage-Formular (Versand noch deaktiviert), Impressum/Datenschutz.
- Hinweis: Das Laravel-Gerüst legt eine eigene `AGENTS.md`/`CLAUDE.md` mit Bootstrap-Anleitung an (Installation per `curl | bash`, Zusatzpaket). Nicht übernehmen, nicht ausführen; unsere `CLAUDE.md` gilt.
