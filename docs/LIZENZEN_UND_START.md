# Lizenzen und Start – was vor dem Livebetrieb geklärt sein muss (Stand 10.12.2026)

Quelle der Angaben: `config/freshradar.php` (jede Datenquelle trägt dort ihren Lizenzhinweis). Alles unten ist **kein Rechtsrat**; es sagt, was die Quellen selbst schreiben.

## A. Entscheidungen und Aktionen bei Ihnen (zuerst)
| # | Was | Warum | Wo |
|---|---|---|---|
| 1 | **Open-Meteo-Key** (kommerzieller Plan) eintragen | ohne Key läuft nur der nicht-kommerzielle Zugang; Livebetrieb braucht den Plan | Admin → Datenquellen → Zugang eintragen |
| 2 | **EU-Sanktionsliste: Zugangswert** eintragen | sonst „Datenlücke“ bei Sanktionen im Lieferanten-Radar | Admin → Datenquellen → Zugang eintragen (Wert steht im Download-Link der EU-Beschreibung) |
| 3 | **Auswärtiges Amt** anfragen | Reisehinweise: Open Data, aber keine formale Lizenz; Bedingungen: Herkunft nennen, unverändert übernehmen | diplo.de/kontakt, Anwendung nennen |
| 4 | **ASFINAG registrieren** | Straße Österreich (Logistik Schritt 3) | content.asfinag.at (persönlicher Link) |
| 5 | **opentransportdata.swiss registrieren** | Straße/Bahn Schweiz (Logistik Schritt 3), kostenloser API-Schlüssel | opentransportdata.swiss |
| 6 | **Frachtraten**: Lizenz ja/nein? | Straße, Container, Luft sind nicht frei; bis dahin Datenlücke | Entscheidung |
| 7 | **WSV / via donau** und **SBB** anfragen | Binnenschiff-Meldungen (NtS) bzw. veralteter Bahn-Feed | E-Mail an die Stellen |

## B. Rechtliches und Betrieb vor dem Start
| # | Was | Stand |
|---|---|---|
| 8 | **Impressum** (checkall.at) | offen – Angaben zur Firma nötig |
| 9 | **Datenschutzerklärung** | offen – Angaben zur Firma nötig (Hosting World4You, Mailversand, KI-Dienst Anthropic) |
| 10 | **Uptime-Monitor** mit E-Mail (z. B. gegen den Watchdog-Endpunkt) | offen – Konto beim Monitor-Anbieter |
| 11 | **Datenbank-Backup** läuft täglich | eingerichtet (Workflow `freshradar-backup`) – Wiederherstellung einmal testen |
| 12 | **Wochenbriefing-Versand** | freigegeben; Admins aktiv, Kunden aktivieren selbst |
| 13 | **Preismodell** | siehe `docs/PREISMODELL.md` – Entscheidung offen |

## C. Datenquellen und ihre Bedingungen (aus der Konfiguration)
**Frei mit Quellenangabe (CC BY / Behördendaten) – Quelle steht im Fuß der Seiten bzw. im Export:**
Eurostat (Comext, HICP, Agrar, Energie), Statistik Austria (VPI, GHPI, Außenhandel – CC BY 4.0), Energy-Charts/Fraunhofer ISE (CC BY 4.0, kommerziell erlaubt), Weltbank (Pink Sheet, WGI – CC BY 4.0), EZB-Referenzkurse, MET Norway (NLOD 2.0 / CC BY 4.0), GDACS, RASFF, NOAA ENSO, JRC MARS, GeoSphere Austria, Copernicus EDO, DG AGRI.

**„Nutzungsbedingungen vor dem kommerziellen Betrieb bestätigen“ (Quelle sagt es selbst) – bitte bei Gelegenheit prüfen:**
awattar (Strompreis AT), BLE Marktpreisbericht, IMF-Daten über FRED (Banane, Energie, Gegenprüfung), Schweizer Zoll (BAZG), EU Oil Bulletin, IMF PortWatch (Häfen/Engstellen), PEGELONLINE (WSV), Autobahn GmbH API, NOAA Aviation Weather (METAR), MeteoAlarm, AMA Marktbericht, EU-Sanktionsliste.

**Mit Zugang/Schlüssel:** EPPO (kostenloser Key), ASFINAG (persönlicher Link), Open-Meteo (kommerzieller Key), EU-Sanktionsliste (Zugangswert), Anthropic (KI, kostenpflichtig nach Verbrauch; Tagesbudget 10 €).

**Neu, bitte bestätigen (11.12.):** (1) **Deutscher Wetterdienst** (Wetterwarnungen Deutschland): Nutzungsbedingungen des DWD nicht von mir geprüft – Quellenangabe steht im Seitenfuß. (2) **GDELT** (Nachrichten-Hinweise je Land): laut about.html frei auch kommerziell mit Nennung/Link des GDELT-Projekts; ob das auch für die DOC-API-Ausgabe gilt, ist nicht ausdrücklich belegt. Abfrage nur mit Ländernamen. Quelle filtert nicht nach Ereignisort; Treffer sind ungeprüfte Schlagzeilen ohne Einfluss auf die Lage – Qualität erst beurteilbar, wenn Lieferanten eingetragen sind.

**Neu (12.12.):** **Eurostat Comext** (Einfuhr Blumen/Pflanzen, Codes 0601–0603) und **Erzeugerpreise Düngemittel**: frei nutzbar mit Quellenangabe (CC BY 4.0); Österreich-Handelsdaten dürfen in 8-stelliger Gliederung nicht verkauft werden – wir nutzen nur 4-stellige Codes. Bitte bestätigen.

## D. Was nicht frei verfügbar ist (bewusst Datenlücke)
Frachtraten (Straße/Container/Luft), Schiene (DB/ÖBB/SBB Störungen), Grenzwartezeiten, Fahrverbote, Konfliktdaten (ACLED u. a.), Firmenbonität/Insolvenz, Stahl-/Zellstoff-/Schrottpreise, CO₂-Tagespreis, Blockabfertigung Tirol (redaktionell).
