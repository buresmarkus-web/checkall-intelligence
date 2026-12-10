# MaterialRadar (Industriematerialien) – Konzept und Datenprüfung (Stand 10.12.2026, noch nichts gebaut)

Mockup: `docs/mockups/material-radar.html` (Beispieldarstellung, alle Werte Platzhalter).

## 1. Was ist das MaterialRadar?
Es zeigt, **wie sich die Preise von Industriematerialien in Österreich, Deutschland und der Schweiz entwickeln** und wo es auffällig wird – für Einkauf und Controlling in Industrie und Handwerk. Gemeint sind **Materialgruppen**, nicht einzelne Handelswaren: Stahl und Metalle, Kunststoffe und Gummi, Chemie, Glas und Zement, Papier und Holzwerkstoffe, Elektronik.
Aufbau wie beim Rohstoff-Radar (gleiche Bedienung, gleiche Regeln): **Heute** (Lage je Materialgruppe), **Materialien** (Kennzahlen, Verlauf), **Märkte im Vergleich** (AT/DE/CH), **Meine Materialien** (Anteil an den eigenen Kosten → Wirkung einer Preisänderung), Maßnahmen, Alarm, Briefing, Export, KI mit Beleg, Englisch.

**Unterschied zu „Rohstoffe“:** Rohstoffe sind Weltmarktpreise (Kupfer, Weizen, …). Industriematerialien sind **Erzeugerpreise im eigenen Land** – also das, was Hersteller tatsächlich für Stahl, Kunststoffprodukte oder Zement verlangen. Das ist für den Einkauf oft näher an der Rechnung.

## 2. Daten – geprüft am 10.12.2026
| Quelle | Inhalt | Status | Bemerkung |
|---|---|---|---|
| **Eurostat – Erzeugerpreise in der Industrie** (`sts_inpp_m`) | monatlicher **Preisindex (2021 = 100)** je Branche, **für Österreich, Deutschland und die Schweiz**, rund 359 Branchen (z. B. Metalle C24, Kunststoffwaren C222, Chemie C20, Glas C231, Zement C235, Papier C17, Holz C16, Elektronik C26) | ✔ getestet (z. B. Deutschland, Metalle: 113,8 im Sept. 2025 → 130,8 im Okt. 2026); frei, ohne Anmeldung | **etwa 1 Monat Verzug**; Index, keine Euro-Preise je Tonne |
| Eurostat Comext (Importe nach Herkunftsland) | woher die Materialien kommen (Konzentration → Anfälligkeit) | ✔ haben wir (Rohstoff-Radar) | für Materialgruppen über Zolltarifnummern erweiterbar |
| Weltbank „Pink Sheet“ | Weltmarktpreise einzelner Rohstoffe (z. B. Eisenerz, Kupfer, Aluminium) | ✔ haben wir | als Vorläufer-Signal: Eisenerz-/Metallpreis steigt → Stahl folgt oft später |
| Energiepreise (Strom, Gas) | Kostentreiber energieintensiver Materialien | ✔ haben wir (Energie-Radar) | als Zusatzhinweis |
| Statistik Austria, Destatis (GENESIS), BFS (Schweiz) | nationale Erzeugerpreise genauer (z. B. Betonstahl, Zement) | ◐ Statistik Austria Open Data geprüft (erreichbar); Destatis braucht kostenlose Registrierung; BFS nicht geprüft | später, wenn Eurostat zu grob ist |
| Stahl-, Schrott-, Chip-Tagespreise, Kunststoffgranulat-Preise | Tages-/Spotpreise | ✖ nicht frei (Börsen/Preisdienste kostenpflichtig) | **Datenlücke**, offen benannt |
| FRED (US-PPI Stahl, Harze) | US-Erzeugerpreise | ◐ aus unserer Umgebung nicht erreichbar (Server mit Key vermutlich ja) | nur als Gegenprüfung, nicht in der Lage |

## 3. Lage – Vorschlag (reine Funktion, versionierte Methodik, wie Rohstoffe)
Je Materialgruppe und Markt, aus dem Preisindex:
1. **Preis**: Veränderung zum Vormonat, zu 3 Monaten und zum Vorjahr, gemessen an der **üblichen Schwankung** der Gruppe (wie beim Rohstoff-Radar).
2. **Schwankung**: wie unruhig war der Index zuletzt?
3. **Vorlauf**: steigen die Weltmarktpreise der Vorprodukte (Pink Sheet) schon? (nur als zusätzliche Dimension, wo es passt – z. B. Eisenerz → Stahl)
4. **Energiekosten**: Strom-/Gaspreis als Treiber bei energieintensiven Materialien (Metalle, Glas, Zement, Chemie).
Stufen: Stabil / Beobachten / Erhöht / Kritisch, **„Unklar“ statt Entwarnung**; **Handlung aus Lage × Wichtigkeit** (bei „Meine Materialien“ aus dem Kostenanteil). **Anfälligkeit** (Importabhängigkeit) getrennt von der Lage, wie bei Rohstoffen.

## 4. Wettbewerber
Branchen-Preisdienste (z. B. Stahl- und Kunststoffindizes von Fachverlagen und Börsen) liefern **Tagespreise**, sind aber **kostenpflichtig** und auf einzelne Materialien beschränkt. **Unser Weg:** frei verfügbare, amtliche Monatsindizes für ganz DACH in einer einheitlichen Ampel, mit ehrlichen Lücken und Wirkung auf die **eigenen Kosten**. Kein Ersatz für Tagespreise – ein **Frühwarn- und Überblicksinstrument**.

## 5. Offene Entscheidungen
1. **Zuschnitt:** Welche 8–12 Materialgruppen zuerst? Vorschlag: Metalle (Stahl, Nichteisen), Kunststoffwaren, Gummi, Chemie, Glas, Zement/Beton, Papier, Holz, Elektronik, Maschinen.
2. **Preise als Index:** Reicht ein Monatsindex (2021 = 100), oder brauchen Kunden Euro-Preise je Tonne (dann Lizenz)?
3. **Zusammenlegen?** Alternativ als Erweiterung des Rohstoff-Radars („Rohstoffe & Materialien“) statt eigener Kachel – weniger Radare, einfacher.
4. **Beta-Kennzeichnung:** wie bei den anderen.

## 6. Aufwand
Ähnlich dem Rohstoff-Radar, aber einfacher: ein Collector (Eurostat), Engine mit Konfiguration, Seiten, Admin, Tests; Alarm/Briefing/Export/KI als Schritt 2. Empfehlung: **als Erweiterung des Rohstoff-Radars** bauen (Entscheidung 3).
