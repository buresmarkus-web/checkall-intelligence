# LogisticsRadar (Logistik) – Konzept (Stand 09.12.2026, noch nichts gebaut)

Ziel: klären, **was** das Radar kann, **welche Daten** es sauber und frei gibt (Straße, Schiene, See, Binnenschiff, Luft, weiteres), **wie die Wettbewerber** aufgestellt sind, **wie wir uns abheben** und **in welchen Schritten** gebaut wird. Gebaut wird erst nach Freigabe. Alle Zahlen im Mockup sind Platzhalter („Beispieldarstellung“).

## 1. Was ist das LogisticsRadar?
Ein Radar für Unternehmen in Österreich, Deutschland und der Schweiz, das zeigt, **wie angespannt der Transport je Verkehrsträger ist** – und was das für die **eigenen Strecken** bedeutet. Wie bei „Meine Rohstoffe“ wählt der Kunde seine **„Meine Routen“** selbst (z. B. Hamburg → Wien per Lkw, Rotterdam → Linz per Binnenschiff, Shanghai → Rotterdam per Schiff); es braucht keine Schnittstelle zu seinem System.

**Verkehrsträger (Gruppen):** Straße (Lkw) · Schiene · See (Häfen, Engstellen) · Binnenschiff (Rhein, Donau) · Luft · dazu **Querschnitt**: Treibstoff, Wetter/Ereignisse, Alpenübergänge und Grenzen.

**Wenige Ebenen:** (1) Heute: Lage je Verkehrsträger, Karte mit Knoten (Häfen, Pegel, Pässe, Engstellen) und „Meine Routen“. (2) Verkehrsträger-Blatt: Kennzahlen mit Quelle und Stand, Verlauf, Datenlücken. (3) Meine Routen: je Strecke Lage, Handlung und Ausweichgedanke. Dazu wie bei den anderen Radaren: Maßnahmen, Alarme, Märkte im Vergleich, Export, KI (nur mit Beleg), Englisch.

**Lage (Methodik 1.0.0, reine Funktionen, versioniert):** je Verkehrsträger Dimensionen mit Punkten – **Störungen/Sperren**, **Auslastung/Stau** (Abweichung vom üblichen Niveau), **Kosten** (Treibstoff, Frachtindex nur wenn lizenziert), **Wetter/Ereignisse** (Warnungen, Niedrigwasser). Weniger als 2 Dimensionen mit Daten = „Unklar“ (nie Entwarnung). **Anfälligkeit** (z. B. Abhängigkeit von einem Alpenübergang oder einem Hafen) getrennt von der Lage. Handlung = Lage × Wichtigkeit (aus „Meine Routen“).

## 2. Daten – was geprüft ist und was nicht (geprüft am 09.12.2026)
Legende: **✔ getestet** (Abruf aus unserer Umgebung geklappt, Beispielwerte gelesen) · **◐ gefunden, nicht getestet** · **✖ nicht frei / nicht gefunden**.

### Straße (Lkw)
| Quelle | Inhalt | Status | Bemerkung |
|---|---|---|---|
| **Autobahn GmbH API** (Deutschland) | Baustellen, Sperrungen, Warnungen je Autobahn, Lkw-Parkplätze (Stellplätze) | ✔ ohne Anmeldung (Baustellen A8: 90 Einträge mit Ort/Zeitraum; Lkw-Parkplätze mit Stellplatzzahl) | Lizenz auf autobahn.api.bund.dev prüfen; Parkplatz-**Belegung live** laut Recherche nur über Mobilithek |
| **EU Oil Bulletin** (Diesel) | Dieselpreis je Land, wöchentlich | ✔ haben wir | Querschnitt Kosten |
| **ASFINAG** (Österreich) | DATEX II: Verkehrslage, Baustellen, Maut | ◐ Abo über content.asfinag.at; **Registrierung nötig** (Auftraggeber) | Quelle gibt es schon in unserer Liste (persönlicher Link) |
| **opentransportdata.swiss** (Schweiz) | Straßen-/Bahndaten | ◐ Seite erreichbar; **API-Schlüssel nötig** (kostenlos) | Umfang für Straße noch zu prüfen |
| **Destatis Lkw-Maut-Fahrleistungsindex** | Monatsindex der Lkw-Fahrleistung (Deutschland, auch Bundesländer, Tageswerte experimentell) | ◐ GENESIS-Tabelle 42191-0001; Zugang/Lizenz zu klären | Konjunkturindikator, ca. 15 Tage nach Monatsende |
| **Tirol Blockabfertigung** (Brenner, Kufstein) | Termine der Dosierung (Kalender) | ✖ keine Schnittstelle gefunden; Termine werden vom Land veröffentlicht | **redaktionell pflegen** (Stammdaten mit Quelle und Stand), nie als Live-Wert ausgeben |
| Grenzwartezeiten, Fahrverbote, Frachtraten Straße | – | ✖ nicht frei gefunden | **Datenlücke**; Frachtraten (z. B. Branchenbenchmarks) sind kostenpflichtig |

### Schiene
| Quelle | Inhalt | Status | Bemerkung |
|---|---|---|---|
| Eurostat Schienengüterverkehr | Tonnen/tkm je Land | ✔ (rail_go_typepas, **nur jährlich**) | Kontext, kein Lagesignal |
| DB / ÖBB / SBB Störungen und Streckensperren (Güter) | – | ✖ keine offene Schnittstelle gefunden (DB-Marktplatz: nur Bahnhofsdaten; RNE TCR/TIS nur für Mitglieder bzw. gebührenpflichtig) | **schwächster Bereich**: Lage nur über Wetter/Ereignisse und KI-Nachrichten mit Beleg (Streiks, Sperren); sonst Datenlücke |

### See
| Quelle | Inhalt | Status | Bemerkung |
|---|---|---|---|
| **IMF PortWatch – Häfen** | **täglich je Hafen**: Schiffsanläufe nach Typ (Container, Tanker, RoRo …), geschätztes Import-/Exportvolumen; rund 1.600 Häfen | ✔ (Rotterdam 04.12.2026: 89 Anläufe, Import 607.404, Export 415.300) | Schicht `Daily_Ports_Data`; Quellenangabe „IMF PortWatch / UN Global Platform“ |
| **IMF PortWatch – Engstellen** | Suez, Hormus, Bosporus … | ✔ haben wir | Lizenz wie oben |
| PortWatch Störungen (`portwatch_disruptions_database`) | Katalog von Störungen | ◐ Schicht vorhanden | Inhalt noch zu prüfen |
| **NY Fed GSCPI** | globaler Lieferketten-Druckindex, monatlich | ✔ Datei erreichbar (altes Excel-Format, braucht einen Excel-Leser) | Nutzungsbedingungen der Fed prüfen |
| Frachtraten Container (Drewry, FBX, SCFI) | – | ✖ nicht frei bzw. nur eingeschränkt (FBX: Daten-API kostenpflichtig, Weitergabe lizenzgebunden) | **Datenlücke**; optional später gegen Lizenz |
| Kiel Trade Indicator | Welthandel, 2× monatlich | ◐ Seite vorhanden, Rohdaten-Download unklar | später prüfen |

### Binnenschiff
| Quelle | Inhalt | Status | Bemerkung |
|---|---|---|---|
| **PEGELONLINE (WSV)** | Wasserstand je Pegel mit Einstufung (niedrig/normal/hoch) – **Rhein, Elbe … und auch die Donau** (28 Donau-Pegel, darunter österreichische wie Dürnstein, Korneuburg, Grein, Mauthausen) | ✔ (Kaub 08.12.2026: 76 cm, Einstufung „normal“; Passau/Donau 394 cm „niedrig“) | ohne Anmeldung; Nutzungsbedingungen der WSV prüfen; **sauberste Quelle des Radars** |

### Luft
| Quelle | Inhalt | Status | Bemerkung |
|---|---|---|---|
| **Eurostat Luftfracht** (`avia_gooc`) | Fracht und Post je Land, **monatlich**, Tonnen und Flüge | ✔ (Stand bis Juli 2026) | ca. 3 Monate Verzug: Kontext, kein Tagessignal |
| IATA Air Cargo Market Analysis | Monatsbericht (CTK, Kapazität) | ◐ frei lesbar als Bericht, **keine Schnittstelle** | nur über KI-Nachrichten mit Beleg oder redaktionell |
| EUROCONTROL | Netzbericht monatlich (PDF); Daten für Forschung nur nach Anmeldung, Weitergabe verboten | ✖ nicht für den Betrieb geeignet | nur Verweis |
| OpenSky (Flugdaten live) | Flugzeugpositionen | ✖ frei **nur nicht-kommerziell**; kommerziell auf Anfrage | nicht verwenden, außer gegen Lizenz |
| Luftfrachtraten (TAC Index u. a.) | – | ✖ kostenpflichtig | **Datenlücke** |

### Weitere
| Thema | Quelle | Status |
|---|---|---|
| Wetter und Ereignisse | MeteoAlarm, GDACS, Open-Meteo Europa (Karte) | ✔ haben wir |
| Treibstoff | EU Oil Bulletin | ✔ haben wir |
| Wasserstände als Wetter-/Dürre-Signal | PEGELONLINE (siehe Binnenschiff) | ✔ |
| Streiks, Sperren, Unfälle | KI-Nachrichten mit Beleg (haben wir als Mechanismus) | ✔ Mechanismus vorhanden |
| Lkw-Parkplätze live | Mobilithek (Konto nötig) | ◐ |
| Zoll-/Grenzdaten, Lagerkapazität, Kombinierter Verkehr | – | ✖ nicht frei gefunden |

**Ehrliches Fazit:** Gut und sauber: **See (Häfen, Engstellen), Binnenschiff (Pegel), Straße Deutschland, Treibstoff, Wetter/Ereignisse.** Mit Registrierung: Österreich (ASFINAG) und Schweiz. **Dünn:** Schiene und Luft (nur Kontext, Nachrichten, Datenlücken). **Nicht frei:** Frachtraten aller Verkehrsträger, Grenzwartezeiten.

## 3. Wettbewerber (Recherche 09.12.2026)
Quelle: Verzeichnisse und Vergleichsseiten aus der Websuche. **Eigenaussagen der Anbieter; Preise, Funktionstiefe und Kundenzahlen konnte ich nicht prüfen** (nur ein Verzeichnis nennt für Resilinc ab 1.400 $/Monat).

| Anbieter | Was sie laut Darstellung anbieten | Abgrenzung zu uns |
|---|---|---|
| project44, FourKites | Sendungsverfolgung in Echtzeit über Spediteure hinweg | brauchen Anbindung an Transportsysteme; wir zeigen die **Lage der Verkehrswege**, ohne Integration |
| Everstream, Resilinc, Interos | Risiko-Überwachung der Lieferkette (Lieferantennetz, Ereignisse) | Konzern-Software, englisch, Einführungsprojekt; wir: DACH, Selbstbedienung, ehrliche Datenlücken |
| Windward, MarineTraffic/Kpler | Schiffs- und Hafendaten (AIS) | See-fokussiert, kostenpflichtig; wir nutzen offene PortWatch-Daten |
| Freightos/Xeneta, Upply/Ti, Transporeon | Frachtraten und Marktindizes | Preisintelligenz (kostenpflichtig); **wir zeigen sie nur, wenn lizenziert, sonst Datenlücke** |
| Gratis: PortWatch, PEGELONLINE, Autobahn-App | Rohdaten bzw. Einzelanwendungen | keine Bewertung über Verkehrsträger hinweg, nicht auf die eigenen Strecken bezogen |

**Wo wir uns abheben können (Hypothese, mit Kunden zu prüfen):** (1) **Ein Radar über alle Verkehrsträger** mit einheitlicher, offener Methodik. (2) **„Meine Routen“** statt Integration. (3) **Datenlücke statt Ersatzwert** – gerade bei Schiene/Luft/Frachtraten. (4) DACH-Blick (Alpenübergänge, Rhein/Donau). (5) Belegte KI-Einschätzung.

## 4. Schritte
1. **Schritt 1 – tragfähiges Fundament (nur freie, getestete Quellen):** See (PortWatch Häfen + Engstellen), Binnenschiff (Pegel Rhein/Donau), Straße Deutschland (Autobahn-API), Treibstoff, Wetter/Ereignisse; Lage je Verkehrsträger; Seite „Heute“ mit Karte. Beta, wie die anderen Radare sichtbar für alle mit Haken.
2. **Schritt 2 – Meine Routen, Maßnahmen, Alarme, Märkte-Vergleich, Export, KI, Englisch** (wie bei Energie/Rohstoffe).
3. **Schritt 3 – Österreich und Schweiz:** ASFINAG und opentransportdata.swiss nach Registrierung; Brenner-Blockabfertigung als redaktioneller Kalender; Lkw-Maut-Index (Destatis).
4. **Schritt 4 – Schiene und Luft:** Eurostat-Kontext, KI-Nachrichten mit Beleg, GSCPI; Frachtraten nur gegen Lizenz (Entscheidung des Auftraggebers).

## 5. Was ich vom Auftraggeber brauche
- Freigabe von Konzept und Mockup (oder Änderungen).
- Registrierungen (kostenlos, später): ASFINAG DATEX II, opentransportdata.swiss, ggf. Destatis GENESIS, Mobilithek.
- Entscheidung: Frachtraten-Lizenzen (FBX/Drewry/Upply) – ja/nein/später.
- Lizenzen der freien Quellen vor dem Livebetrieb bestätigen (PortWatch, PEGELONLINE, Autobahn-API, NY Fed).
