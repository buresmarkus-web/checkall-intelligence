# FrischeRadar / 21n – Neustart-Paket

Stand: 22.11.2026 · letzter Plugin-Stand: **v3.11.0** (WordPress-Plugin, 20.10.2026)

Dieses Paket enthält alles Wissen aus dem bisherigen Projekt, damit der Neubau auf einer neuen Seite **von
Anfang an sauber programmiert** werden kann, ohne die bisherigen Entscheidungen, Datenanbindungen und die
Methodik neu erarbeiten zu müssen. Der alte Code liegt als Referenz bei, ist aber nicht die Vorlage für die
Struktur (siehe `05_Architektur_und_Neubau.md`).

## Was wo steht

| Datei | Inhalt | Wann lesen |
|---|---|---|
| `01_Auftrag_und_Regeln.md` | Ziel, Zielgruppe, die festen Regeln des Auftraggebers, Arbeitsweise | zuerst |
| `02_Datenquellen.md` | **Jede** angebundene Quelle: Adresse, Format, Schlüssel, Takt, Verarbeitung, Stolpersteine, Rolle im Score | vor dem Bau der Datenschicht |
| `03_Methodik_und_Scoring.md` | Score-Formeln, Gewichte, Schwellen, Datenlücken-Logik, Priorisierung, Anomalie-Scan | vor dem Bau der Risk Engine |
| `04_Funktionen_und_Seiten.md` | Alle Seiten und Funktionen mit Inhalt, Zugang, Nutzerrollen | vor dem Bau der Oberfläche |
| `05_Architektur_und_Neubau.md` | Was im Altsystem schwach war, empfohlene Zielarchitektur, Datenmodell, Job-Plan, Bauplan in Phasen | vor dem ersten Code |
| `06_Stolpersteine.md` | Alle Fehler und Fallen, die wir schon bezahlt haben | laufend |
| `07_Offene_Punkte.md` | Was noch offen war, Entscheidungen, die ausstehen | zum Planen |
| `08_Startprompt.md` | Fertiger Text, mit dem eine neue Claude-Sitzung sofort loslegen kann | zum Starten |
| `09_CHANGELOG_Altsystem.md` | Vollständige Änderungshistorie v3.0.0 bis v3.11.0 | bei Fragen „warum so?“ |
| `daten/` | Maschinenlesbare Stammdaten: 60 Sorten, Herkunftsregionen, HS-Codes, Länder, Währungen, Alternativen, Wetter-Raster … | direkt importieren |
| `methodik-seite-volltext.md` | Der Text der Methodik-Seite des Altsystems (Abschnitte 1–23) | als Textvorlage |
| `referenz/` | Plugin-ZIP v3.11.0, Python-Prototyp, Architekturpapier, Beispiel-Morgenlage | zum Nachschlagen |

## Wichtig: Daten, die NICHT in diesem Paket sind

Die laufenden Daten des **Live-Systems** (www.21n.at) liegen in dessen Datenbank und konnten von hier aus nicht
exportiert werden. Falls sie weiterverwendet werden sollen, vorher aus dem alten WordPress sichern:

- Tabelle `wp_frr_snapshots` – die Risiko-Zeitreihe (Verlauf, Trends, Anomalie-Scan brauchen sie)
- Tabelle `wp_frr_gewichte` – Geschäftsgewichte je Sorte (auch manuell gesetzte)
- Tabelle `wp_frr_annotations` – Maßnahmen-Anmerkungen der Nutzer
- WordPress-Benutzer (Rolle `frr_nutzer`) und die Zugangsanfragen (Option `frr_zugangsanfragen`)
- API-Keys (Anthropic, EPPO) – stehen nur in den Einstellungen des Live-Systems, nie im Code

Export: phpMyAdmin / `wp db export` des Live-Systems, danach die vier Punkte oben heraussuchen.
Der Python-Prototyp enthält außerdem die ursprüngliche Mess-Historie vom August 2026
(`referenz/prototype/scrm_dashboard.sqlite3`), aus der die Ampel-Schwellen kalibriert wurden.

## Kurzfassung des Projekts

FrischeRadar ist ein **Frühwarnsystem für die Obst-&-Gemüse-Lieferkette** (Supply Chain Risk Management, SCRM)
für den österreichischen Handel. Es bewertet 60 Sorten (30 Obst, 30 Gemüse) auf einer Skala 0–10 entlang der
Kette Feld → Transport → Lager → Filiale, ausschließlich aus echten, offiziellen, nachvollziehbaren Quellen.
Wo Daten fehlen, steht **„Datenlücke“**, nie ein Schätzwert. Dazu kommen Entscheidungs-Cockpit,
Wochenbriefing, Morgenlage (tägliches Lagebild mit Wetterkarten), Markt-Kennzahlen und eine Methodik-Seite.
Die Plattform heißt 21n (www.21n.at); FrischeRadar ist die erste „Lösung“ (Branche Fresh Produce).
