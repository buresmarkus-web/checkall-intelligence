# EnergyRadar – Konzept (Stand 07.12.2026, noch nichts gebaut)

Ziel dieses Dokuments: klären, **was** das EnergyRadar ist, **welche Daten** wir schon haben oder frei bekommen, **wo eine Anmeldung nötig ist**, **wie die Methodik** aussieht und **in welchen Schritten** gebaut wird. Gebaut wird erst nach Freigabe (YAGNI-Regel im CLAUDE.md).

## 1. Was ist das EnergyRadar?

**Kurz:** Ein Radar für Unternehmen in Österreich, das je Energieträger zeigt, **wie angespannt Preis und Versorgung gerade sind** und **was jetzt zu tun ist** – mit denselben Grundsätzen wie das FreshRadar (Quelle und Stand, Datenlücke statt Ersatzwert, KI nur mit Beleg, versionierte Methodik).

**Für wen?** Einkauf/Energiemanagement (Preis, Absicherung), Betrieb/Disposition (Versorgungssicherheit, Verbrauchsspitzen), Controlling/Nachhaltigkeit (CO₂-Kosten). Dieselbe Rollen-Logik wie im FreshRadar.

**Was gehört dazu – was nicht?**

| Thema | Gehört dazu? | Rolle im Radar |
|---|---|---|
| **Strom** | Ja, Kern | Preis (Day-Ahead), Netzlage, Erzeugungsmix, Import/Export |
| **Erdgas** | Ja, Kern | Preis, Speicherfüllstand, Bezugsquellen, Heizen/Industrie |
| **Öl & Treibstoffe** (Diesel, Heizöl) | Ja | Brent, Dieselpreis AT (haben wir schon), Seewege (Hormus, Suez) |
| **Wasserkraft** | Ja | in Österreich der größte Teil der heimischen Stromerzeugung (in der letzten abgerufenen Stunde über die Hälfte): Laufwasser, Speicher, Pumpspeicher; Wasserstand/Dürre |
| **Wind & Photovoltaik** | Ja | Einspeisung, Prognose, „Dunkelflaute“-Risiko |
| **Biomasse, Geothermie, Abfall (Alternative)** | Ja, klein | Erzeugung und installierte Leistung; Wasserstoff nur, wenn beauftragt (keine freien Marktdaten) |
| **Kohle** | Als Kontext | Österreich verstromt keine Kohle mehr, aber Preissetzung am Strommarkt und Industrie (Stahl) |
| **Atom** | Als Kontext | Kein AKW in Österreich, aber Importstrom aus Nachbarländern: Uranpreis, Ausfälle in Nachbarländern |
| **CO₂** | Ja, aber als **Kostentreiber**, nicht als Energieträger | wirkt auf Strom-/Gaspreis und auf Unternehmenskosten (EU-Zertifikate, nationaler CO₂-Preis) |

**Abgrenzung:** Rohstoffe außer Energie → CommodityRadar; Transportnetz/Häfen → LogisticsRadar. Gemeinsam genutzte Quellen (Seewege, Ereignisse, Wetterwarnungen) werden wiederverwendet, nicht doppelt angelegt.

## 2. Daten: was wir schon haben

| Vorhanden | Nutzen fürs EnergyRadar |
|---|---|
| Strompreis AT (aWATTar, Day-Ahead) | Preisniveau, Vorschau gegen 7 Tage |
| Dieselpreis AT (EU Oil Bulletin, wöchentlich) | Treibstoffkosten |
| IMF PortWatch (Seewege-Engstellen) | Hormus/Suez/Bab-el-Mandeb: Öl- und LNG-Wege |
| MeteoAlarm / GeoSphere Wetterwarnungen | Sturm, Kälte, Hitze (Verbrauch und Erzeugung) |
| GDACS Ereignisse | Katastrophen mit Wirkung auf Energieinfrastruktur |
| ENSO (Klima-Treiber) | Wetterneigung (Wasserkraft, Heizbedarf) |
| Open-Meteo (Wetterkarte) | enthält auch Wind und Sonneneinstrahlung → Prognose Erzeugungspotenzial (Lizenzfrage offen, siehe unten) |
| Eurostat HICP | Teilindizes Strom/Gas/Heizöl/Kraftstoffe wären mit gleichem Abruf möglich |
| Aufbau: Abrufe, Datenlücken, Zugänge im Admin, KI mit Beleg, Export, Radar-Auswahl je Benutzer | wird 1:1 wiederverwendet |

## 3. Daten: neu und **ohne** Anmeldung machbar (geprüft am 07.12.2026)

| Quelle | Inhalt | Getestet | Lizenz/Hinweis |
|---|---|---|---|
| **Energy-Charts (Fraunhofer ISE)** | AT: Strompreis Day-Ahead (Viertelstunden), Erzeugung nach Art (Laufwasser, Speicher, Pumpspeicher, Wind, Solar, Gas, Biomasse …), Last und Residuallast, Anteil Erneuerbare, grenzüberschreitender Handel, Prognose Erneuerbare, installierte Leistung | **ja, ohne Schlüssel** | CC BY 4.0 (Quelle „Bundesnetzagentur / SMARD.de“, Namensnennung nötig) → kommerziell erlaubt |
| **FRED/IMF** | Brent täglich; Erdgas EU, Kohle (Australien), Uran jeweils **monatlich** mit ca. 1 Monat Verzug | ja (Abruf nacheinander, nicht gleichzeitig) | IMF-/EIA-Daten; Bedingungen vor Livebetrieb prüfen |
| **Eurostat** | Energie-Importe nach Herkunftsland (Gas, Öl, Kohle) → Herkunftskonzentration (HHI) wie bei Obst/Gemüse; Preise Haushalt/Industrie (halbjährlich) | ja (Schnittstelle antwortet) | offen, Quelle nennen |

Was die Daten **heute** zeigen (echte Abrufe, keine Annahmen):
- Strompreis AT Day-Ahead der letzten 7 Tage: Ø rund **373 €/MWh**, Spitze **über 1.000 €/MWh**, keine negativen Preise.
- Letzte Stunde: Wind 220 MW, Solar 0 MW, Wasser (Laufwasser + Speicher + Pumpspeicher) zusammen etwa 5,6 GW, Gas 3,1 GW bei 9,3 GW Last; Erneuerbaren-Anteil an der Last ca. 36 %.
- Brent ca. **98 $/Fass** (vor einem Monat ca. 107). Erdgas EU im Oktober **28,6 $/MMBtu** (Vorjahr 10,9), Kohle 159 $/t (Vorjahr 112), Uran 72,9 $/lb (Vorjahr 64).
→ Das Energieumfeld ist aktuell deutlich angespannt: genau der Fall, für den das Radar da ist.

## 4. Daten: neu, **mit Anmeldung** (das müssten Sie tun)

| Quelle | Inhalt | Was Sie tun müssen | Kosten |
|---|---|---|---|
| **GIE AGSI+ / ALSI** | Gasspeicher-Füllstand (AT, EU) und LNG-Terminals | Kostenloses Konto auf agsi.gie.eu anlegen, dort **API-Schlüssel** erzeugen; im Admin unter Datenquellen → „Zugang eintragen“ ablegen (Test ohne Schlüssel: Zugriff verweigert) | kostenlos, GIE als Quelle nennen |
| **ENTSO-E Transparency Platform** | Füllstand der Wasserspeicher, Kraftwerksausfälle (auch Atom in Nachbarländern), grenzüberschreitende Flüsse, Lastprognose, Day-Ahead aller Länder | Konto auf transparency.entsoe.eu anlegen, dann per E-Mail an den Support „RESTful API access“ beantragen → **Token**; im Admin eintragen (ohne Token: HTTP 401) | kostenlos, Quelle nennen |
| **CO₂-Preis (EU-Zertifikate)** | Tagespreis EUA | **Keine freie, sichere Tagesquelle gefunden** (EEX/ICE kostenpflichtig; Ember zeigt den Preis nur als Grafik). Entscheidung nötig: Datenlücke lassen, kostenpflichtigen Feed beschaffen oder wöchentlich von Hand eintragen | offen |
| **Erdgas-Börsenpreis (TTF/CEGH) täglich** | zeitnaher Gaspreis | gleiche Lage: frei nur monatlich (FRED); täglich meist kostenpflichtig | offen |

Wichtig für die Ehrlichkeit der Zahlen: Wo es keine freie Quelle gibt, steht **„Datenlücke“**, nie ein erfundener oder geschätzter Wert.

## 5. Methodik (Vorschlag, Version 1.0.0, eigene Konfiguration `config/energyradar_methodik.php`)

Grundstruktur wie FreshRadar, damit Anwender nichts Neues lernen und der Code wiederverwendet wird (reine Rechenfunktionen, versionierte Gewichte, CHANGELOG):

**Betrachtete Objekte:** Strom · Erdgas · Öl/Treibstoffe · Wasserkraft · Wind · Photovoltaik · Biomasse & Sonstige · Kohle (Kontext) · Atom (Kontext) · CO₂-Kosten (Kostentreiber).

**Lage (aktuelle Signale, 0–100)** – vier Dimensionen mit Obergrenzen:
1. **Preis & Volatilität:** Day-Ahead gegenüber Schnitt der letzten 7/30 Tage; Spitzen (z. B. > 2× Schnitt); negative Preise als Chance; Brent, Gas, Diesel (Anstieg zählt als Risiko, Rückgang als **Einkaufschance** – gleiche Regel wie im FreshRadar).
2. **Versorgung & Netz:** Residuallast im Verhältnis zur Last, Importabhängigkeit der aktuellen Stunde/Woche, Speicherfüllstand Gas gegenüber Sollpfad, Wasser (Speicher/Laufwasser gegenüber Jahreszeit), Kraftwerksausfälle.
3. **Erzeugungspotenzial (Wetter):** Wind- und Sonnenprognose 3–7 Tage in Kombination mit der Last (**Dunkelflaute** = wenig Wind und wenig Sonne bei hoher Last), Kältewelle (Verbrauch), Sturm/Dürre.
4. **Ereignisse & Geopolitik:** GDACS, Seewege für Öl und LNG (Hormus, Suez), später Nachrichtenhinweise (GDELT) nur mit Beleg.

**Anfälligkeit (dauerhaft, getrennt ausgewiesen):** Importquote je Energieträger, **Herkunftskonzentration** (HHI aus Eurostat-Importen), Pufferfähigkeit (Speicher), Anteil Erneuerbare/Wasserkraft, Brennstoffwechsel-Möglichkeit (kuratiert in Stammdaten).

**Wichtigkeit:** Anteil des Energieträgers am Energiemix und seine Bedeutung für typische Kunden (kuratiert, wie Marktgewicht im FreshRadar).

**Handlung:** Lage × Wichtigkeit, Anfälligkeit verstärkt vorhandene Signale (gleiche Matrix wie im FreshRadar). Dünne Datenbasis → „Unklar/Datenlage prüfen“, nie Entwarnung.

**Einfach halten:** Pro Energieträger eine Karte: Lage-Wert, Handlung, Treiber (1–2 Sätze), Datenlücken. Dazu zwei Sichten: **Heute** (Kennzahlen: Strompreis, Gasspeicher, Erneuerbaren-Anteil, Dunkelflaute-Risiko) und **Energieträger** (Liste/Detail).

**Dinge, die ich bewusst nicht in den Score nehme (am Anfang):** CO₂ (keine freie Tagesquelle), Kohle/Atom/Uran (nur Kontext, monatliche Daten), alles mit nur monatlichen Werten – zuerst beobachten, dann mit neuer Methodik-Version aufnehmen (gleiches Vorgehen wie beim Diesel).

## 5a. Ländersicht oder Europa? (Entscheidung 09.12.2026: beides, Ländersicht als Hauptsicht)
Energie ist **national bepreist, aber europaweit verbunden**. Deshalb zwei Ebenen:
- **Ländersicht (Hauptsicht, wie bei Obst & Gemüse):** eigene Preiszone und eigener Erzeugungsmix je Markt. Gemessen am 07./08.12.2026 (Energy-Charts): Strompreis Wochenschnitt AT 363, DE-LU 331, CH 300 €/MWh (Zonen AT, DE-LU, CH). Mix: **AT** Wasserkraft, Gas, Biomasse, Wind/Solar; **DE** Braun- und Steinkohle, Gas, Wind (21,5 GW onshore) – Last 77 GW; **CH** **Atom (3,0 GW)** und Wasserkraft – Atom ist hier eine heimische Quelle, kein bloßer Kontext. Wichtigkeit der Energieträger und Anfälligkeit sind je Markt unterschiedlich und stehen im Marktprofil.
- **Europaebene (gemeinsamer Kontext):** Gasspeicher EU, Brent, Kohle/Gas/Uran-Weltmarktpreise, EU-CO₂-Preis, Stromflüsse zwischen den Ländern (Importabhängigkeit), Seewege für Öl/LNG, Ereignisse. Diese Daten werden einmal geholt und in allen Märkten gezeigt.
- Technisch: gleiche Bausteine wie FreshRadar (Marktprofil mit `power.zone`, Markt je Beobachtung, Berechnung je Markt, Umschalter AT | DE | CH).

## 6. Bauplan in Schritten

1. **Schritt 1 (ohne Anmeldung):** Energy-Charts-Abruf (Preis, Erzeugung, Last, Import), FRED (Brent täglich; Gas/Kohle/Uran monatlich als Kontext), Eurostat-Importherkunft. Eigenes Modul `app/Modules/EnergyRadar`, Eintrag in der Radar-Registry auf „Beta“, Freischaltung nur über die neue Radar-Auswahl je Benutzer (zuerst nur Sie).
2. **Schritt 2:** Methodik 1.0.0 (Engine + Konfiguration + Tests), Heute-Seite, Energieträger-Seiten, Export wie bei Entscheidungen.
3. **Schritt 3 (nach Ihrer Anmeldung):** AGSI+ (Gasspeicher) und ENTSO-E (Wasserspeicher, Ausfälle).
4. **Schritt 4:** KI-Einschätzung je Gruppe mit Beleg (wie FreshRadar), CO₂/TTF je nach Entscheidung, Hydrologie (Pegel/Dürre), GDELT.

## 7. Offene Entscheidungen

1. Zielgruppe zuerst: Industrie/Gewerbe-Einkauf oder breiter?
2. Konten bei **GIE (AGSI+)** und **ENTSO-E** anlegen (kostenlos, wenige Minuten, ENTSO-E braucht zusätzlich eine Freischaltung per E-Mail)?
3. **CO₂ und tagesaktueller Gaspreis:** Datenlücke lassen, Feed kaufen oder von Hand pflegen?
4. Open-Meteo: kommerzielle Lizenz klären, bevor Wind/Sonne daraus in den Livebetrieb gehen (Energy-Charts liefert Prognosen für Erneuerbare ohne diese Frage).
5. Soll **Atom** nur als Kontext erscheinen (Empfehlung) oder gar nicht?
