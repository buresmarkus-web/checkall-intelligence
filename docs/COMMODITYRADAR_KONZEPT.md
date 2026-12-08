# CommodityRadar (Rohstoffe) – Konzept (Stand 08.12.2026, noch nichts gebaut)

Ziel: klären, **was** das Radar kann, **welche Daten** es frei gibt, **wie die Wettbewerber** aufgestellt sind, **wie wir uns abheben** und **in welchen Schritten** gebaut wird. Gebaut wird erst nach Freigabe (YAGNI). Mockup: `docs/mockups/rohstoff-radar.html` (Beispieldarstellung).

## 1. Was ist das CommodityRadar?
Ein Radar für Unternehmen in Österreich, Deutschland und der Schweiz, das je Rohstoff zeigt, **wie sich der Preis entwickelt, wie angespannt Preis und Versorgung sind und was das für die eigenen Kosten heißt** – mit denselben Grundsätzen wie die anderen Radare (Quelle und Stand, Datenlücke statt Ersatzwert, KI nur mit Beleg, versionierte Methodik, Einkaufschancen getrennt).

**Gruppen (Vorschlag):** Metalle (Kupfer, Aluminium, Nickel, Zink, Zinn, Blei, Eisenerz, Gold, Silber, Platin) · Landwirtschaft und Lebensmittelrohstoffe (Weizen, Mais, Reis, Soja und Ölsaaten, Palmöl, Zucker, Kaffee, Kakao, Tee, Baumwolle, Kautschuk, Fleisch, Orangen, Bananen) · Düngemittel (Harnstoff, DAP, TSP, Kali, Phosphat) · Holz (Rundholz, Schnittholz, Sperrholz). **Energie bleibt im EnergyRadar** (hier nur verlinkt). Stahl, Zellstoff und Schrott sind frei nicht verfügbar → Datenlücke.

**Wenige Ebenen:** (1) Heute: Indizes je Gruppe, „Meine Rohstoffe“, größte Bewegungen, Lage je Gruppe, Einkaufschancen. (2) Rohstoffe: Liste mit Suche, dahinter das Blatt je Rohstoff (Verlauf, Vergleich, Lage, Herkunft). (3) So wird bewertet.

**Branchenunabhängig durch „Meine Rohstoffe“:** Was ein Rohstoff für einen Kunden bedeutet, hängt von der Branche ab. Statt Branchenprofilen wählt der Kunde seine Rohstoffe selbst (Merkliste, wie bei den Sorten) und kann den **Kostenanteil** eintragen. Das Radar rechnet dann „Preisänderung × Anteil = rechnerische Wirkung auf Ihre Materialkosten“ – nur mit den Angaben des Kunden, keine Prognose.

## 2. Daten (geprüft am 08.12.2026, alles ohne Anmeldung)

| Quelle | Inhalt | Getestet | Bemerkung |
|---|---|---|---|
| **Weltbank „Pink Sheet“** (Excel, Monatspreise ab 1960) | **71 Preisreihen**: Rohöl, Kohle, Erdgas, Kakao, Kaffee, Tee, Öle und Ölsaaten, Getreide, Reis, Weizen, Bananen, Orangen, Fleisch, Zucker, Holz, Baumwolle, Kautschuk, Dünger (Phosphat, DAP, TSP, Harnstoff, Kali), Aluminium, Eisenerz, Kupfer, Blei, Zinn, Nickel, Zink, **Gold, Platin, Silber** | ja: Datei 0,6 MB, Stand **02.12.2026, bis November 2026** | nominal in US-Dollar; fehlende Werte als „…“ (→ Datenlücke); Lizenz CC BY 4.0 – vor Livebetrieb prüfen |
| **IWF-Reihen über FRED** (CSV) | Basismetalle, Uran, Getreide, Ölsaaten, Zucker, Kaffee, Kakao, Palmöl, Baumwolle, Kautschuk, Rind u. a., **bis Oktober 2026** | ja (20 Reihen) | zweite Quelle zur Gegenprüfung; Abruf nacheinander |
| FRED täglich | Rohöl WTI/Brent (haben wir schon) | ja | |
| EZB-Referenzkurs | €/US-Dollar (täglich), CHF | ja | für „Preis in €“ |
| Eurostat Comext / BAZG (CH) | Importe nach Herkunftsland je Warencode (haben wir für Obst & Gemüse) | im FreshRadar in Betrieb | für Herkunft und Konzentration (Anfälligkeit) |

**Nicht frei:** Tages- und Echtzeitpreise der Börsen (LME, COMEX, CBOT, ICE), Terminpreise, Stahl-Tagespreise, Zellstoff, Schrott, Branchenindizes (Fastmarkets, Argus u. a.). → **„Datenlücke“**, bis eine Lizenz entschieden ist. **Wichtig für die Erwartung:** Die freien Daten sind **Monatswerte** mit etwa einem Monat Verzug – das Radar ist ein Lage- und Trendinstrument, kein Handelsterminal.

## 3. Wettbewerber (Recherche 08.12.2026)
Quellen: Anbieterseiten und Fachartikel aus der Websuche. **Das sind Eigenaussagen der Anbieter; Preise, Funktionstiefe und Kundenzahlen konnte ich nicht prüfen.** Vor einer Positionierung nach außen sollte das mit Demos belegt werden.

| Anbieter | Was sie anbieten (laut eigener Darstellung) | Zielgruppe | Abgrenzung zu uns |
|---|---|---|---|
| Mintec Analytics | Preisintelligenz zu über 18.000 Rohstoffen, über 600 Preisprognosen; laut einer Besprechung nur englisch und mit wenig offengelegter Prognosemethodik | Einkauf großer Unternehmen, Lebensmittelindustrie | breit und tief, aber englisch, Prognosen schwer nachvollziehbar |
| Fastmarkets | Preisbenchmarks und Risikomanagement-Suite (Metalle, Holz, Landwirtschaft, CO₂), Hedging-Analysen, Treasury-/Einkaufsteams | Konzerne, Handel, Treasury | eigene Benchmarkpreise (kostenpflichtig), keine einfache Sicht für Mittelständler |
| Sphera Commodity Tracker | beobachtet kritische Rohstoffe (u. a. Soja, Kaffee, Kakao, Palmöl), verknüpft mit Lieferanten und Standorten, KI-Risikoradar, Maßnahmenplanung | Lieferketten-/Nachhaltigkeitsteams | Fokus Lieferantenrisiko und Compliance |
| Siemens Supplyframe Commodity iQ | verbindet Betriebsdaten mit Marktanalysen | Elektronikindustrie | Bauteile, nicht Rohstoffe breit |
| Ivoflow (Jaggaer) / GEP | Spend- und Price-Intelligence, verknüpft mit ERP-/Beschaffungsdaten und Marktindizes; Beschaffungssuiten | Einkaufsabteilungen großer Unternehmen | braucht Einführung/ERP-Anbindung |
| tacto | zweiwöchentliche Preis- und Marktanalysen für den industriellen Einkauf | Industrie, Deutschland | Analysen/Berichte, kein Selbstbedienungs-Radar mit Datenlücken-Ehrlichkeit |
| ChAI | KI-Prognosen und Preisabsicherung (nach Prämie je Tonne) | Industrie, Handel | Prognose/Versicherung, nicht Lagebild |
| Gratis: Weltbank, IWF/FRED | Rohdaten, Excel/Charts | alle | keine Bewertung, keine Erklärung, kein Marktbezug DACH, nicht Deutsch aufbereitet |

**Wo wir uns abheben können (Hypothese, mit Kunden zu prüfen):**
1. **DACH-Mittelstand, Deutsch, ohne Einführungsprojekt** – Anmelden und loslegen; keine ERP-Anbindung nötig.
2. **Erklärbar**: eigene, versionierte Methodik, die jeder lesen kann („So wird bewertet“); wo andere Prognosen verkaufen, zeigen wir die Lage mit Begründung.
3. **Datenlücke statt Ersatzwert** und „Unklar“ statt Entwarnung – ehrlicher als Hochglanz-Dashboards.
4. **„Meine Rohstoffe“ mit Kostenanteil** statt fester Branchenprofile.
5. **Ein Konto für alles**: Obst & Gemüse, Energie, Rohstoffe gleiche Bedienung, gleiche Stufen, Export mit Logo.
6. **Preis**: Start mit freien Daten, daher günstig; Tagespreise könnten später ein Zusatzpaket sein.

**Wo wir schwächer sind (ehrlich):** keine Tages-/Börsenpreise und keine Terminpreise, keine eigenen Prognosen, keine Lieferantenanbindung, keine Eigenpreise (Benchmarks). Wer Hedging oder Tageshandel braucht, braucht weiterhin einen Anbieter wie Fastmarkets oder Mintec.

## 4. Methodik (Vorschlag 1.0.0, eigene Konfiguration `config/commodityradar_methodik.php`)
Wie bei Energie: Punkte je Dimension, Anteil an den möglichen Punkten, Stufen 20/40/60 %, weniger als zwei Dimensionen mit Daten = Unklar, Einkaufschancen außerhalb des Scores.
- **Preis & Volatilität (max. 4):** Anstieg zum Vormonat und zu 3 Monaten; Schwankung der letzten 12 Monate im Vergleich zu 5 Jahren (z-Wert).
- **Währung (max. 2):** Wirkung €/US-Dollar (Preise in $ → in € umgerechnet; CHF für die Schweiz).
- **Versorgung & Herkunft (max. 4):** Konzentration der Importe nach Herkunftsland (HHI aus Comext/BAZG) für Rohstoffe mit passendem Warencode; sonst Datenlücke.
- **Ereignisse & Wetter (max. 2):** Seewege (haben wir), Ernte-Wetter für Agrar (ENSO/Wetterkarte), später GDELT.
- **Wichtigkeit:** bei „Meine Rohstoffe“ aus dem Kostenanteil des Kunden; sonst Standard „mittel“.

## 5. Bauplan
1. **Schritt 1 (Daten, ohne Anmeldung):** Abruf Pink-Sheet-Datei (Excel, Hilfsklasse für Excel-Dateien gibt es schon), FRED-Reihen als Gegenprüfung, Registry-Eintrag „Beta“, nur sichtbar mit Radar-Freischaltung; Seiten Heute/Rohstoffe/Blatt nur mit Kennzahlen.
2. **Schritt 2:** Methodik 1.0.0 (Engine, Konfiguration, Tests), Lage je Gruppe und Rohstoff, Einkaufschancen, Lage speichern („seit gestern“).
3. **Schritt 3:** „Meine Rohstoffe“ mit Kostenanteil, Export (PDF/CSV mit Logo), KI (Budget 2 €, Ein-/Aus-Schalter, wie Energie).
4. **Schritt 4:** Herkunft/Anfälligkeit je Rohstoff aus Comext/BAZG (Warencodes festlegen).

## 6. Offene Entscheidungen
1. Gruppen und Rohstoffe wie vorgeschlagen? Edelmetalle (Gold, Silber, Platin) dabei oder nur Industrie? 
2. Reicht „Monatswert mit ca. 1 Monat Verzug“ als Start, oder sind Tagespreise Pflicht (dann Lizenzfrage: Kosten klären)?
3. „Meine Rohstoffe“ mit Kostenanteil: gewünscht?
4. Lizenz der Weltbank-Daten (CC BY 4.0) vor Livebetrieb bestätigen; Quellenangabe in der Fußzeile wie bei Energy-Charts.
5. Name: „CommodityRadar – Rohstoffe“ (so in der Radar-Registry vorhanden).
