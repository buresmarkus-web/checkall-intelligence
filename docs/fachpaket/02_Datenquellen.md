# 02 – Datenquellen-Katalog

Alle Quellen, die im Altsystem (v3.11.0) angebunden waren. Spalte **Rolle** sagt, ob die Quelle in den Score einfließt
(`Score`), nur angezeigt wird (`Referenz` = Art `anzeige`) oder getrennt als Prognose läuft (`Prognose`).
Maschinenlesbarer Registerstand des lokalen Testsystems: `daten/quellenregister_lokal.json`.

Allgemeine Regeln für jede Quelle (im Neubau als Pflicht übernehmen):
- Jede Quelle hat einen **Status** (ok / Fehler mit Grund / Lücke), einen **Stand** (wann zuletzt geholt, wie alt sind die Daten)
  und eine **Rolle**. Das Register wird im Betriebsbereich („Quellen & Gesundheit“) angezeigt.
- Zwischenspeicher (Cache) richtet sich nach dem Takt der Quelle; „veraltet“ wird je Quelle nach ihrem Takt beurteilt
  (nicht pauschal 6 Stunden, das hat im Altsystem Eurostat fälschlich als veraltet gemeldet).
- Ein Abruffehler ist **keine Null**. Er ergibt eine Datenlücke.

## Übersicht

| # | Quelle | Anbieter | Zugang | Takt | Rolle |
|---|---|---|---|---|---|
| 1 | Wetter je Region (Open-Meteo Forecast) | Open-Meteo | ohne Key | 10 Min. Cache | Referenz; Hitze Wien → Score Qualität; Ersatz bei fehlenden Warnungen |
| 2 | GeoSphere Austria Warnungen | GeoSphere (ZAMG) | ohne Key | 10 Min. | Score Wetterwarnungen (nur AT) |
| 3 | MeteoAlarm | EUMETNET | ohne Key | 1 Std. | Score Wetterwarnungen (Europa) |
| 4 | GDACS | EU/UN | ohne Key | 1 Std. | Score Globale Ereignisse (×0,5) |
| 5 | Eurostat Comext Importwerte | Eurostat | ohne Key | täglich | Score Importabhängigkeit (HHI) |
| 6 | Eurostat Comext Mengen (jährlich/monatlich) | Eurostat | ohne Key | täglich | Referenz (Selbstversorgung, Importmengen) |
| 7 | Eurostat HICP Preisindex | Eurostat | ohne Key | täglich | Score Preise |
| 8 | Eurostat Agrarproduktion `apro_cpsh1` | Eurostat | ohne Key | täglich | Referenz + Plausibilität AT-Anbau + Geschäftsgewicht |
| 9 | Wechselkurse | Frankfurter.app (EZB) | ohne Key | 10 Min. | Score Preise |
| 10 | Strompreis | aWATTar (EPEX Spot AT) | ohne Key | 10 Min. | Score Preise (Lagerware stärker) |
| 11 | DG AGRI Marktpreise | EU-Kommission | ohne Key | täglich | Referenz |
| 12 | ECMWF AIFS (7/14 Tage je Sortenregion) | Open-Meteo | ohne Key | 1 Std. | Prognose (nicht im Score) |
| 13 | ECMWF EC46 (30/42 Tage je Sortenregion) | Open-Meteo | ohne Key | 1 Std. | Prognose (nicht im Score) |
| 14 | Copernicus EDO Agrardürre | Copernicus | – | – | **Datenlücke** (nicht punktabfragbar) |
| 15 | EPPO Global Database | EPPO | **Key (kostenlos)** | wöchentlich | Score Qualität (max. +1,0), nur mit Key |
| 16 | RASFF Window | EU-Kommission | ohne Key | täglich 07:00 | Score Qualität (max. +0,5) |
| 17 | JRC MARS Bulletin | EU JRC | ohne Key | täglich 06:45 | Referenz (Bestätigung) |
| 18 | AMA Marktbericht (PDF) | AgrarMarkt Austria | ohne Key | täglich 07:15 | Referenz (Preise, Volatilität) |
| 19 | Statistik Austria Open Data | Statistik Austria | ohne Key | täglich 07:20 | Referenz |
| 20 | NOAA ONI (El Niño/La Niña) | NOAA CPC | ohne Key | täglich 07:25 | Referenz |
| 21 | IMF PortWatch (Seewege) | IMF | ohne Key | täglich 07:25 | Referenz |
| 22 | Wetterausblick 3 Wochen + letzte 7 Tage | Open-Meteo | ohne Key | täglich 07:25 | Referenz (Morgenlage) |
| 23 | ASFINAG SRTI, BMF Regulatorik | ASFINAG / BMF | – | manuell | Referenz (kuratiert, kein Abruf) |
| 24 | Anthropic Claude API (KI) | Anthropic | **Key (kostenpflichtig)** | 06:00–07:30 täglich | KI-Texte, nie im Score |
| 25 | Natural Earth (Kartengeometrie) | Natural Earth | Datei im Plugin | statisch | Karten der Morgenlage |

---

## 1. Open-Meteo Forecast – Wetter je Region

- **Adresse:** `https://api.open-meteo.com/v1/forecast?latitude=…&longitude=…&daily=temperature_2m_max,temperature_2m_min,precipitation_sum,windgusts_10m_max&past_days=7&forecast_days=7&timezone=Europe%2FVienna`
- **Format:** JSON, `daily`-Arrays über 14 Tage (7 zurück, 7 voraus). Index 7 = heute.
- **Verarbeitung (je Anbau-/Importregion, 14-Tage-Fenster):** Frosttage (Tmin < 0 °C), Hitzetage (Tmax ≥ 35 °C), Niederschlagssumme, maximale Böe.
  Teilwerte: Frost 1 Tag = 2, ≥ 2 Tage = 3; Hitze 1 = 1, ≥ 2 = 2, ≥ 4 = 3; Dürre (Niederschlag < 5 mm = 2, < 15 mm = 1); Sturm Böe ≥ 50 = 1, ≥ 70 = 3.
  `wetter_score` = Summe (Anzeige in der Lieferkettenansicht, **nicht im Gesamtscore**).
- **Wirkung im Score:** (a) Hitze am Referenzpunkt Wien (≥ 30 °C heute) erhöht die Dimension Qualität um 1; (b) **Ersatzquelle** für die Dimension
  Wetterwarnungen, wenn es keine amtliche Warnquelle gibt (Herkunft außerhalb MeteoAlarm oder Abruffehler): nur Frost/Hitze/Sturm, nicht Dürre,
  Stufe 0–2 gedeckelt, als „Beobachtung“ gekennzeichnet.
- **Stolpern:** „Dürre“ aus 14 Tagen Niederschlag ist kein belastbarer Indikator (Bewässerungsregionen wie Ica/Peru wären dauerhaft „gefährdet“) – darum bewusst nicht im Score.
  Absolute Schwellen ignorieren das regionale Klima (Nordost-Brasilien erreicht Hitzestufe regelmäßig).
- **Limits:** Open-Meteo ist für nicht-kommerzielle Nutzung frei; bei kommerziellem Betrieb prüfen, ob eine Lizenz nötig ist (Nutzungsbedingungen von open-meteo.com).

## 2. GeoSphere Austria – amtliche Warnungen (nur Österreich)

- **Adresse:** `https://warnungen.zamg.at/wsapp/api/getWarningsForCoords?lat=…&lon=…`
- **Format:** JSON; relevant ist die Anzahl aktiver Warnungen heute für die Koordinate der Anbauregion.
- **Wirkung:** aktive Warnung = +2 auf die Dimension Wetterwarnungen (zusammen mit MeteoAlarm auf max. 4 gedeckelt).

## 3. MeteoAlarm – amtliche Warnungen Europa

- **Adresse (neu, bevorzugt):** `https://feeds.meteoalarm.org/api/v1/warnings/feeds-{land-slug}` (z. B. `austria`, `italy`, `spain`).
  **Rückfall:** Atom-Feed `https://feeds.meteoalarm.org/feeds/meteoalarm-legacy-atom-{slug}`.
- **Länder mit Feed (im Altsystem):** Österreich, Italien, Spanien, Niederlande, Frankreich, Deutschland, Belgien, Griechenland, Serbien, Ungarn, Polen,
  Portugal, Schweiz, Slowenien, Kroatien, Tschechien, Slowakei, Rumänien, Bulgarien. **Ohne Feed:** Albanien (404), Türkei, Marokko und alle Länder außerhalb Europas.
- **Verarbeitung:** Abgelaufene Meldungen **bleiben im Feed** und müssen über `onset`/`expires` herausgefiltert werden (Österreich hatte 22 Meldungen, alle abgelaufen).
  Es zählen nur gültige Warnungen ab Stufe gelb (awareness_level). Eine Warnung zählt einmal, nicht je Sprachfassung. Je Land: Anzahl, Zahl betroffener Gebiete,
  höchste Schwere (Moderate/Severe/Extreme), Gefahrenarten (Wind, Gewitter, Starkregen, Frost, Hitze …) und Warnungen der nächsten 48 Stunden.
- **Wirkung:** Moderate = +1, Severe = +2, Extreme = +3 (Dimension Wetterwarnungen, Deckel 4).
- **Stolpern:** Land ohne Feed = „nicht abgedeckt“, **nie** „keine Warnung“. Albanien hatte die ganze Quelle dauerhaft auf „Fehler“ gesetzt; der Quellenstatus wird jetzt aus dem Status je Land
  abgeleitet („teilweise, Ausfall: …“).

## 4. GDACS – globale Ereignisse

- **Adresse:** `https://www.gdacs.org/gdacsapi/api/events/geteventlist/SEARCH` (GeoJSON-artig, `features[].properties`).
- **Filter:** nur Alarmstufe Orange/Rot **und** `iscurrent = true`. Zuordnung über `affectedcountries[].iso3` zum Herkunftsland.
- **Wirkung:** je Ereignis Rot = 2, Orange = 1, Summe auf 4 gedeckelt und **×0,5** (Länderebene ohne bestätigte Anbauregion).

## 5. Eurostat Comext – österreichische Importwerte (Score)

- **Adresse:** `https://ec.europa.eu/eurostat/api/comext/dissemination/statistics/1.0/data/DS-045409?format=JSON&reporter=AT&product={HS-Code}&flow=1&indicators=VALUE_IN_EUROS&freq=M`
  (`flow=1` Import, `flow=2` Export; Partner = alle Länder, nur 2-stellige ISO-Codes werden als Land gewertet, Aggregate wie `EU27_EXTRA` verworfen).
- **Format:** JSON-stat mit flachem Index (`flat % n_time` = Zeit, `flat / n_time` = Partner).
- **Verarbeitung:** jüngster Monat mit mindestens 5 meldenden Partnerländern (der allerjüngste Monat ist oft unvollständig, Flag `unvollstaendige_meldung`);
  Top-5-Herkunftsländer mit Wertanteil; letzte 26 Monate mit je Top-10-Partner (für die Prüfung, ob ein Land in der laufenden Jahreszeit überhaupt liefert).
- **Wirkung:** **HHI** (Herfindahl, Summe der quadrierten Anteile über die gemeldeten Partner, 0–1) × 5 → Dimension Importabhängigkeit (0–5).
  Fehlt Comext, fällt die Dimension auf einen Saison-Status-Wert zurück (siehe `03`).
- **Stolpern:** Sammelpositionen (ein HS-Code für mehrere Sorten, z. B. Blumenkohl + Brokkoli) – im Katalog `sammelposition = true`, dann keine sortenscharfe Menge.
  Das größte Importland ist oft ein **Verteilzentrum** (Belgien, Niederlande, Deutschland), nicht das Anbauland → getrennt von der Region ausweisen („Import v. a. 🇧🇪 75 %“).
  Österreich ist Umschlagplatz (Wiederausfuhr).
- **Stammdaten:** `daten/hs_codes_map.json` (60 Sorten → HS-Code, Sammelposition ja/nein).

## 6. Eurostat Comext – Mengen

- **Jahresmengen (Tonnen):** gleiche DS-045409, `partner=WORLD`, `indicators=QUANTITY_IN_100KG`, jährlich (Import und Export) → Grundlage für den **Inlandsanteil**
  = AT-Ernte ÷ (Ernte + Import − Export), gleiches Jahr. Sammelpositionen und unplausible Fälle (Export > Ernte + Import) → Datenlücke mit Grund, Nettoexport getrennt.
- **Monatsmengen:** letzte 3 Monate gegenüber demselben Zeitraum des Vorjahres je Warenposition (Referenz, nicht bei Sammelpositionen). Letzte Monate werden nachträglich korrigiert.

## 7. Eurostat HICP – Preisindex Obst/Gemüse

- **Adresse (aktuell):** `…/statistics/1.0/data/prc_hicp_minr?format=JSON&lang=EN&geo=AT&coicop18={Code}&unit=RCH_A&sinceTimePeriod=2024-01`
  (Indexcodes `CP0116` = Obst, `CP0117` = Gemüse; im neuen Datensatz Parameter `coicop18`, im alten `coicop`).
- **WICHTIG:** Eurostat hat die Reihen 2026 auf **COICOP 2018** umgestellt. Der alte Datensatz `prc_hicp_manr` (Parameter `coicop`, Codes `CP0116`/`CP0117`) **endet bei 2025-12** und
  hatte im Altsystem unbemerkt einen 10 Monate alten Wert geliefert. Neuer Datensatz `prc_hicp_minr` (aktuell bis 2026-08). Der alte dient nur noch als Rückfall und wird dann als veraltet gekennzeichnet.
- **Regel:** Ist die Periode älter als **5 Monate**, zählt der Index als Datenlücke.
- **Wirkung:** `|Veränderung zum Vorjahr in %| / 4` fließt in die Dimension Preise (siehe `03`). Es ist ein **Mixindex** (ein Wert für alle Sorten der Kategorie), nicht sortenscharf.
- **Offen:** Der Score wertet *jede* Preisänderung als Risiko, auch einen Preisrückgang. Siehe `07` (richtungsabhängige Preisbewertung, nach Test der Hypothese noch nicht gebaut).

## 8. Eurostat Agrarproduktion `apro_cpsh1`

- **Adresse:** `https://ec.europa.eu/eurostat/api/dissemination/statistics/1.0/data/apro_cpsh1?format=JSON&geo=AT&crops={Kulturcode}&strucpro=HPRD_HUMD_EU_THS_T…`
- **Verwendung:** (a) AT-Erntemenge je Kultur (Tonnen), (b) **Plausibilitätsprüfung für den österreichischen Anbau:** meldet Eurostat 0 t, wird die Sorte nach Importherkunft bewertet
  (Beispiel Kiwi, Tafeltraube), (c) Marktgröße für das automatische Geschäftsgewicht.
- **Stammdaten:** `daten/kulturcode_map.json` (38 Sorten mit Kulturcode).
- Meldet AT nichts oder nur leere Werte → Datenlücke mit Grund („keine AT-Erntemenge für diese Kultur gemeldet“).

## 9. Wechselkurse – Frankfurter.app

- **Adresse:** `https://api.frankfurter.app/latest?from=EUR&to=TRY,USD,ZAR,BRL` und `…/{Datum vor 30 Tagen}?from=EUR&to=…`
- **Wirkung:** 30-Tage-Veränderung der Herkunftswährung: ≥ 6 % = 3, ≥ 3 % = 2, ≥ 1 % = 1, sonst 0. Euro-Länder: 0. Währungszuordnung je Land: `daten/waehrung_map.json`.
  Währungen ohne EZB-Kurs (MAD, PEN, CLP, CRC, MXN, COP, ALL, RSD, HUF …) = keine Kursdaten (Lücke, im Score wie 0 behandelt – siehe `06`).

## 10. aWATTar – Strompreis Österreich

- **Adresse:** `https://api.awattar.at/v1/marketdata` (aktuell) und `…?start={ms}&end={ms}` (7 Tage Basis).
- **Wirkung:** Veränderung des Schnitts der kommenden Stunden gegenüber den letzten 7 Tagen: ≥ 25 % = 3, ≥ 10 % = 2, ≥ 3 % = 1. Gewichtung **1,0 für Lagerware, 0,4 für Frischware** (Kühlkette).

## 11. DG AGRI – Marktpreise (Referenz)

- **Adresse:** `https://api.tech.ec.europa.eu/agrifood/api/fruitAndVegetable/pricesSupplyChain` (Doku: `https://agridata.ec.europa.eu`).
- **Stolpern:** Das Gateway **bricht die TLS-Verbindung ab, wenn der Client Kompression (`Accept-Encoding`) anbietet** – Kompression explizit abschalten. Mitgliedstaat-Codes der API:
  Griechenland = `EL`, nicht `GR`. HTTP 404 = „keine Daten“ = Datenlücke, kein Fehler. Mehrere Meldungen je Zeitraum (Apfelsorten) werden gemittelt.
- Nur Anzeige (allgemeine Preisentwicklung ist über HICP abgedeckt). Sortenzuordnung: `daten/dg_agri_produkt_map.json`.

## 12./13. Prognosen je Sortenregion (nicht im Score)

- **AIFS:** `https://api.open-meteo.com/v1/forecast?latitude=…&longitude=…&daily=…&models=ecmwf_aifs025_single&forecast_days=14` – KI-basiertes ECMWF-Modell, bis 14 Tage.
- **EC46:** `https://seasonal-api.open-meteo.com/v1/seasonal?latitude=…&longitude=…&daily=…` – ECMWF-Ensemble, 46 Tage.
- Beide getrennt vom Live-Risiko dargestellt, mit Unsicherheitshinweis. Prinzip: Prognose ≠ beobachtetes Risiko.

## 14. Copernicus EDO – Agrardürre (Lücke)

- WMS `https://drought.emergency.copernicus.eu/api/wms?REQUEST=GetCapabilities…`. Die Combined-Drought-Indicator-Ebene ist laut Capabilities **nicht abfragbar (`queryable=0`)**.
  Deshalb bleibt die Dimension Agrardürre **dauerhaft eine ausgewiesene Datenlücke** (Quellenstatus im Register).
- **Idee für den Neubau:** Bodenfeuchte/Klima-Anomalie über Open-Meteo (Archiv/ERA5-Land) als ehrlicher Ersatz prüfen (siehe `07`).

## 15. EPPO Global Database (Pflanzenschutz)

- **Adresse:** `https://api.eppo.int/gd/v2` (Registrierung und kostenloser Key bei `https://data.eppo.int`). Ohne Key: Quelle läuft nicht, statische Referenzliste bleibt.
- **Logik:** je Kulturfamilie eine Leitpflanze (Kernobst `MABSD`, Steinobst `PRNAV` …, `daten/eppo_hostcodes.json`), Abgleich bekannter Schädlinge mit der EU-Quarantäneliste
  (Verordnung (EU) 2019/2072, RPPO-Code `9L`). **Score-Beitrag:** 0,3 je neu reguliertem Schädling, max. +1,0 auf die Dimension Qualität. Cache 7 Tage.

## 16. RASFF Window (Lebensmittelsicherheit)

- **Adresse:** `https://webgate.ec.europa.eu/rasff-window/backend/public/notification/search/consolidated/en/` (öffentlich, ohne Konto; POST mit JSON-Suchfilter; auf manchen Hosts scheitert cURL an dieser Gegenstelle, Rückfall über `file_get_contents` mit Stream-Kontext war nötig).
- **Filter:** Kategorien „fruits and vegetables“ und „nuts, nut products and seeds“, letzte **30 Tage**, täglich 07:00.
- **Zuordnung nur über das aktuelle Herkunftsland** (RASFF kennt keine feineren Produktfamilien) → eine Meldung heißt **nicht**, dass genau diese Sorte/Charge betroffen ist.
  Kein pauschaler Artikelsperr-Vorschlag ohne bestätigte Charge. **Score-Beitrag:** +0,1 je Meldung für das aktuelle Herkunftsland, max. +0,5.

## 17. JRC MARS Crop Monitoring Bulletin

- **Adresse:** `https://joint-research-centre.ec.europa.eu/monitoring-agricultural-resources-mars/jrc-mars-bulletin_en` (HTML-Übersicht, jüngster Artikel).
- **Verwendung:** Textabgleich: wird das Herkunftsland (englischer Name) im aktuellen Bulletin unter „Severe/Moderate impacts“ oder „Alerts“ genannt → Bestätigungs-Badge.
  Reine Gegenprüfung eines anderswo erkannten Wettersignals, **kein** Score. Bulletin erscheint ca. 11× pro Jahr.

## 18. AMA Marktbericht Obst & Gemüse (PDF)

- **Adresse:** `https://www.ama.at/marktinformationen/obst-und-gemuse/marktbericht` – Übersichtsseite verlinkt das jeweils neueste PDF (monatlich, unregelmäßiger Termin; deshalb täglich prüfen).
- **Verarbeitung:** PDF wird serverseitig geparst (im Altsystem: PHP-Bibliothek Smalot\PdfParser, mitgeliefert). Je Sorte/Herkunftsland Preis „von–bis“ je Kalenderwoche; Ausgabedatum und KW-Bereich werden aus dem Bericht gelesen
  („Ausgabe vom 29. August 2026, KW 32–35“) und beim Preis genannt. Zeilen mit abweichender Wochenzahl (verrutschte Spalten) werden verworfen.
- **Stolpern:** **Produktbezeichnungen wechseln je Ausgabe** („Äpfel“/„Apfel“, „Tomaten“/„Paradeiser“, „Marille“/„Marillen“) → Abgleich tolerant (Umlaute, Singular/Plural, Synonyme).
  Je Herkunft zählt die letzte Woche **mit** Meldung. Preisvergleich nutzt das Mittel aus „von“ und „bis“ einheitlich (sonst künstliche Sprünge). Deckt vor allem Importware ab; nicht jede Sorte steht in jeder Ausgabe.
- **Verwendung:** Referenz + Preisvolatilität (Wochenmittel-Änderung der zwei letzten gemeldeten Wochen) + Preissprung-Regel im Anomalie-Scan. Nicht im Score (Rohpreise ≠ geglättete Jahresvergleichswerte).

## 19. Statistik Austria Open Data

- **Adresse:** `https://data.statistik.gv.at/data/` – CSV-Dateien `OGD_vpi25c18_VPI_2025COICOP18_1.csv` (Verbraucherpreisindex, Basis 2025, COICOP-2018-Gruppen 01161–01175)
  und `OGD_pregpi004_GHPI_25_1.csv` (Großhandelspreisindex CPA 46.311 Obst, Gemüse, Kartoffeln). Metadaten: `https://data.statistik.gv.at/web/meta.jsp?dataset=…`.
- **Format:** CSV, Semikolon, Dezimalkomma. Aktuell VPI bis 2026-08, GHPI bis 2026-09.
- **Rolle:** Referenz (Gruppenindex je Sorte, fachliche Zuordnung wird mit Gruppennamen angezeigt). Perioden älter als 4 Monate werden nicht angezeigt.
- **Katalog-Prüfung (wichtig, spart Suchzeit):** Der gesamte Katalog enthält **keine Agrardaten** (Ernte, Versorgungsbilanz); Außenhandel nach Warenposition nur als **Jahreswerte bis 2024**. Darum Eurostat Comext für Importe.
- **Nicht im Score:** Gruppenindizes schwanken stärker (Beeren +23 % z. Vorjahr, Kartoffeln −6,1 %) und würden Sorten wegen sinkender Preise höher bewerten.

## 20. NOAA ONI – ENSO

- **Adresse:** `https://www.cpc.ncep.noaa.gov/data/indices/oni.ascii.txt` (Textdatei mit festen Spalten: Saison, Jahr, Total, Anomalie).
- **Logik:** 3-Monats-Mittel; El Niño ab +0,5, La Niña ab −0,5; Stufen schwach/moderat/stark/sehr stark ab 0,5/1,0/1,5/2,0. Stand Oktober 2026: sehr starker El Niño (+2,16, Jul–Sep 2026).
- **Verwendung:** Klima-Hinweis bei Herkunftsländern, die bei El Niño typischerweise betroffen sind (Peru, Ecuador, Brasilien, Kolumbien, Südafrika, Costa Rica). Die Zuordnung ist
  klimatologisches Allgemeinwissen, im UI so gekennzeichnet. Kein Score.

## 21. IMF PortWatch – Seewege-Engstellen

- **Adresse:** ArcGIS-FeatureServer `https://services9.arcgis.com/weJ1QsnbMYJlCHdG/ArcGIS/rest/services/Daily_Chokepoints_Data/FeatureServer/0/query` (Info: `https://portwatch.imf.org/`).
- **Stolpern:** Das Feld `date` ist ein **String `YYYY-MM-DD`**, kein Epoch-Wert (wir hatten es zuerst als Epoch geparst). Abfrage seitenweise (400 Tage).
- **Logik:** 8 Engstellen (Suez, Bab-el-Mandeb, Hormus, Panama, Gibraltar, Bosporus, Kap der Guten Hoffnung, Dover). 7-Tage-Schnitt der Durchfahrten gegen die 28 Tage davor und gegen den Vorjahreszeitraum;
  „auffällig“ bei ≥ 20 % bzw. ≥ 50 % Abweichung. Daten stammen aus Satelliten-AIS (**Schätzung**, keine Zolldaten), ca. 1 Woche Verzug.
  Stand Oktober 2026: Hormus rund 95 % unter Vorjahr.

## 22. Wetterausblick „Letzte 7 Tage + 3 Wochen“ (Morgenlage)

- **36 Rasterpunkte** in Europa/Herkunftsregionen (`daten/wetterausblick_punkte.json`). Je Punkt Wochenwerte: Höchsttemperatur Ø, Abweichung zum Klima, Niederschlag mm / % des Üblichen, Frostnächte, Hitzetage ≥ 32 °C, stärkster Tagesniederschlag.
- **Letzte 7 Tage + Woche 1–2:** AIFS (`…/v1/forecast?…&models=ecmwf_aifs025_single&past_days=7&forecast_days=14`; die vergangenen Tage sind Modellanalyse, keine Stationsmessung).
  **Woche 3:** EC46-Ensemble – **Mittel aller `*_memberNN`-Spalten selbst bilden** (das ausgelieferte `precipitation_sum` ist der Median der Mitglieder und liegt bei vielen trockenen Läufen nahe 0, würde also verzerren). Woche 3 nur als Trend.
- **Klima (Vergleichsbasis):** Open-Meteo Archiv `https://archive-api.open-meteo.com/v1/archive`, Mittel 2016–2025 je Kalendertag am Punkt, ±3 Tage geglättet.
  **Archiv-Limits:** Anfragen werden nach Gewicht (Punkte × Tage) gedrosselt (HTTP 429, Minutenlimit) → **ein Jahr je Anfrage**, höchstens 4 Jahre je Lauf, Rest über Folgetermin; Teilergebnisse speichern.
  Das Klimanormal wird nur alle ~60 Tage neu berechnet.
- **Mehrere Punkte je Anfrage** liefern eine **Liste** (kein Einzelobjekt). Niederschlag in % nur, wenn der Normalwert ≥ 5 mm ist (sonst „normal“). Bei < 80 % Punktabdeckung bleibt der letzte vollständige Stand.

## 23. Kuratierte Referenzen (kein automatischer Abruf)

- **ASFINAG SRTI** (Verkehrsdaten, `https://www.opendata.asfinag.at`): Registrierung nötig, im Altsystem nicht angebunden → Referenz „Transit“ (`daten/transit_referenz.json`).
- **BMF Regulatorik** (USt-Sätze Lebensmittel, `https://www.bmf.gv.at`): manuell gepflegt (`daten/regulatorik_referenz.json`).
- **Redaktionelle Referenzen:** Länderrisiko (`daten/laenderrisiko_referenz.json`, keine Zahl aus lizenziertem Index, klar als redaktionell gekennzeichnet), Arbeitskräfteintensität, Lieferkonzentration,
  Alternativen, Lieferanten, Speditionen. Diese Inhalte sind **Redaktion, keine Messung** und müssen als solche gekennzeichnet bleiben.

## 24. Anthropic Claude API (KI-Funktionen)

- **Adresse:** `https://api.anthropic.com/v1/messages` (Header `x-api-key`, `anthropic-version: 2023-06-01`). Key kostenpflichtig, im Altsystem je Funktion hinterlegbar (Fallback: Key einer anderen Funktion).
- **Funktionen:** KI-Herleitung (8 Sorten, 06:00), 8-Wochen-Ausblick (06:15, Mindestabstand 3 Tage), Aktuelle Meldungen mit Web-Suche (06:30, 7-Tage-Archiv), Morgenlage (07:30, Web-Suche).
- **Belegpflicht (technisch erzwungen):** Antwort nur über ein festes Funktionsformat; jede Aussage nennt Feldname + Wert (wird gegen die gesendeten Daten geprüft) **oder** eine URL, die tatsächlich unter den Suchtreffern des Laufs war
  (Abgleich gegen die von der API zurückgegebenen Treffer). Unbelegtes wird verworfen; zu alte Meldungen und Maßnahmen ohne Bezug fallen weg. Fehlt die Recherche, zeigt die Seite die **Lücke**.
- **Technische Eigenheiten (teuer erkundet, siehe `06`):** erzwungener `tool_choice` wird von Opus 5.5/Sonnet 5.5/Fable/Mythos abgelehnt → `auto` + ausdrückliche Anweisung; `pause_turn` bis zu 4× fortsetzen;
  Web-Suche `web_search_20260209`; adaptives Denken zählt zu `max_tokens` (mind. 12.000); Effort „medium“; HTTP-5xx mit Wiederholung (5 s, 10 s), 4xx nie.
- **Kosten:** Verbrauch je Lauf wird aus den gemeldeten Tokens/Suchen protokolliert (60 Tage), nie geschätzt. Standardmodell Sonnet 5.5.

## 25. Natural Earth – Kartengeometrie

- Vereinfachte Länderpolygone (Europa und Welt) als JSON im Plugin (`assets/morgenlage-karten.json`, auch in `referenz/`). Die Projektion (`proj = [L0, B1, sx, sy]`) und Ländernamen liegen in der Datei.
  Quelle: Natural Earth (gemeinfrei).
