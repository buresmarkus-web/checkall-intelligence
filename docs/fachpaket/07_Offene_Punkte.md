# 07 – Offene Punkte und ausstehende Entscheidungen

Stand 22.11.2026. Reihenfolge = grobe Wichtigkeit. Nichts davon ist ohne Rücksprache mit dem Auftraggeber zu bauen („erst besprechen, dann umsetzen“).

## Fachliche Entscheidungen

1. **Preislogik (Dimension Preise & Kosten).** Heute zählt jede Preisänderung als Risiko. Der Test mit echten Daten widerlegt die Annahme „sinkender Preis = Überschuss“ weitgehend
   (Korrelation +0,11; 27 von 57 Fällen gegenläufig). Der Auftraggeber hat ausdrücklich entschieden: **aktuell nicht einbauen**. Offen: ob und wie eine richtungsabhängige
   Bewertung kommt (Daten: VPI-Gruppen, GHPI, AMA-Wochenpreise, Erntemengen).
2. **Gewichte je Nutzer** („Step 2“): nutzerspezifische Geschäftsgewichte mit Standard-Rückfall, Priorität beim Lesen neu berechnen. Dazu klären: Wer darf den **Standard** ändern?
   (Altsystem: jeder Angemeldete über den Schreib-Endpunkt.)
3. **Beobachtetes Wetter als gedeckelter Zusatz für alle Sorten** (nicht nur als Ersatz bei fehlenden Warnungen) – Entscheidung des Auftraggebers ausstehend.
4. **Agrardürre-Lücke schließen:** Bodenfeuchte bzw. Klima-Anomalie (Open-Meteo Archiv/ERA5-Land, Vergleich mit dem Mittel 2016–2025 wie beim Wetterausblick) als ehrlicher Ersatz für das nicht abfragbare Copernicus-Produkt prüfen.
5. **Umstellung auf Hazard/Exposure/Vulnerability** (Vorschau läuft mit): nur gestuft, nach Bewertung der Vorschauwerte.
6. **Qualitäts-Dimension:** Deckel/Normierung festlegen (rechnerisch > 3 möglich).

## Daten und Quellen

7. **ASFINAG (SRTI)** und **EPPO**: benötigen eine Registrierung durch den Auftraggeber (kostenlos). Ohne Registrierung bleiben sie Referenz bzw. Lücke.
8. **Verkehr/Transit**: nur kuratierte Referenz; echte Verkehrsdaten (ASFINAG, Grenzwartezeiten) wären der nächste Schritt für die Dimension Logistik.
9. **Weitere Quellen (Ideen, alle ungeprüft):** FAO Food Price Index, Wasserstände Donau/Rhein, amtliche Grenz-/Zollmeldungen. Es gibt dazu **keine geprüfte Antwort** – jede Idee zuerst mit echter Antwort testen und zuerst als Referenz anbinden. Bereits geprüft und umgesetzt wurden: NOAA ENSO, IMF PortWatch, Comext-Monatsmengen, Statistik Austria, Open-Meteo-Wetterausblick.
10. **Klimanormal-Zeitraum** (2016–2025) und die Rasterpunkte (36) sind Redaktionsentscheidungen; Erweiterung auf weitere Regionen möglich.
11. **Erweiterung auf andere Produkte/Rohstoffe** wurde bewusst **zurückgestellt**: „bevor wir das angehen, lass uns an der aktuellen Plattform noch weiterarbeiten ohne Erweiterungen auf andere Produkte oder Rohstoffe“.
    Die Plattformidee (21n mit mehreren Branchen) steht im Architekturpapier.

## Betrieb und Recht

12. **Impressum und Datenschutz**: leere Seiten, rechtlich nötiger Text vom Betreiber.
13. **Selbstregistrierung** bleibt bewusst aus; Nutzer legt der Administrator an. Falls das Zugangsformular zu viel Aufwand erzeugt, eigenes Freigabe-Verfahren überlegen.
14. **Backup und Versionsverwaltung:** Das alte Git-Repository hatte keinen Remote – der Code lag nur auf einem Rechner. Im Neubau von Tag 1 ein Remote-Repository und regelmäßige Datenbank-Backups einrichten.
15. **Open-Meteo-Lizenz:** kostenlose Nutzung gilt für nicht-kommerzielle Zwecke; bei kommerziellem Einsatz Lizenz/API-Plan prüfen.
16. **KI-Kosten:** Der Auftraggeber nannte rund 3 € pro Tag als zu hoch und hat die KI-Einstellungen im Backend danach gesenkt. Ein festes Tagesbudget mit Abschaltung bei Überschreitung ist im Neubau von Anfang an einzuplanen; die Höhe ist noch nicht festgelegt.

## Kleinere offene Punkte aus dem Altsystem

- Methodik-Seite: Abschnitt zu den Stufen „Hazard/Exposure/Vulnerability“ und Hinweis auf Methodikversion pflegen.
- Wetter-Raster: Agadir liegt außerhalb des Kartenausschnitts der Europakarte (steht nur in der Rangliste); Kartenausschnitt oder zweite Karte für Nordafrika/Naher Osten erwägen.
- Wetterausblick: „0 mm (0 %)“ bei einzelnen Punkten in Woche 2 ist der Modellwert einer trockenen Woche – im UI erklären.
- Zwei lokale Seiten mit gleichem Slug (Testsystem) – im Neubau Anlegen idempotent machen.
