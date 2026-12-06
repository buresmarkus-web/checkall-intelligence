# 06 – Stolpersteine (bereits bezahlte Fehler)

Jeder Punkt hat im Altsystem Zeit gekostet. Im Neubau von Anfang an berücksichtigen.

## A. Daten und Quellen

| Thema | Falle | Lösung |
|---|---|---|
| Eurostat HICP | `prc_hicp_manr` (Parameter `coicop`) **wurde 2026 eingefroren** (endet 2025-12), lieferte einen 10 Monate alten Wert als „aktuell“ | `prc_hicp_minr` mit `coicop18`; Periode > 5 Monate = Lücke; Periode immer mit anzeigen |
| MeteoAlarm | abgelaufene Warnungen bleiben im Feed; mehrere Sprachfassungen derselben Warnung; Albanien 404 setzte die ganze Quelle auf „Fehler“ | JSON-API, nach `onset/expires` filtern, je Warnung einmal zählen, Land ohne Feed = „nicht abgedeckt“, Status je Land |
| Warnlücke | fehlende Warndaten zählten als „kein Risiko“ (grün) | Lücke statt 0; Ersatz nur über beobachtetes Wetter, gedeckelt, gekennzeichnet |
| Comext | größter Importpartner ist oft Verteilzentrum (BE/NL/DE); Flagge und Prozent wurden fälschlich der Region zugeordnet (Kiwi „aus der Steiermark“) | Flagge = Land der aktiven Region; Importpartner getrennt („Import v. a. 🇧🇪 75 %“) |
| Anbau AT | Sorte wurde nach AT-Region bewertet, obwohl Eurostat 0 t Ernte meldet (Kiwi, Tafeltraube) | Plausibilitätsprüfung mit `apro_cpsh1`, Hinweis im Detail |
| Zwischensaison | Importland liefert in dieser Jahreszeit gar nicht (z. B. Kirsche aus der Türkei im Oktober) | Vorjahresmonat prüfen: < 5 % Anteil → Hinweis „unsicher“ |
| Comext-Monate | jüngster Monat oft unvollständig | jüngster Monat mit ≥ 5 Partnerländern; Flag `unvollstaendige_meldung` |
| AMA-PDF | Produktnamen ändern sich je Ausgabe; Spalten verrutschen; Berichte erscheinen mit Verzug | toleranter Namensabgleich, Wochenzahl-Prüfung je Zeile, Ausgabedatum nennen, je Herkunft letzte Woche **mit** Meldung |
| AMA-Preis | Mischung „von/bis“ ergab künstliche Sprünge | einheitlich Mittel aus „von“ und „bis“ |
| DG AGRI | Gateway bricht TLS ab, wenn Kompression angeboten wird; Griechenland = `EL`; 404 = keine Daten | `Accept-Encoding` leer; Codes der API; 404 = Lücke |
| RASFF | cURL scheitert auf manchen Hosts an der Gegenstelle | Rückfall `file_get_contents` mit Stream-Kontext; Zuordnung nur über Land, vorsichtiger Hinweistext |
| PortWatch | Datumsfeld ist String `YYYY-MM-DD`, nicht Epoch | beides akzeptieren |
| Open-Meteo Archiv | HTTP 429 (Last nach Gewicht = Punkte × Tage); Minutenlimit | ein Jahr je Anfrage, max. 4 je Lauf, Folgetermin; Teilergebnisse speichern; 429 → 62 s warten |
| Open-Meteo Mehrpunkt | mehrere Punkte liefern eine **Liste**, ein Punkt ein Objekt | immer in Liste normalisieren; Vollständigkeit prüfen (Anzahl = erwartete Punkte) |
| EC46 | `precipitation_sum` = **Median** der Mitglieder (nahe 0 bei trockenen Läufen) | Mittel der `*_memberNN`-Spalten selbst bilden |
| Open-Meteo vergangene Tage | Modellanalyse, keine Stationsdaten | im UI so kennzeichnen („Modellanalyse, keine Stationsmessung“) |
| Dürre aus 14 Tagen | kein belastbarer Indikator, Bewässerungsgebiete dauerhaft „gefährdet“ | nicht im Score; Bodenfeuchte/Klima-Anomalie als Alternative prüfen |
| Statistik Austria | Katalog enthält keine Agrardaten; Außenhandel nur Jahreswerte bis 2024 | nicht erneut suchen; Comext nutzen. Python 3.9 hat kein `statistics.correlation` (falls Auswertungen in Python) |
| Preisindex | jede Preisänderung (auch Rückgang) zählt als Risiko; Gruppenindizes schwanken stärker | nur Mixindex im Score; Gruppenindizes Referenz; richtungsabhängige Bewertung erst nach Entscheidung (siehe `03` Abschnitt 10) |

## B. Rechenlogik – stille Nullen (noch im Altsystem vorhanden → im Neubau vermeiden)

- **Strompreis** (aWATTar) nicht abrufbar → Rückgabe `score = 0` statt Lücke.
- **Wechselkurse** nicht abrufbar → leere Liste → Teilwert 0; Währungen ohne EZB-Kurs → „keine Kursdaten“ aber im Score wie 0.
- **Preisindex** nicht abrufbar/veraltet → 0 in der Summe der Preisdimension; die Dimension „Preise & Kosten“ hat dadurch **immer** einen Score, auch wenn alle drei Eingänge fehlen
  (Datenabdeckung zeigt diese Lücke nicht an). Im Neubau: Teilwerte einzeln als Lücke führen; Dimension nur dann `null`, wenn kein Teilwert vorhanden ist.
- **Qualität** kann rechnerisch über ihr Maximum 3 steigen (Haltbarkeit bis 2 + Hitze 1 + EPPO bis 1 + RASFF bis 0,5); der Anteil `score/dim_max` kann > 1 werden. Im Neubau Deckel festlegen und dokumentieren.
- Änderungen an solchen Stellen verschieben Gesamtwerte (Beispiel v3.8.0: Kirsche 5,6 → 4,9, Banane 5,2 → 4,5, zwei Sorten von rot auf gelb) → **vorher ankündigen, gestuft einführen, im Changelog benennen.**

## C. KI / Anthropic

- **Erzwungener `tool_choice` (`any`/`tool`) wird von Opus 5.5, Sonnet 5.5, Fable und Mythos abgelehnt** (HTTP 400). Lösung: `tool_choice: auto` + ausdrückliche Anweisung, das Ergebnis über das Werkzeug zu liefern; bei Opus 5 und älter bleibt erzwungen möglich.
- „Antwort enthielt kein gültiges Ergebnis“ hat mehrere Ursachen: Abbruch durch `max_tokens` (adaptives Denken zählt mit → mind. 12.000), `pause_turn` bei langen Läufen mit Web-Suche (bis zu 4× fortsetzen und Antworten zusammenführen),
  fehlender Funktionsaufruf (einmalige Nachfrage), Ablehnung. **Fehlermeldungen müssen den konkreten Grund nennen** (abgeschnitten, pausiert, kein Funktionsaufruf mit Stop-Grund, abgelehnt).
- Leeres Guthaben liefert Fehler → Gesundheitsseite zeigt konkreten Hinweis. Der Auftraggeber hatte Guthaben aufgeladen und trotzdem Fehler: Ursache war der `tool_choice`-Punkt, nicht das Guthaben.
- Kosten: ca. 3 € pro Tag waren zu viel → Sonnet als Standard, Effort „medium“, Mindestabstand 3 Tage für den 8-Wochen-Ausblick, maximale Zahl Suchen je Lauf (Morgenlage 8), Verbrauchsmessung.
- Belegprüfung muss **im Code** stattfinden (Feldwert-Vergleich bzw. URL gegen die tatsächlichen Suchtreffer), nicht dem Modell überlassen.
- Web-Suchtyp `web_search_20260209`; API-Header `anthropic-version: 2023-06-01`; HTTP-5xx wiederholen (5 s/10 s), 4xx nie.

## D. WordPress / Technik (nur relevant, falls wieder WordPress)

- **WordPress-Filter beschädigen Inline-Skripte:** `&&` wurde zu `&#038;&#038;` (nur wenn im Text ein `<` … `>` den Ausdruck wie ein Tag aussehen ließ). Gesamte Morgenlage-Karte brach mit `SyntaxError`.
  Lösung: Skripte in **eigene Dateien** auslagern oder `&&`/`<` in Inline-JS vermeiden (`Math.min`, verschachtelte `if`).
- **Login-Gate:** `template_redirect` für Seiten; REST über `rest_authentication_errors` mit Priorität 200 (nach WordPress' eigener Prüfung); Nonce (`X-WP-Nonce`) über `wp_head` zentral in `fetch` einhängen; läuft das Token ab → einmal neu laden.
- **Fehlversuch-Sperre** lief zu früh, weil WordPress den Fehler bei Priorität 20 überschrieb → Prüfung bei Priorität 50. Sperre je IP **und** Benutzername.
- **Selbstheilende DB-Migrationen** (`FRR_DB_SCHEMA_VERSION`) über `init`, damit ein Plugin-Update ohne Neuaktivierung funktioniert (aktuell Schema 3: `user_id`, `geteilt`, Primärschlüssel je Risiko und Nutzer).
- **WP-Cron läuft nur bei Seitenaufrufen** → für zuverlässige Läufe echten Server-Cron nutzen (`wp cron event run --due-now`). Lange Läufe: Zeitlimit (`set_time_limit`), in Schritten arbeiten.
- Das AMA-PDF wird mit einem reinen PHP-Parser gelesen (Smalot\PdfParser, mitgeliefert), damit auf dem Server kein Zusatzprogramm nötig ist; bei einer eigenen Anwendung stehen stärkere Werkzeuge zur Verfügung (z. B. pdfplumber).
- **Doppelte Seiten:** lokal entstanden zwei Seiten mit demselben Slug (IDs 45/46); beim Seitenanlegen auf Vorhandensein prüfen.
- In PHP-Dateien, die zwischen PHP und HTML wechseln, kann ein eingefügter Block einen Parse-Fehler erzeugen (`?>` / `<?php` sauber setzen).
- Auslieferung als installierbares ZIP: macOS-`sed -i` braucht `''`; keine `.DS_Store` ins ZIP.

## E. Arbeitsweise-Fallen

- **Nicht in Lücken schönrechnen**, um eine „runde“ Oberfläche zu bekommen. Der Auftraggeber merkt es und es widerspricht seinen Regeln.
- Änderungen ohne Test im echten Browser führten zu leeren Bereichen (Konsolenfehler). Immer Seite öffnen, Konsole prüfen.
- Erstlauf von Jobs (z. B. Klimanormal) darf **nie** in einer einzigen Anfrage Minuten dauern – auf dem Live-System blieb die Wettervorschau deshalb leer. Erstläufe schrittweise und fortsetzbar bauen.
- Dem Auftraggeber **vorab sagen**, was beim ersten Lauf nach einem Update passiert (z. B. „baut sich einmalig neu auf, ca. 5 Minuten“) und welcher Knopf es auslöst.
