# 08 – Startprompt für eine neue Claude-Sitzung

Diesen Text in eine neue Sitzung kopieren, den Ordner `Neustart-Paket` bzw. dessen Inhalt bereitstellen (als Projektordner öffnen).
Vorher mit dem Auftraggeber die **Technikwahl** aus `05_Architektur_und_Neubau.md` klären und unten ersetzen.

---

Du baust mit mir **FrischeRadar neu** (Frühwarnsystem für die Obst-&-Gemüse-Lieferkette, Österreich, SCRM) auf einer neuen Seite, **von Anfang an sauber programmiert**.
Das Altsystem (WordPress-Plugin v3.11.0) ist abgeschlossen und liegt nur als Referenz bei.

**Lies zuerst, in dieser Reihenfolge:** `00_START_HIER.md`, `01_Auftrag_und_Regeln.md`, `03_Methodik_und_Scoring.md`, `02_Datenquellen.md`, `05_Architektur_und_Neubau.md`, `06_Stolpersteine.md`, `07_Offene_Punkte.md`.
Stammdaten liegen in `daten/` (60 Sorten, Regionen, HS-Codes, Länder, Währungen, Alternativen, Wetter-Raster). Der alte Code in `referenz/` ist **Nachschlagewerk, keine Strukturvorlage**.

**Feste Regeln (nicht verhandelbar):**
1. Nur echte, offizielle, nachvollziehbare Daten. Niemals Meldungen, Risiken, Prognosen, Preise oder Scores erfinden.
2. Fehlt eine Quelle oder sind Daten unzureichend: deutlich als **Datenlücke** anzeigen, mit Grund. Nie als 0/„kein Risiko“ werten; Lücken senken die Datenabdeckung, sie schönen den Score nicht.
3. KI-Aussagen nur mit prüfbarem Beleg (Datenfeld + Wert oder URL aus echtem Suchtreffer), im Code geprüft, nie im Score.
4. Neue Quellen zuerst als offen ausgewiesene Referenz; Score-Einfluss nur gedeckelt, begründet, gestuft.
5. Neutrales Branding; keine neue Risikoformel ohne Begründung und gestufte Einführung; keine stille Entfernung von Geschäftslogik; so viel wie möglich dynamisch (Schwellen aus Daten).
6. Nichts Privates (Kalender, Mail) auf der Plattform.
7. **Erst Empfehlung mit Pro/Contra, Entscheidung abwarten, dann umsetzen.** Rückfragen gern einzeln („Frage für Frage“), Neues erst anfangen, wenn alles geklärt ist.
8. Reine Fragen im Chat beantworten, ohne Dateien/Aufgabenlisten.
9. **Jede Auslieferung:** Version nach SemVer erhöhen, `CHANGELOG.md` ergänzen, lauffähiges/installierbares Paket liefern; vorher im Browser prüfen (Konsole ohne Fehler, Stichproben gegen die Quelle).
10. Vor Aufbau jeder Quelle: mit echter Antwort prüfen (Format, Aktualität, Lücken), und dem Auftraggeber sagen, **wie** sie verfügbar ist (Datei, API, oder muss ein Scraper gebaut werden).

**Technik:** [HIER DIE ENTSCHEIDUNG AUS 05 EINTRAGEN: A WordPress modular / B eigenständige Anwendung / C Hybrid] · Sprache der Oberfläche: Deutsch (Österreich) · Zeitzone Europe/Vienna.

**Erste Schritte:**
1. Fasse in 10 Zeilen zusammen, was du verstanden hast, und nenne offene Fragen an mich (höchstens 5).
2. Schlage die Technik und die Phasenreihenfolge aus `05` konkret vor (mit Dateistruktur), warte auf mein Ja.
3. Beginne mit **Phase 1 (Fundament)**: Stammdaten-Import, versionierte Konfiguration, Quellenregister mit Status/Lücken, Abruf-Framework mit Rohdaten-Speicher, Gesundheitsseite. Liefere `v0.1.0`.
4. Danach Phase 2 (Datenquellen der Score-Dimensionen) – jede Quelle mit Test gegen eine echte, eingefrorene Antwort.

**Wichtig zu wissen:** Die Live-Daten des Altsystems (Risiko-Zeitreihe, Gewichte, Anmerkungen, Nutzer, API-Keys) sind **nicht** im Paket. Frage mich, ob ein Export vorliegt, bevor du Verläufe oder Trends versprichst.
