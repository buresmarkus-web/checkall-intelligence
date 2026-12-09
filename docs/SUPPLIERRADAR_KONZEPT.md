# SupplierRadar (Lieferantenrisiken) und GlobalRadar (Geopolitik) – Konzept und Datenprüfung (Stand 09.12.2026, noch nichts gebaut)

Mockup: `docs/mockups/lieferanten-radar.html` (Beispieldarstellung, alle Werte Platzhalter).

## 1. Was ist das SupplierRadar?
Der Kunde trägt **seine Lieferanten** ein (Name, Land, optional Ort/Region, was geliefert wird, Wichtigkeit, Ersatz vorhanden ja/nein) – ohne Schnittstelle zu seinem System, wie bei „Meine Strecken“. Das Radar zeigt je Lieferant **die Lage seines Standorts** (Land und Region) und **was zu tun ist**. Es bewertet **Orte und Länder, nicht Firmen**: keine Bonität, keine Insolvenzprognose, keine Aussage über das einzelne Unternehmen.

Seiten (wenige Ebenen, Apple-Stil): **Heute** (Lage je Lieferant, Karte, „seit gestern“, ehrliche Liste „Was fehlt noch“) · **Meine Lieferanten** (anlegen, Wichtigkeit, Alarm ab Stufe, Verlauf) · **Länder** (Lage je Land mit Messwerten und Quelle) · **Szenario** („Was, wenn Land X ausfällt?“ – wie im Logistikradar) · Maßnahmen · KI (nur mit Beleg) · So wird bewertet. Dazu wie bei allen Radaren: Lage-Alarm, Wochenbriefing, Märkte-Vergleich, Export (PDF/CSV), Englisch.

**Lage je Lieferant** (reine Funktion, versionierte Methodik, Stufen wie überall: Stabil / Beobachten / Erhöht / Kritisch / **Unklar statt Entwarnung**; Handlung aus Lage × Wichtigkeit, Ersatz vorhanden senkt die Dringlichkeit eine Stufe – sichtbar begründet).
Dimensionen (Startvorschlag, Schwellen werden mit dem Verlauf geprüft):
1. **Naturereignisse und Wetter am Standort** (Erdbeben/Flut/Sturm/Waldbrand, amtliche Wetterwarnung) – GDACS, MeteoAlarm
2. **Sicherheit und Politik des Landes** (Reisewarnung des Auswärtigen Amts, Teil-/Reisewarnung; politische Stabilität)
3. **Sanktionen und Handelsbeschränkungen** (Land unter EU-/UN-Sanktionsregime – Hinweis, **keine** Compliance-Prüfung)
4. **Häfen und Seewege** für Lieferanten außerhalb Europas (Hafen-/Engstellenlage aus dem LogisticsRadar)
5. **Lebensmittel- und Produktwarnungen** zum Lieferland (RASFF, nur bei Lebensmitteln)
Dimensionen ohne Daten zählen nicht mit und sind als Datenlücke genannt; zu wenige Dimensionen = „Unklar“.

## 2. Daten – geprüft am 09.12.2026
Legende: ✔ getestet (Abruf aus unserer Umgebung geklappt) · ◐ gefunden, nicht getestet · ✖ nicht frei / nicht verwendbar.

| Quelle | Inhalt | Status | Bemerkung |
|---|---|---|---|
| **GDACS** | Naturereignisse weltweit mit Alarmstufe | ✔ haben wir | Quellenangabe |
| **MeteoAlarm** | amtliche Wetterwarnungen, 19 europäische Länder | ✔ haben wir | übrige Länder = „nicht abgedeckt“, nie „keine Warnung“ |
| **Auswärtiges Amt – Reise- und Sicherheitshinweise** (Open-Data-Schnittstelle) | je Land: Reisewarnung, Teilwarnung, Situationswarnung, Text; ~200 Länder | ✔ Abruf klappt (19 Länder mit Reisewarnung, 28 mit Teilwarnung) | **Bedingungen des Amts:** Herkunft klar erkennbar, Inhalte unverändert und aktuell übernehmen, keine Gewähr, Nutzung kann untersagt werden; **keine formale Lizenz gefunden** → vor Livebetrieb beim Amt anfragen (diplo.de/kontakt, Anwendung nennen) |
| **EU-Sanktionsliste** (FSF, konsolidiert) | Personen, Firmen, Länder-Regime | ✔ Abruf klappt (XML ~26 MB, Zugang über öffentlich dokumentiertes Token) | Nutzungsbedingungen der EU prüfen; **nicht** als Compliance-Screening anbieten (Haftung) |
| **UN-Sanktionsliste** (konsolidiert) | wie oben, UN | ✔ Abruf klappt (XML ~2 MB, ohne Anmeldung) | UN-Bedingungen prüfen |
| **OFAC SDN** (USA) | US-Sanktionsliste | ✔ Abruf klappt (CSV ~6 MB) | für DACH-Firmen nachrangig; nur als Hinweis, wenn Auftraggeber es will |
| **Weltbank – Worldwide Governance Indicators** | politische Stabilität, Rechtsstaat, Korruption je Land (Jahreswerte, CC BY 4.0) | ✔ Abruf klappt (z. B. politische Stabilität AT 0,59 · DE 0,20 · CN −0,07, Stand 2024) | Jahreswert, **kein Tagessignal**; gut für die dauerhafte Länder-Anfälligkeit |
| **RASFF** | Lebensmittel-/Futtermittelwarnungen je Herkunftsland | ✔ haben wir | nur Lebensmittel |
| **IMF PortWatch** (Häfen, Engstellen) | Hafen- und Seewege-Lage | ✔ haben wir | aus dem LogisticsRadar |
| INFORM Risk Index (EU-Kommission, JRC) | Länder-Risiko (Gefahren, Verwundbarkeit) | ◐ Datei-Adresse nicht gefunden, API lieferte nichts | zurückgestellt |
| UCDP (Konfliktdaten Uppsala) | Gewaltereignisse | ✖ aus unserer Umgebung nicht erreichbar (Proxy blockiert); Zugang ggf. mit Token | später prüfen |
| GDELT (Nachrichten-Ereignisse) | Weltnachrichten | ✖ aus unserer Umgebung nicht erreichbar | später prüfen |
| ACLED (Konflikte) | Konfliktereignisse | ✖ Registrierung nötig; kommerzielle Nutzung kostenpflichtig | Datenlücke |
| Bonität/Insolvenz (Creditreform, KSV1870, D&B), Finanzdaten | Firmenrisiko | ✖ kostenpflichtig | **bewusst nicht Teil** des Radars; Datenlücke, klar benannt |
| Cyber-/ESG-/Lieferketten-Mapping (Tier-n) | – | ✖ nicht frei | nicht im Umfang |

## 3. Wie lösen es die Wettbewerber?
Aus öffentlichen Beschreibungen (Aggregator-Seiten, nicht bei den Anbietern geprüft): **Interos** bewertet Lieferanten in sechs Bereichen (u. a. Cyber, Katastrophen, ESG, Beschränkungen, Geopolitik, Finanzen); **Resilinc** bietet mehrstufige Lieferketten-Karten, Ereignis-Alarme („EventWatch“) und Risiko-Scores; **Everstream** überwacht Lieferanten, Sendungen und Regionen rund um die Uhr mit KI. Gemeinsam: große Unternehmenslösungen mit **Firmendaten (Finanzen, Cyber, mehrere Stufen)** und Beraterbetrieb. **Unsere Abhebung:** einfach (Lieferanten selbst eintragen, kein Projekt), **ehrlich bei Lücken** („Datenlücke“ statt Ersatzwert), jede Zahl mit Quelle und Stand, DACH-Fokus, im selben Konto wie Logistik, Rohstoffe, Energie und Obst & Gemüse (z. B. „Lieferant in Land X – und der Hafen dort ist auffällig“). Wir verzichten bewusst auf Firmenbonität und Tier-n-Mapping.

## 4. Was sich aus den bestehenden Radaren wiederverwenden lässt
Länderstammdaten, GDACS-/MeteoAlarm-/RASFF-Collector, Hafen- und Engstellenlage, Engine-Muster (Dimensionen, Mindestzahl, Handlungsmatrix), „Meine Strecken“-Muster (Eintrag je Konto, Besitzprüfung), Lage-Alarm, Wochenbriefing, Export, KI-Gerüst (Beleg, Budget), Übersetzung, Szenario-Seite. **Neu zu bauen:** Collector für Reisewarnungen, Länder-Governance (Weltbank), Sanktions-Länderliste; Engine `SupplierEngine`; Tabelle `suppliers`; Seiten.

## 5. GlobalRadar (Geopolitik) – Einschätzung
Datenlage heute **dünn**: frei und belastbar sind Reisewarnungen (AA), Sanktionsregime (EU/UN), Governance-Indikatoren (Weltbank, jährlich) und die Seewege-Lage. Gute Konfliktdaten (ACLED, ggf. UCDP/GDELT) sind registrierungs- bzw. kostenpflichtig oder aus unserer Umgebung nicht erreichbar. **Empfehlung:** kein eigenes Radar, sondern die **Länderseite im SupplierRadar** („Länder“) – das deckt den Nutzen ab. Ein eigenes GlobalRadar erst, wenn Konfliktdaten lizenziert sind.

## 6. Entscheidungen des Auftraggebers
1. **Namensabgleich mit Sanktionslisten** (Lieferantenname gegen EU/UN-Liste)? Nützlich, aber **Haftungsrisiko** bei Fehltreffern/Nichttreffern. Empfehlung: **nur Länderebene** (Land unter Sanktionsregime ja/nein) und im Text „kein Compliance-Screening“.
2. **Reisewarnungen (AA):** Anfrage beim Amt zur Nutzung stellen (wir nennen Herkunft, übernehmen unverändert).
3. **Umfang Schritt 1:** Lieferanten anlegen, Lage je Lieferant, Länder, Karte, Alarm. Maßnahmen/KI/Briefing/Export in Schritt 2 (wie bei Logistik).
4. **Name:** „Lieferantenrisiken“ (Kachel existiert) – Beta-Kennzeichnung wie bei den anderen.
5. Soll GlobalRadar als eigenes Radar entfallen (Empfehlung: ja, vorerst in die Länderseite)?

## 7. Aufwand und Reihenfolge (Vorschlag)
Schritt 1 (≈ wie Logistik Schritt 1+2A): Collector (AA, Weltbank, Sanktionsländer), Engine + Methodik 1.0.0, Tabelle, Seiten Heute/Meine Lieferanten/Länder, Admin-Bereich, Tests. Schritt 2: Maßnahmen, Alarm, Briefing, Vergleich, Export, Szenario, KI, Englisch.
