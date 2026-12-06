# 01 – Auftrag, Zielgruppe und feste Regeln

## Ziel

Ein Frühwarn- und Entscheidungssystem, das einem Einkaufs-, Dispositions- und Qualitätsteam im
österreichischen Lebensmittelhandel jeden Morgen zeigt:

1. **Wo droht ein Problem?** (Risiko je Sorte, 0–10, mit Ampel)
2. **Warum?** (Haupttreiber, Herkunftsregion, belegte Signale)
3. **Wie wichtig ist es für uns?** (Business Impact, Decision Priority)
4. **Was ist zu tun?** (Maßnahmenhinweise je Rolle, ausdrücklich als Prüfhinweis, nicht als Anweisung)
5. **Wie ist die Lage heute?** (Morgenlage: Wetter, Lieferketten-Meldungen, Weltnachrichten, Maßnahmen, Karten)

Zielgruppe: SCRM-Experten, Einkauf, Disposition, Qualitätsmanagement. Sprache der Oberfläche: **Deutsch (Österreich)**.

## Die festen Regeln des Auftraggebers (verbindlich, nicht verhandelbar)

Wörtlich vom Auftraggeber:

> „Verwende ausschließlich echte, offizielle und nachvollziehbare Daten. Erfinde niemals Meldungen, Risiken,
> Prognosen, Preise oder Scores. Wenn eine Quelle nicht erreichbar ist oder Daten fehlen, muss dies deutlich als
> Datenlücke angezeigt werden.“

Daraus folgt für jeden Baustein:

1. **Keine erfundenen Werte.** Fehlt ein Wert, steht „Datenlücke“ mit Grund. Kein Ersatzwert, kein stilles Nullsetzen
   (Null = „kein Risiko“ wäre eine Aussage, die man nicht belegen kann).
2. **Ein Datenausfall darf den Score nicht schönen.** Fehlende Dimensionen fließen weder in die Summe noch in den
   Nenner ein (Normierung auf die tatsächlich vorhandenen Gewichte), und die Datenabdeckung der Sorte sinkt sichtbar.
3. **Jede Zahl ist rückverfolgbar** (Quelle, Stand, Periode). Veraltete Werte werden nicht als aktuell gezeigt
   (z. B. Preisindex älter als 5 Monate = Lücke).
4. **KI nur mit Beleg.** KI-Aussagen müssen ein konkretes Datenfeld samt Wert oder eine URL aus einem echten
   Web-Suchergebnis des Laufs nennen; das System prüft den Beleg programmatisch und verwirft alles ohne Beleg.
5. **Neue Quellen zuerst als offen ausgewiesene Referenz** (Art `anzeige`), ohne Einfluss auf den Score. Ein
   Score-Einfluss kommt nur gedeckelt, begründet und gestuft.
6. **Keine neue Risikoformel ohne Begründung und gestufte Einführung.** Alte und neue Formel laufen zunächst
   nebeneinander (so geschehen mit der Hazard/Exposure/Vulnerability-Vorschau).
7. **Keine stille Entfernung von Geschäftslogik.** Was wegfällt, wird im Changelog begründet.
8. **Neutrales Branding.** Keine Fremdmarken, keine Firmennamen von Handelsketten in der Oberfläche.
9. **So viel wie möglich dynamisch.** Schwellen und Auswahlen aus Daten ableiten statt fest verdrahten
   (Beispiele: Preissprung-Schwelle = oberstes Dezil der aktuellen Wochenänderungen; Geschäftsgewicht aus
   Importwert und Erntemenge als Perzentil).
10. **Privates bleibt draußen.** Nichts aus Kalender, Mail oder anderen privaten Quellen darf auf der Plattform
    erscheinen (Anweisung zur Morgenlage: „die privaten sachen wie kalender und mail sollten nicht dabei sein“).
11. **Erst besprechen, dann bauen.** Bei Neuem zuerst eine Empfehlung mit Pro/Contra geben, Entscheidung abwarten,
    dann umsetzen. Rückfragen stellt der Auftraggeber gern „Frage für Frage“.
12. **Ehrlich prüfen.** Der Auftraggeber erwartet bei Datenprüfungen offene Befunde, auch unbequeme
    (Beispiel: seine Preis-Hypothese wurde mit echten Daten getestet und teilweise widerlegt, siehe `03`).

## Arbeitsweise (hat sich bewährt)

- **Jede Auslieferung ist ein installierbares/lauffähiges Paket mit Versionsnummer** (SemVer: MAJOR neues Konzept,
  MINOR neue Funktion, PATCH Fehlerbehebung) **und einem Eintrag im Changelog.** Ausdrückliche Anweisung vom 07.10.2026:
  „ab jetzt mach immer ein logfile und mache die version höher so wie es in der software üblich ist“.
- Vor der Auslieferung **lokal prüfen** (echte Daten abrufen, Seite im Browser öffnen, Konsole auf Fehler prüfen),
  nicht nur Syntaxprüfung.
- **Datenaudit im Hintergrund** ist Teil der Arbeit: Der Auftraggeber hat gebeten, die Verarbeitung auf
  Plausibilität zu prüfen (so wurden z. B. falsche Flaggen bei der Herkunft, ein 10 Monate alter Preisindex und
  „fehlende Warnungen = grün“ gefunden).
- Reine Fragen des Auftraggebers werden **im Chat beantwortet**, ohne Datei/Aufgabenliste („nur hier ausgeben,
  ist nur mal eine Frage“).
- Kosten im Blick behalten: KI-Läufe sind kostenpflichtig (Auftraggeber nannte rund 3 € pro Tag als zu viel);
  Standardmodell wurde auf Sonnet gesenkt, Mindestabstände für teure Läufe eingeführt, Verbrauch wird gemessen.

## Betrieb / Umfeld des Altsystems (zur Orientierung)

- Live: www.21n.at, WordPress mit Elementor, Plugin `frischeradar`. Kontakt für Zugangsanfragen: info@21n.at.
- Zugang: Login-Pflicht für alle Datenseiten (Schalter „Zugang“ angemeldet/öffentlich); öffentlich nur
  Visitenkarte „Über FrischeRadar“, Anmeldung, Impressum, Datenschutz. Nutzer legt der Administrator an,
  keine Selbstregistrierung. Impressum-Text muss vom Betreiber ergänzt werden (leere Seite angelegt).
- Jeder Nutzer hat eigene Merkliste (Watchlist) und eigene Maßnahmen-Anmerkungen (optional mit anderen geteilt).
