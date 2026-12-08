# DACH-Fähigkeit aller Radare (Konzept 07.12.2026; umgesetzt 09.12.2026: Grundgerüst, DE, CH mit Lücken)

Ziel: Jedes Radar ist für Österreich, Deutschland und die Schweiz nutzbar. Heute gilt überall die **österreichische Brille**.

## Was heute fest österreichisch ist (geprüft im Code)
- Eurostat-Abrufe mit `AT`: Importe (Comext, Meldeland), Verbraucherpreise (HICP), Erntemengen.
- Strompreis (aWATTar AT), Dieselpreis (Spalte AT), Großhandel (AMA, Wien), GeoSphere (AT-Wetter).
- Entfernung und Transportweg ab **Wien**; die Brenner-Regel (Italien) ist auf Österreich gedacht.
- Saison-Monate und Herkunftsregionen (`region_at`) der Stammdaten; Sortennamen in österreichischer Form (Paradeiser, Erdapfel, Karfiol, Marille, Fisole, Melanzani …).
- KI-Suche mit Standort Österreich; Texte „Österreich“; Export.

## Prinzip: Marktprofil („Brille“)
- Neue Konfiguration `config/markets.php` mit je einem Profil für **AT, DE, CH**: Name, ISO, Währung, Referenzstandort (für Entfernung), Eurostat-Kennung, Wetterwarn-Feed, Stromzone, nationale Quellen, Sprachvariante der Sortennamen.
- **Benutzer wählen** (wie bei den Radaren per Checkbox im Admin): welche Märkte sichtbar sind, plus Standardmarkt. Im Kopf der Seite ein Umschalter „AT | DE | CH“. Exporte tragen den Markt.
- **Gemeinsam geholt** (einmal): Wetterwarnungen, Ereignisse, Seewege, Weltmarktpreise, EU-weite Daten. **Je Markt geholt**: Importstatistik, Verbraucherpreise, Strom, Diesel, Großhandel, Erntemengen.
- Die Berechnung bekommt den Markt als Eingang (`scores.market`); die Rechenfunktionen bleiben rein. Aufwand für Rechnung: 60 Sorten × 3 Märkte, vernachlässigbar.
- KI-Kosten nicht verdreifachen: Texte bleiben je Warengruppe gemeinsam, Marktzusatz erst später.

## Datenlage je Markt (am 07.12.2026 getestet, soweit angegeben)
| Baustein | AT | DE | CH |
|---|---|---|---|
| Verbraucherpreise (Eurostat HICP) | ja | **ja (getestet)** | **ja (getestet)** |
| Wetterwarnungen (MeteoAlarm) | ja | ja (Feed vorhanden) | ja (Feed vorhanden) |
| Importstatistik (Eurostat Comext) | ja | gleicher Abruf mit Meldeland DE, vor Bau prüfen | **nicht über Eurostat** (Nicht-EU) → Schweizer Zollstatistik prüfen |
| Großhandel | AMA | **BLE (haben wir schon)** | Bundesamt für Landwirtschaft o. Ä. prüfen |
| Strom | aWATTar / Energy-Charts | Energy-Charts (Zone DE-LU) | Energy-Charts (CH, vor Bau prüfen) |
| Diesel | EU Oil Bulletin | EU Oil Bulletin | nicht im Bulletin → Schweizer Quelle prüfen |
| Erntemengen | Eurostat | Eurostat | teils, prüfen |
→ **Deutschland** ist fast ohne neue Quellen möglich, **Schweiz** braucht eigene Quellen und bleibt anfangs teils „Datenlücke“ (ehrlich ausgewiesen).

## Was dafür zu klären ist
1. Reihenfolge: Grundgerüst → Deutschland → Schweiz.
2. **Referenzstandort** je Markt (Entfernung): z. B. Wien / Frankfurt oder München / Zürich.
3. **Sortennamen je Markt** (Stammdaten mit Synonymen): AT Paradeiser = DE/CH Tomate, Erdapfel = Kartoffel, Karfiol = Blumenkohl, Marille = Aprikose, Melanzani = Aubergine, Ribisel = Johannisbeere, Zwetschke = Zwetschge, Fisole = Grüne Bohne; Schweiz ohne „ß“. Ich fülle vor, Sie prüfen.
4. Saison und Herkunftsregionen je Markt (heimische Saison ≠ österreichische).
5. Rechtliches: **Impressum/Datenschutz** für DE und CH, Preise in CHF.
6. Schweiz: Quellen und eventuelle Anmeldungen.
7. Lizenzen der nationalen Quellen je Markt.

## Reihenfolge-Vorschlag
1. Grundgerüst (Marktprofil, Benutzerwahl, Umschalter, `market` in Berechnung); **AT bleibt unverändert** das erste Profil.
2. EnergyRadar von Anfang an marktfähig bauen (Energy-Charts hat einen Länderparameter).
3. FreshRadar für Deutschland.
4. Schweiz.

## Stand 09.12.2026
- Schweiz: Importstatistik über die Zollverwaltung (BAZG) angebunden (`SwissImportsCollector`). Offen: Erntemengen, Diesel, Großhandel, heimischer Anbau (DE/CH).
