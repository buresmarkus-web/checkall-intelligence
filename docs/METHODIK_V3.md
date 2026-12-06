# FreshRadar Methodik v3.0.0 (Stand 06.12.2026)

Konfiguration: `config/freshradar_methodik.php` (versioniert). Rechenlogik: `app/Modules/FreshRadar/Risk/RiskEngine.php` (reine Funktionen, kein Netzzugriff).
Der Anwendertext (für die Methodik-Seite) wird daraus abgeleitet; Zahlen wie „sechs Dimensionen“ und Quellenzahl nie von Hand schreiben.

## Was an der alten Methodik (v2.0) nicht gepasst hat – und was geändert wurde

| # | Befund (Altsystem) | Wirkung für den Nutzer | Änderung in v3 |
|---|---|---|---|
| 1 | **Ein Gesamtwert aus allem**, dauerhafte Eigenschaften (weiter Weg, wenige Lieferländer, kurze Haltbarkeit) zählten gleich wie ein aktuelles Wetter- oder Katastrophensignal. | Banane/Mango/Kirsche waren immer „kritisch“, ohne dass etwas passiert war. Echte Warnungen gingen im Durchschnitt unter. | **Lage** (aktuelle Signale) und **Anfälligkeit** (dauerhafte Eigenschaften) sind getrennt. Hohe Anfälligkeit verstärkt ein vorhandenes Signal um eine Stufe und wird als „stabil, aber anfällig“ ausgewiesen. |
| 2 | **Skala und Schwellen** passten nicht: reale Werte lagen bei 0,7–5,4 von 10, „rot“ ab 4,4 kaum erreichbar, Schwellen auf 40 statt 60 Sorten kalibriert. „Sofort prüfen“ war rechnerisch fast unerreichbar (Priorität maximal ca. 54 von 100). | Fast alles „gelb“, kein Unterschied sichtbar. | Lage in **fünf Worten mit Farbe**: Stabil · Beobachten · Erhöht · Kritisch · Unklar. Schwellen sind Startwerte auf der neuen Skala und werden nach 4 Wochen Echtdaten kalibriert. |
| 3 | **Zwei parallele Prioritätsbegriffe** (Risiko × Geschäftsgewicht und Decision Priority). | Unklar, was gilt. | **Eine** Handlungsstufe aus Lage × Wichtigkeit (Matrix): Sofort prüfen · Hohe Aufmerksamkeit · Beobachten · Normal · Datenlage prüfen. „Sofort prüfen“ ist erreichbar. |
| 4 | **Stille Nullen**: Strompreis-, Kurs- und Preisindex-Ausfall zählten als 0; „Preise“ hatte dadurch immer einen Wert. | Datenausfall sah wie „kein Risiko“ aus. | Fehlende Eingänge sind **Lücken**. Teilwerte einzeln; fehlen alle, ist die Dimension Lücke. Teilweise belegte Dimensionen sind markiert (zählt in der Datenlage halb) und werden **nicht** hochgerechnet. |
| 5 | **Ohne Wetterangabe** rechnete das alte System mit dem Rest weiter. | Preise allein konnten „Kritisch“ ergeben. | Ohne Wetterdaten ist die Lage **Unklar**, außer ein einzelnes starkes Signal liegt vor. Schlechte Nachrichten bleiben schlecht, gute entstehen nie aus Lücken. |
| 6 | **Preisänderungen als Betrag**: auch ein Rückgang zählte als Risiko; bei Wechselkursen ebenso. | Fallende Preise wirkten wie ein Problem. | Nur **Kostenanstieg** zählt (steigende Preise, Währung teurer ggü. EUR, Strom teurer). Rückgang ist **neutral** (keine Entwarnung, kein Risiko), denn der Test mit echten Daten zeigte: Preisrichtung belegt weder Überschuss noch Knappheit (Korrelation +0,11). Umschaltbar: `prices.mode = absolute`. |
| 7 | **Preise sind für alle Sorten gleich** (ein Index je Kategorie, ein Strompreis). | Ein Marktsignal hob alle Sorten gleichzeitig an. | Preise gehen in den Durchschnitt ein, können aber **nicht allein eskalieren**. Nur Wetter und Ereignisse eskalieren allein. |
| 8 | **Unvollständiger jüngster Monat** (Comext): Regel „mindestens 5 Partnerländer“ ließ halb gemeldete Monate durch (Paradeiser Sep. 2026: 5 Partner, 98 % Türkei, HHI 0,97). | Verzerrte Herkunftskonzentration. | Ein Monat gilt als vollständig ab 70 % der üblichen Partnerzahl (Median 12 Monate, mind. 5). HHI über die **letzten 3 vollständigen Monate**. |
| 9 | **Qualität konnte über ihr Maximum 3 steigen.** | Anteile über 100 %. | Jede Dimension ist auf ihre Obergrenze gedeckelt. |
| 10 | **„Globale Ereignisse“**: Obergrenze 4, aber × 0,5. | Erreichbarer Höchstwert 2, Anteile irreführend. | Obergrenze **2**. |
| 11 | **Nur Risiko sichtbar**, keine guten Signale. | Einseitiges Bild. | **„Gute Nachrichten“** je Sorte (nur belegte Aussagen: keine Warnungen, breit gestreute Herkunft, gut lagerfähig, kurzer Weg, sinkende Preise mit Hinweis). |
| 12 | Methodik-Seite widersprüchlich („acht Dimensionen“, „12 Quellen“). | Vertrauensverlust. | Zahlen kommen aus Konfiguration und Quellenregister. |
| 13 | Ersatzwert **Saison × 2**, wenn Comext fehlte. | Erfundener Wert. | Entfällt: ohne Importdaten ist die Importdimension eine Lücke. |

## Aufbau

- **Akute Signale (Lage):** Wetterwarnungen (0–4), Globale Ereignisse (0–2), Preise & Kosten (0–4).
- **Anfälligkeit:** Importabhängigkeit = HHI × 5 (0–5), Logistik & Transit (0–4), Qualität & Haltbarkeit (0–3, teilweise belegt, bis Hitze/EPPO/RASFF angebunden sind).
- **Lage-Wert 0–100** (wie die Wichtigkeit) = Punkte der akuten Dimensionen ÷ deren verfügbare Obergrenzen × 100. Die Worte und die Farbe sind die Hauptaussage, die Zahl steht ergänzend dabei. Stufen: ab 20 % Beobachten, ab 40 % Erhöht, ab 60 % Kritisch; ein Wetter-/Ereignissignal ≥ 50 % → mindestens Beobachten, ≥ 75 % → mindestens Erhöht, zwei davon → Kritisch.
- **Anfälligkeit:** ab 60 % der strukturellen Obergrenzen „hoch“, ab 40 % „mittel“.
- **Datenlage:** Anteil belegter Dimensionen; unter 60 % nie „Stabil“, sondern „Unklar“.
- **Wichtigkeit (0–100):** Marktgröße 40 % (Geschäftsgewicht 1–5 aus Perzentil Importwert und AT-Erntemenge), Herkunftskonzentration 25 %, Saison 15 %, Alternativen 20 %. Proxy, keine Umsatzmessung; fehlende Anteile neutral 0,5 und gekennzeichnet.
- **Handlung:** Matrix in der Konfiguration (`urgency`).

## Noch nicht enthalten (ehrlich benannt)

- Beobachtetes Wetter als Ersatz für Länder ohne MeteoAlarm (Open-Meteo, Lizenzfrage offen): bis dahin bei außereuropäischen Importen Lage „Unklar“.
- GeoSphere Österreich, EPPO, RASFF, Hitze in Wien: Qualität bleibt „teilweise belegt“.
- Importabhängigkeit misst die Konzentration der Importquellen, nicht den Importanteil am Verbrauch. Verbesserung geplant mit den Comext-Jahresmengen (Inlandsanteil).
- Kein Verlauf/Trend (kein Historienbestand aus dem Altsystem übernommen).
- Auf dem Server ist die Zuordnung Wetter→Land nur auf Länderebene (MeteoAlarm-Länderwert), nicht regional.
