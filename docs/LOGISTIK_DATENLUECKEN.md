# Logistik – fehlende Daten: wo es sie gibt und wie die Wettbewerber es lösen (Stand 09.12.2026)

Zweck: Für jede Lücke im LogisticsRadar prüfen, **wo es Daten gibt** (frei, mit Registrierung, kostenpflichtig), **wie die Wettbewerber es lösen** und **was wir empfehlen**.
Legende: **✔ getestet** (Abruf aus unserer Umgebung geklappt) · **◐ gefunden, nicht getestet** · **✖ nicht frei / nicht gefunden**.
Aussagen zu Wettbewerbern sind **Eigenaussagen der Anbieter bzw. Fachpresse** aus der Websuche; ich habe sie nicht unabhängig geprüft.

## Wie die Wettbewerber an ihre Daten kommen (Muster)
| Muster | Beispiele (laut Darstellung) | Heißt für uns |
|---|---|---|
| **Anbindung an Spediteure und Fahrzeuge** (API, EDI, Telematik, Fahrer-Handy) | project44: Updates von Carriern per API/EDI/CSV, nach eigener Aussage über 600 Telematik-/ELD-Anbindungen; FourKites: laut einem Konkurrenzartikel eher App-Ortung | braucht Verträge mit Spediteuren und Einführungsprojekte – **für ein Selbstbedienungs-Radar nicht der Weg** |
| **Transaktions- und Vertragsdaten von Kunden** (anonymisiert) | Xeneta: Raten direkt aus den Verträgen von Verladern und Spediteuren, nie von Reedereien; Upply: Daten von Verladern/Spediteuren, anonymisiert, wöchentlicher Preis; TAC Index: Transaktionsdaten von Luftfracht-Spediteuren, veröffentlicht über die Baltic Exchange | **Frachtraten gibt es nur so** – eigener Aufbau braucht viele Kunden (später denkbar: Kunden melden freiwillig ihre Raten) |
| **Eigenes Satelliten-/AIS-Netz** | Windward, MarineTraffic, Kpler (nicht in dieser Recherche geprüft) | teuer; wir nutzen die offenen Hafen- und Engstellen-Daten des IWF |
| **Offene amtliche Daten zusammenführen** | Risiko-Plattformen wie Everstream/Resilinc kombinieren Ereignisse mit Lieferantennetz (Eigenaussage) | **unser Weg** – plus ehrliche Datenlücken |

## Lücke für Lücke
### 1. Schiene – Störungen und Streckensperren
| Quelle | Status | Bemerkung |
|---|---|---|
| **SBB „Zugverkehrsinformationen“** (data.sbb.ch, JSON, offen, Quelle nennen) | ✔ abrufbar, **aber veraltet**: neueste Meldung vom 17.11.2026 (3 Wochen alt) | Schweiz, vor allem Personenverkehr auf dem gemeinsamen Netz. **Nur nutzbar, wenn der Feed wieder aktuell läuft** – bei SBB nachfragen |
| DB InfraGO | ✖ im DB-API-Marktplatz nur Bahnhofsdaten (OpenStation); Störungsdaten nicht offen gefunden | Mobilithek-Katalog prüfen/erfragen |
| ÖBB | ✖ keine offene Störungs-/Sperrenschnittstelle gefunden | ÖBB-Open-Data-Stelle anfragen |
| RailNetEurope (TIS, TCR-Tool) | ✖ nur Mitglieder bzw. gebührenpflichtig | – |
| Eurostat Schienengüterverkehr | ✔ nur jährlich | Kontext |
**Wettbewerber:** Sendungsverfolgung über Bahnbetreiber-Schnittstellen (nicht geprüft). **Empfehlung:** Schiene bleibt vorerst Datenlücke; Signal über **Wetterwarnungen (Sturm, Hitze, Schnee)** und **Nachrichten mit Beleg** (Streiks, Sperren); SBB-Feed aufnehmen, sobald er aktuell ist; DB/ÖBB freundlich anfragen (kostenlos).

### 2. Luft
| Quelle | Status | Bemerkung |
|---|---|---|
| **aviationweather.gov – METAR/TAF** (Flughafenwetter, US-Behörde, frei) | ✔ getestet **und seit 09.12.2026 eingebaut** (Methodik 1.2.0, 10 Frachtdrehkreuze) (08.12.2026 23:20: Frankfurt EDDF Sicht eingeschränkt, Amsterdam EHAM Nebel/„LIFR“, Wien LOWW „VFR“, Zürich LSZH eingeschränkt) | **echtes Betriebssignal**: Sicht, Wolkenuntergrenze, Wind, Gewitter, Flugkategorie je **Frachtdrehkreuz**. Neue Dimension „Wetter an Drehkreuzen“ |
| Eurostat Luftfracht (`avia_gooc`) | ✔ monatlich, ca. 3 Monate Verzug | Kontext |
| IATA Air Cargo Market Analysis | ◐ frei lesbar (monatlich), keine Schnittstelle | über Nachrichten/Verweis |
| EUROCONTROL | ✖ Netzbericht als PDF; Rohdaten nur für Forschung nach Anmeldung, **Weitergabe verboten** | nicht für den Betrieb |
| OpenSky (Live-Flugdaten) | ✖ frei **nur nicht-kommerziell**; kommerziell auf Anfrage | nicht verwenden ohne Lizenz |
| Luftfrachtraten (TAC Index/Baltic Air Freight Index) | ✖ kostenpflichtig (Lizenz der Baltic Exchange) | Datenlücke |
**Wettbewerber:** TAC Index/WorldACD aus Transaktionsdaten von Spediteuren; Kapazitätsdaten von Datenanbietern (nicht geprüft). **Empfehlung:** METAR-Dimension bauen (**Luft bekommt damit erstmals eine echte Lage**), Eurostat als Kontext, Rest Datenlücke.

### 3. Frachtraten (Straße, Container, Luft)
| Quelle | Status | Bemerkung |
|---|---|---|
| FBX (Freightos/Baltic) | ✖ Daten-API kostenpflichtig (Einstieg ca. 119 $/Monat laut Preisseite), Weitergabe lizenzgebunden | – |
| Drewry WCI, SCFI, Xeneta, Upply/Ti/IRU (Straße), TAC | ✖ kostenpflichtig bzw. eingeschränkt | – |
| **Eigene Quelle: Kundenmeldungen** | ◐ Idee | Kunden tragen freiwillig ihre Raten ein; ab genügend Teilnehmern anonymisierter Marktwert (wie Xeneta/Upply im Kleinen). Datenschutz und Mindestanzahl nötig |
**Empfehlung:** vorerst „Datenlücke“. Entscheidung des Auftraggebers: **Lizenz (ja/nein/später)** oder später das Kundenmelde-Modell.

### 4. Straße Österreich und Schweiz
| Quelle | Status | Bemerkung |
|---|---|---|
| **ASFINAG** (DATEX II: Verkehrslage, Baustellen, Maut) | ◐ Abo über content.asfinag.at, **Registrierung nötig** | der EU-Standard für nationale Zugangspunkte (SRTI) |
| **opentransportdata.swiss / ASTRA** | ◐ Seite erreichbar; API-Schlüssel kostenlos; Straßenmeldungen noch nicht gefunden | Umfang prüfen |
| Destatis Lkw-Maut-Fahrleistungsindex | ◐ GENESIS 42191-0001, monatlich | Konjunkturindikator Deutschland |
**Wettbewerber:** nutzen dieselben nationalen Zugangspunkte oder Telematik. **Empfehlung:** Registrierungen durch den Auftraggeber (kostenlos), danach Schritt 3.

### 5. Alpenübergänge (Brenner, Kufstein) und Fahrverbote
| Quelle | Status | Bemerkung |
|---|---|---|
| Blockabfertigung Tirol | ✖ Termine vom Land Tirol als Meldung/Kalender, keine Schnittstelle (data.gv.at: nichts gefunden) | **redaktioneller Kalender** mit Quelle und Stand |
| Fahrverbote (Sonn-/Feiertage, Ferienreiseverordnung, Nachtfahrverbot Tirol) | ✖ gesetzliche Kalender | als **redaktionelle Stammdaten** pflegen (versioniert) |
| Autobahn GmbH (A93/A8/A99 bis Grenze) | ✔ haben wir | Sperrungen Zulauf |
**Empfehlung:** Schritt 3, mit ausdrücklichem Hinweis „redaktionell gepflegt, Stand …“, nie als Live-Wert.

### 6. Grenzwartezeiten
| Quelle | Status | Bemerkung |
|---|---|---|
| frei | ✖ keine freie strukturierte Quelle gefunden | – |
**Wettbewerber:** leiten Wartezeiten aus Fahrzeug-Ortungsdaten (Telematik) ab – für uns nicht machbar. **Empfehlung:** Datenlücke; Staumeldungen an Grenzübergängen kommen indirekt über die Verkehrsmeldungen der Autobahn GmbH/ASFINAG.

### 7. Hafenüberlastung (Wartezeiten, Liegezeiten)
| Quelle | Status | Bemerkung |
|---|---|---|
| IMF PortWatch Häfen | ✔ haben wir (Anläufe, Volumen) | keine Liegezeiten |
| NY Fed GSCPI | ✔ Datei erreichbar (altes Excel-Format) | globaler Druckindex, monatlich |
| Kiel Trade Indicator | ◐ Seite vorhanden, Rohdaten-Download unklar | Welthandel, 2× monatlich |
| AIS-Überlastungsdaten (MarineTraffic, Kpler, Windward) | ✖ kostenpflichtig | – |
**Empfehlung:** GSCPI als Zusatz-Dimension „Lieferketten-Druck“ in Schritt 4; Kiel-Indikator bei Zeitreihen-Download prüfen.

### 8. Binnenschifffahrt: Schleusen- und Sperrmeldungen
| Quelle | Status | Bemerkung |
|---|---|---|
| ELWIS „Nachrichten für die Binnenschifffahrt“ (Deutschland), DoRIS/via donau (Donau, Österreich) | ✖ **Webseiten erreichbar, aber keine offene Schnittstelle gefunden** (Suche und Test am 09.12.2026) | amtliche Meldungen zu Schleusen, Sperrungen, Fahrwasser würden die Pegel ideal ergänzen. **Bei WSV und via donau nach einer maschinenlesbaren Schnittstelle fragen** (Auftraggeber) |
**Empfehlung:** als nächstes prüfen (kostenlos, amtlich).

## Zusammenfassung und Vorschlag
1. **Erledigt:** METAR-Wetter an Frachtdrehkreuzen → **Luft hat eine echte Lage** (Methodik 1.2.0).
2. **Als Nächstes prüfen:** SBB-Feed (Schiene Schweiz, sobald aktuell), Destatis Lkw-Maut-Index (Registrierung); ELWIS/DoRIS: keine offene Schnittstelle gefunden, bei WSV/via donau anfragen.
3. **Registrierung durch den Auftraggeber:** ASFINAG, opentransportdata.swiss, ggf. Mobilithek.
4. **Redaktionell (mit Quelle und Stand):** Blockabfertigung Tirol, Fahrverbote.
5. **Nicht frei – Entscheidung nötig:** Frachtraten (Lizenz oder später Kundenmelde-Modell), Grenzwartezeiten bleiben Datenlücke.
