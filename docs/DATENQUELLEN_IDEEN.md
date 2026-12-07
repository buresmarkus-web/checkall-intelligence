# Weitere Datenquellen – Recherche und Einbindungsvorschläge (Stand 07.12.2026)

Aus der Websuche und kurzen Abruftests von heute. Alle Quellen sind **Ideen**: Vor dem Bau gilt die Projektregel „erst mit echter Antwort testen, zuerst als Referenz anbinden“; Nutzungsbedingungen für den kommerziellen Betrieb prüfen.

## Werden Obst und Gemüse an Börsen gehandelt?
Frischware praktisch nicht (verderblich, uneinheitlich). Die Preisbildung läuft über Großmärkte und amtliche Preismeldestellen (AMA Wien, BLE Deutschland, RNM Frankreich, MAPA/Mercas Spanien, EU-Preisdashboard DG AGRI).
- **Kartoffeln:** EEX-Future auf Verarbeitungskartoffeln (Barausgleich). Laut Fachmeldung vom März 2026 wird er im Juni 2026 wegen zu geringen Handels eingestellt (Vollzug nicht bestätigt) – nicht planen.
- **Äpfel:** Zhengzhou (China) seit 2017, Sorte Fuji – für Europa kaum relevant.
- **Orangensaftkonzentrat:** ICE FCOJ-A, Benchmark für Saft (nicht Frischware), Signal für Zitrus-Ernten; Börsenkurse sind lizenzpflichtig (nur verzögerte Anzeige auf Finanzportalen).

## Kandidaten (Test heute, soweit möglich)
| Quelle | Inhalt | Test heute | Nutzen |
|---|---|---|---|
| EU Weekly Oil Bulletin (Dieselpreise, Österreich) | wöchentliche xlsx der Kommission | Seite erreichbar, xlsx-Link vorhanden (neuester Link auf der Seite 21.09.2026 – Aktualität prüfen) | Transportkosten (Preise & Kosten) |
| Land Tirol: Blockabfertigung (Dosierkalender) und ASFINAG Luegbrücke-Fahrkalender | Lkw-Dosiertage Brenner/Kufstein (2026: 30 Termine, bis August 15 zusätzliche; Kalender 2027 veröffentlicht) | Kalender-PDF vorhanden, keine Datenschnittstelle | Transport Italien→Österreich |
| EUROPHYT Beanstandungen (EU-Kommission) | monatliche Excel/PDF der Pflanzengesundheits-Beanstandungen je Ware und Land | Seite erreichbar; auf der Seite fanden sich Dateien bis 2021 – Aktualität prüfen | Qualität (QS), sortenscharf |
| MAPA Spanien: Wochenbulletin Obst/Gemüse und Origen-Mayorista-System | Preise Ursprung/Großmarkt | nur PDF, Export unbestätigt | Einkauf, größter Herkunftsklumpen Spanien |
| FranceAgriMer RNM | tägliche Notierungen, ca. 500 Produkte, „open data“ (ZIP-Datei) | Abruftest scheiterte (Zeitüberschreitung) | Einkauf Frankreich |
| BLE Marktberichte Deutschland | wöchentliche Großmarkt-Berichte (PDF) | nicht getestet | Einkauf Deutschland |
| WAPA Prognosfruit | jährliche EU-Ernteprognose Äpfel/Birnen (Aug.); 2026: Äpfel −15,6 %, Birnen +5,5 % laut Fachpresse | Presse-Quellen | Angebotsausblick |
| Drewry World Container Index | wöchentlich, allgemeine Container (nicht gekühlt); 03.12.: +7 % auf 4.308 $/40ft | Öffentliche Seite erreichbar, Wert im Text | Übersee-Ware (Banane, Zitrus, Kiwi) |
| NY Fed GSCPI | monatlicher Lieferketten-Druckindex | xlsx-Download erreichbar | Kontext |
| IMF Bananenpreis über FRED | monatlich, zuletzt 10/2026: 1.187,85 $/t (Vormonat 1.135,11) | CSV erreichbar | Banane |
| FAO Food Price Index | monatlich, CC BY 4.0, Gesamt-Lebensmittel | Seite erreichbar | Kontext (kein Obst/Gemüse-Index) |
| PEGELONLINE (Rhein/Kaub) | Pegelstände, REST ohne Anmeldung | Abruf funktioniert | gering für Frischware |
| GDELT | Nachrichten-Ereignisse, frei, ohne Key | Aktualität unklar | Streik-/Hafen-Signale, nur Referenz/KI |

## Einbindung in die Methodik (Vorschlag)
Grundsatz: neue Quelle zuerst nur Anzeige und KI-Beleg; nach 4 Wochen Verlauf entscheiden, ob sie in den Score geht (Versionssprung und Changelog).
1. **Preise & Kosten (akut):** Dieselpreis-Anstieg und Großmarktpreis-Wochenänderung je Sorte als Teilwerte; es zählt nur der Anstieg (bestätigte Regel). Container-Index nur für Übersee-Herkunft.
2. **Logistik:** „Brenner +1“ wird dynamisch: Zahl der Dosiertage in den nächsten 14 Tagen für Herkunft Italien. Seewege (PortWatch) als gedeckelter Zusatz nur für Übersee (offene Entscheidung).
3. **Qualität:** EUROPHYT-Beanstandungen der letzten 12 Monate je Herkunftsland und Ware zusätzlich zu RASFF (30 Tage), gedeckelt. RASFF-Sortenzuordnung in den Score erst nach Validierung.
4. **Wichtigkeit/Ausblick:** Ernteprognose (WAPA) als Faktor „Angebot knapp“ und als belegbare Tatsache für die KI.
5. **KI-Fakten:** Alle neuen Quellen speisen die nummerierten Tatsachen (Beleg-Pflicht bleibt).

Priorität (Nutzen zu Aufwand): 1) Diesel, Brenner-Dosierkalender, EUROPHYT; 2) Großmarktpreise ES/FR/DE; 3) WAPA, Container-Index, GSCPI, Banane; 4) GDELT.


## Nachtrag 2026-12-07 – Prüfung Schritt 1
- **Dieselpreis (EU Oil Bulletin):** gebaut (`OilBulletinCollector`), Referenz.
- **Brenner-Dosierkalender:** Die Dosierung gilt Richtung **Süden**. Für Importe aus Italien nach Österreich ist sie ohne Wirkung (frühere Einschätzung korrigiert); nur für Export-Transporte relevant. Kein Abruf nötig, höchstens ein redaktioneller Hinweis.
- **EUROPHYT:** Öffentliche Monatsdateien enden Dezember 2021; keine laufenden Daten → nicht machbar. Ersatz für QS: RASFF und EPPO (bereits angebunden).
- **Großhandel Deutschland (BLE):** gebaut (`BleMarktpreiseCollector`), Excel je Woche, Referenz.
- **Großhandel Spanien (MAPA):** nur PDF-Wochenberichte ohne Datei-Schnittstelle; nicht gebaut. Mögliche Alternative: Mercamadrid-Reihe auf datos.gob.es (Link noch nicht gefunden).
- **Großhandel Frankreich (RNM):** Cotations auf data.gouv.fr (Dateien); aus der Entwicklungsumgebung nicht abrufbar → erst nach Test vom Server aus entscheiden.
- **Bananenpreis (IMF/FRED):** gebaut, Referenz im Reiter Einkauf der Banane.
- **Drewry Container-Index:** Seite antwortet automatischen Abrufen mit HTTP 429 → nicht gebaut. **WAPA:** nicht erreichbar → nicht gebaut. **NY Fed GSCPI:** nur Binär-.xls → nicht gebaut (bräuchte PhpSpreadsheet).
- **GDELT (Schritt 4), Prüfung 2026-12-07:** Die Schnittstelle (`api.gdeltproject.org/api/v2/doc/doc`, Modi artlist/timelinetone) verlangt höchstens 1 Anfrage je 5 Sekunden und antwortete aus der Entwicklungsumgebung nur mit der Begrenzungsmeldung (gemeinsame Absenderadresse); ein echter Treffer war nicht abrufbar. Nicht gebaut. Vorschlag: nur als Nachrichten-Hinweis (Titel, Link, Datum, Quelle) je Warengruppe, nie im Score; KI-Aussagen daraus nur mit Beleg-Link. Vor dem Bau Testabruf vom Server aus.
