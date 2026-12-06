# 04 – Seiten und Funktionen (Altsystem v3.11.0)

Jede Seite war im Altsystem ein WordPress-Seite mit Elementor-Widget bzw. Shortcode (`[frischeradar_…]`). Für den Neubau zählt der **Inhalt**, nicht die Technik.
Alle Datenseiten sind **login-geschützt**; öffentlich sind nur Visitenkarte, Anmeldung, Impressum und Datenschutz.

## Seitenübersicht

| Seite | Zweck | Wichtigste Inhalte |
|---|---|---|
| **Über FrischeRadar** (öffentlich, Startseite) | Visitenkarte | Funktionen mit Beispielgrafiken **ohne Echtdaten**, Datenquellen, „Ehrlich bei Lücken“, Zielgruppen, Zugangsformular. Zahlen (Sorten, Quellen, Intervall) werden aus dem System gelesen; fehlt eine, wird sie nicht angezeigt |
| **Anmelden** (öffentlich) | Login im Look der Plattform | Rückleitung zur angeforderten Seite, „Passwort vergessen“, „Angemeldet bleiben“, Sperre nach 8 Fehlversuchen je Absender+Benutzername für 15 Min. |
| **Live-Dashboard** | Gesamtlage | 60 Sorten mit Ampel, Trend, Haupttreiber, Herkunftsregion (Flagge des Landes der aktiven Region, getrennt der größte Importpartner), Datenabdeckung; „Was braucht heute Aufmerksamkeit?“; „Auffälligkeiten im Scan“ (Anomalien); Merkliste („Meine Watchlist“); Produkt-Detail; KI-Karten; Morgenlage-Teaser |
| **Produkt-Detail** (im Dashboard) | alles zu einer Sorte | Risk Score mit Skala, Dimensionen mit Quelle und Stand, „Warum?“, Lieferkette Feld→Transport→Lager→Filiale, Rollen-Tabs **Einkauf / Disposition / QM**, Alternativen, Preise (HICP-Mixindex, AMA, Statistik-Austria-Gruppe, DG AGRI), Importmengen, Klima-Hinweis (ENSO), RASFF-Signale, JRC-Bestätigung, Ausblick 7/14/30/42 Tage, Verlauf 14 Tage, Maßnahmen-Anmerkungen |
| **Morgenlage** | tägliches Lagebild | Wetter Österreich/Europa (MeteoAlarm je Land), Lieferketten-Meldungen, Top-10-Weltnachrichten, SCRM-Maßnahmen (KI mit Belegpflicht), Europa- und Weltkarte, Abschnitt „Klima-Treiber und Seewege“ (ENSO, PortWatch), **ganz unten Wetter: letzte 7 Tage + 3 Wochen** mit Karte (Reiter Woche, Temperatur/Niederschlag, Legende, Rangliste, Hinweis zur Verlässlichkeit) |
| **Entscheidungen** | Cockpit nach Decision Priority | Sortierung nach Decision Priority, Filter nach Rolle (Einkauf/Disposition/QM), Stufen Sofort prüfen / Hohe Aufmerksamkeit / Beobachten / Normal |
| **Regionen** | geografische Sicht | Risiko je Herkunftsregion, **Klumpenrisiko**, Regions-Risikoampel |
| **Markt & Relevanz** | Marktkennzahlen | AT-Ernte, Importwert, Herkunftskonzentration (HHI), **Inlandsanteil (Selbstversorgung)**, Hinweis, dass RollAMA/POS-Daten nicht verfügbar sind |
| **Wochenbriefing** | Wochenüberblick | Gesamtlage, „Entscheidungen dieser Woche“, Agrarmeteorologie Europa (JRC MARS), 8-Wochen-Ausblick (KI), Saisonkalender, Regulatorik-/Handelskalender, Pflanzenschutz-Referenz, Maßnahmen mit Besitzer/Frist/Status |
| **Methodik** | Transparenz | 23 Abschnitte + Glossar + Live-Quellenregister (Status, URL, Verwendung je Quelle) – Text: `methodik-seite-volltext.md` |
| **Impressum / Datenschutz** | rechtlich | leere Seite angelegt, **Text muss der Betreiber liefern** |

Navigation der Datenseiten: Dashboard · Morgenlage · Entscheidungen · Regionen · Markt & Relevanz · Wochenbriefing · Methodik · Abmelden.

## Funktionen quer durch

- **Watchlist je Konto** (Merkliste), angemeldet auf jedem Gerät gleich; Browser-Speicher nur im öffentlichen Modus; beim ersten Laden Übernahme einer bestehenden Browser-Liste ins Konto.
- **Maßnahmen-Anmerkungen** (Besitzer, Frist, Status, Notiz) **je Nutzer**; standardmäßig nur eigene sichtbar; mit „teilen“ für alle Angemeldeten sichtbar (mit Verfasser).
- **Verlauf/Trend:** Snapshot alle 15 Minuten je Sorte; 24-h-Trend, 30-Tage-Vergleich, 14-Tage-Tagesmittel.
- **Szenario** (`/api/szenario?region=…`: fällt eine Region aus, welche Sorten sind betroffen, mit Zahl der Sorten mit bewerteter Alternative und der besten Alternative je Sorte) und **Lieferkette** (`/api/lieferkette`: Lieferanten- und Speditionsreferenz).
- **KI-Funktionen** (alle optional, nur mit Key, mit Belegpflicht, mit Kostenmessung): Herleitung, 8-Wochen-Ausblick, Aktuelle Meldungen, Morgenlage. Siehe `02` Abschnitt 24.
- **Zugangsanfragen:** Formular auf der Visitenkarte mit Spamschutz (Köderfeld, Zeit-Token, max. 5 je Stunde je Absender); Mail an info@21n.at **und** Speicherung im Backend.
- **Suchmaschinen:** geschützte Seiten und Anmeldung `noindex`.

## Zugang und Rollen

- Schalter „Zugang“ im Backend: `angemeldet` (Standard) oder `oeffentlich`. Administratoren sind immer angemeldet.
- Rolle **FrischeRadar-Nutzer** (`frr_nutzer`, Recht nur `read`): sieht die Seiten, **kein Backend, keine Admin-Leiste**. Nutzer legt der Administrator an, **keine Selbstregistrierung**.
- Schnittstellen (REST) sind mitgeschützt (sonst wären die Daten unabhängig von den Seiten abrufbar). Öffentlich bleiben nur die Zahlen-Schnittstelle der Visitenkarte und das Anfrageformular.
- Fehlversuch-Sperre je Absender-IP + Benutzername (nicht global, sonst ließe sich jeder aussperren).

## Backend (nur Administrator)

- **Einstellungen:** KI-Funktionen (Aktiv, API-Key, Modell, Effort, Mindestabstand 8-Wochen-Ausblick, „Jetzt testen“ mit Ergebnisanzeige), EPPO-Key, Zugang, Empfängeradresse, „Jetzt aktualisieren“ je Quelle, Geschäftsgewichte.
- **Quellen & Gesundheit:** Tabelle aller Quellen (Status, Fehlergrund, Aktualisierung/Takt, nächster Abruf, Rolle), KI-Status mit konkretem Hinweis bei leerem Guthaben, KI-Verbrauch (heute/7 Tage, gemessene Tokens/Suchen/Modell),
  geplante Läufe, Datenlücken je Sorte, Knopf **„Alle Quellen jetzt neu abrufen“** (leert Caches, startet die Quellläufe und die Hauptberechnung; KI-Läufe bewusst nicht enthalten).

## REST-Schnittstellen (Namespace `frischeradar/v1`, alle unter `/api/…`)

`dashboard`, `briefing`, `sources`, `klumpenrisiko`, `verlauf`, `gewichte` (GET/POST), `annotations` (GET/POST), `lieferkette`, `szenario`, `ki-einschaetzung`, `ki-ausblick`,
`ki-nachrichten`, `morgenlage`, `watchlist` (GET/POST), `markt`, `markt-produkt`. Im Neubau: schlanker, einheitliche Fehlerformate, **Schreibzugriffe nur mit Berechtigungsprüfung** (im Altsystem war `gewichte` POST nur durch den globalen Login-Gate geschützt, also offen für alle Angemeldeten – Entscheidung offen, siehe `07`).

## Geplante Läufe (Zeitzone Europe/Vienna)

| Zeit | Lauf |
|---|---|
| alle 15 Min. | Hauptberechnung aller 60 Sorten + Snapshot + Anomalie-Scan; Quellen werden nur geholt, wenn ihr Cache abgelaufen ist |
| 06:00 | KI-Herleitung |
| 06:15 | 8-Wochen-Ausblick (Mindestabstand 3 Tage) |
| 06:30 | KI-Aktuelle-Meldungen |
| 06:45 | JRC MARS |
| 07:00 | RASFF |
| 07:15 | AMA Marktbericht |
| 07:20 | Statistik Austria |
| 07:25 | Klima & Seewege (ENSO, PortWatch) + Wetterausblick |
| 07:30 | KI-Morgenlage (nach den Datenläufen, damit die Basis aktuell ist) |
