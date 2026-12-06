# 05 – Architektur und Neubau-Empfehlung

## 1. Was das Altsystem war (Befund)

- ca. 19.700 Zeilen PHP in einem WordPress-Plugin; Seiten = monolithische `template-*.php` mit eigenem CSS/JS; Elementor nur als Hülle (Widget → Shortcode → Template).
- Risk Engine: **eine** Funktion `frr_compute_alle_ergebnisse()`, rechnet alle 60 Sorten alle 15 Minuten neu, holt dabei Quellen **direkt aus der Rechenschleife** (mit Transient-Cache je Aufruf).
- Konfiguration (Gewichte, Schwellen) als PHP-Konstanten im Code. Quellenstatus, Caches, KI-Ergebnisse, Archive in `wp_options` (wächst, nicht abfragbar).
- Eigene Tabellen nur für Verlauf (`frr_snapshots`), Anmerkungen, Gewichte.
- Stärken, die erhalten bleiben sollen: **Ehrlichkeitsprinzip** (Lücken sichtbar), Quellenregister mit Status, Belegprüfung der KI, Confidence-Anzeige, Methodik-Seite, Changelog-Disziplin.
- Schwächen (sollen im Neubau nicht wiederkehren): Abruf und Berechnung vermischt; keine rohen Abrufdaten gespeichert (Fehler nicht nachvollziehbar); Konfiguration im Code; unbegrenzt wachsende Snapshot-Tabelle ohne Aufräumen;
  jede Seite eigenes CSS (neue Ampelstufe musste in 3–4 Dateien nachgezogen werden); Inline-JS in PHP-Templates (WordPress-Filter beschädigen es, siehe `06`); Schreib-Endpunkte nur durch einen globalen Gate geschützt.

## 2. Empfohlene Zielarchitektur (Strangler-frei, ein sauberer Schnitt)

```
Quellen (extern)  →  Abruf-Jobs (Collector)  →  Rohspeicher  →  Normalisierte Beobachtungen
                                                                         │
                         Konfiguration (versioniert) ───────────→  Risk Engine (reine Funktionen)
                                                                         │
                                           Ergebnis-Tabelle (+ Eingangswerte + Methodikversion)
                                                                         │
                                                  API (lesend, getrennt von schreibend)  →  Oberfläche
```

Grundsätze:
1. **Collector** holen pro Quelle, speichern den **Rohantwort-Auszug + Abrufstatus** (Zeit, HTTP-Code, Fehlergrund, Datenstand/Periode) – nie nur das Ergebnis.
2. **Normalisierte Beobachtungen** (`beobachtung`: Quelle, Entität [Region/Land/Sorte], Größe, Wert, Einheit, Periode, abgerufen_am, qualitaet [ok/veraltet/luecke]). Die Risk Engine liest nur hier.
3. **Risk Engine = reine Funktionen** (Eingang: Beobachtungen + Konfiguration + Stammdaten; Ausgang: Scores + Begründung + Lücken). Kein Netzwerkzugriff in der Engine. Dadurch testbar und neu berechenbar (z. B. neue Methodik auf alte Daten).
4. **Konfiguration versioniert** (Gewichte, dim_max, Schwellen, Deckel, Schwellen der Anomalie-Regeln, Ampelgrenzen) mit `gueltig_ab`; jedes Ergebnis nennt die Methodikversion.
5. **Datenlücke ist ein Wert**, kein Fehlerfall: `qualitaet = luecke` mit Grund wird bis in die Oberfläche durchgereicht.
6. **KI strikt getrennt**: eigene Job-Gruppe, eigene Kostenmessung, Belegprüfung im Code, Ergebnis nie in den Score.
7. **Gemeinsame Designbasis** (Farb-/Ampel-Tokens, Karten, Tabellen) an **einer** Stelle; keine seitenweise Kopien.
8. **Zwei Welten trennen:** www.21n.at (Plattform-Schaufenster, indexiert) und app.21n.at (Anwendung, `noindex`, Login). Weitere Branchen später als Pfade/Module unter der App (Leitidee des früheren Architekturpapiers `referenz/21n-plattformarchitektur.html`).

## 3. Technikwahl – Entscheidung des Auftraggebers nötig

| Option | Beschreibung | Für | Gegen |
|---|---|---|---|
| **A: WordPress neu, modular** | Schlankes Plugin nur für Anwendung (REST + eigene Tabellen), Oberfläche als eigenständiges Frontend (statisches JS-Bundle) statt PHP-Inline-JS; Elementor nur für Marketingseite | bekannte Umgebung, Hosting vorhanden, Benutzerverwaltung fertig | Cron zuverlässig nur mit echtem Server-Cron; PHP-Zeitlimits bei langen Abrufen; WordPress-Filter/Updates als Fehlerquelle |
| **B: Eigenständige Anwendung** (empfohlen, wenn Betrieb auf eigenem Server/Container möglich) | z. B. Python (FastAPI) + PostgreSQL (oder SQLite für den Start) + Job-Planer + schlankes Frontend; Login über eigene Benutzerverwaltung | saubere Jobs ohne Zeitlimit, Rohdatenspeicher, Tests, Berechnung vs. Anzeige getrennt; der Prototyp (`referenz/prototype/`) war bereits Python | zusätzlicher Betrieb (Server, Backups, Updates), Login/Benutzer neu |
| **C: Hybrid** | Marketing + Login-Hülle in WordPress, Anwendung als separater Dienst unter Subdomain | WordPress für Inhalte, Anwendung unabhängig | zwei Systeme pflegen |

Empfehlung: **B** (oder C), weil die Hauptlast des Projekts Datenabrufe sind, die in WordPress ständig an Zeitlimits, Cron und Content-Filtern gescheitert sind.
Diese Wahl bitte **vor Beginn mit dem Auftraggeber klären**.

## 4. Datenmodell (Vorschlag)

- `produkt` (id, name, kategorie, familie, haltbarkeit, lagerware, at_saison[], icon, hs_code, sammelposition, kulturcode, …) – Startdaten: `daten/produkte.json`, `hs_codes_map.json`, `kulturcode_map.json`, `familien.json`, `icons_map.json`.
- `region` (id, label, land_iso2, lat, lon, eu, typ [anbau_at | import]) – aus `produkte.json` (`region_at`, `region_import`) herausziehen; `alternativen_map.json` als Verknüpfung `produkt_alternative_region`.
- `land` (iso2, iso3, name_de, name_en, meteoalarm_slug, waehrung) – `land_codes_map.json`, `waehrung_map.json`.
- `quelle` (id, name, anbieter, url, rolle [score|referenz|prognose|ki|luecke], takt, max_alter, zugang) und `abruf` (quelle_id, zeit, status, http_code, fehler, daten_stand, roh_ref).
- `beobachtung` (siehe oben) – dünne, einheitliche Tabelle.
- `konfig_version` (id, gueltig_ab, json) mit allen Schwellen/Gewichten.
- `score_ergebnis` (produkt_id, zeit, methodik_version, gesamt, ampel, dimension_json, luecken_json, datenabdeckung, hauptreiber, regionen_aktiv, eingangswerte_json) – ersetzt `frr_snapshots`; **mit Aufbewahrungsregel** (z. B. Viertelstundenwerte 30 Tage, danach Tagesmittel).
- `business_impact`, `decision_priority` entweder als Spalten oder abgeleitet beim Lesen.
- `nutzer`, `rolle`, `watchlist`, `anmerkung` (besitzer, frist, status, notiz, geteilt), `gewicht_nutzer` (produkt_id, nutzer_id nullable → Standard) – **Gewichte je Nutzer mit Standard-Rückfall von Anfang an**.
- `ki_lauf` (funktion, modell, zeit, tokens_in/out, suchen, kosten_gemessen, status, beleg_pruefung_json) und `ki_ergebnis`.
- `zugangsanfrage`.

## 5. Bauplan in Phasen (jede Phase auslieferbar, mit Version + Changelog)

1. **Fundament:** Stammdaten importieren, Konfiguration, Quellenregister, Abruf-Framework (Status, Rohspeicher, Lücken), Gesundheitsseite. *Ergebnis: leere Seite mit lebendem Quellenregister.*
2. **Datenquellen der Score-Dimensionen** (nur Abruf + Normalisierung): Open-Meteo, GeoSphere, MeteoAlarm, GDACS, Comext, HICP, Frankfurter, aWATTar, apro_cpsh1. Jede Quelle mit Test gegen echte Antwort.
3. **Risk Engine v2.0** exakt nach `03` (Regressionstest: Ergebnis des Altsystems für einige Sorten zum selben Stichtag nachrechnen und vergleichen – Zahlen liegen in `referenz/`-Beispielseite bzw. lassen sich vom Live-System abrufen).
4. **Oberfläche Kern:** Dashboard, Produkt-Detail, Methodik. Login, Rollen, Watchlist, Anmerkungen.
5. **Referenzquellen:** RASFF, EPPO, JRC MARS, AMA (PDF), Statistik Austria, DG AGRI, ENSO, PortWatch.
6. **Seiten:** Entscheidungen, Regionen, Markt & Relevanz, Wochenbriefing, Anomalie-Scan, Inlandsanteil.
7. **Morgenlage:** Basis ohne KI (MeteoAlarm je Land, GDACS, Exposure, Anomalien), Wetterausblick/Karten, dann KI-Recherche mit Belegprüfung.
8. **KI-Funktionen** (Herleitung, Ausblick, Meldungen) mit Kostenmessung.
9. **Visitenkarte/Plattformseite, Zugangsanfragen, Impressum/Datenschutz.**
10. **Ausstehende fachliche Entscheidungen** aus `07` (Preislogik, Wetter-Zusatz, Bodenfeuchte, Gewichte je Nutzer).

## 6. Qualitätsregeln für den Neubau

- Jede neue Quelle: **vorher mit echter Antwort prüfen** (Format, Aktualität, Lücken), erst dann einbauen; zuerst als Referenz.
- Jede Rechnung hat Tests mit **echten, eingefrorenen Antworten** (Fixtures) – inkl. Fehlerfällen (404, leer, veraltet).
- Vor jeder Auslieferung im **Browser** prüfen (Konsole ohne Fehler, Zahlen gegen Quelle stichprobenartig).
- SemVer + Changelog bei **jeder** Auslieferung (Anweisung des Auftraggebers).
- Datenaudit nach jedem größeren Schritt: „Passt Herkunft zu Flagge? Ist der Wert aktuell? Wird eine Lücke als Null gewertet?“
