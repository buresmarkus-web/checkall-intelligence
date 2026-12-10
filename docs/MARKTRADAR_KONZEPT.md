# MarketRadar (Marktentwicklungen) – Konzept und Datenprüfung (Stand 10.12.2026, noch nichts gebaut)

**Wichtig:** Was „Marktentwicklungen“ bedeuten soll, war noch offen. Dieses Konzept ist eine **Annahme**: *Konjunktur und Nachfrage in Österreich, Deutschland und der Schweiz* – also das Umfeld, in dem Ihre Kunden einkaufen. Wenn Sie etwas anderes meinen (z. B. Wettbewerber, Branchenindizes, Börsenkurse), sagen Sie es – dann ändere ich es.

Mockup: `docs/mockups/markt-radar.html` (Beispieldarstellung, alle Werte Platzhalter).

## 1. Was ist das MarketRadar?
Eine einfache Antwort auf: **„Wie läuft die Wirtschaft in meinem Markt – wird es besser oder schlechter?“** Je Markt (AT, DE, CH) und je Bereich eine Ampel: **Industrieproduktion**, **Einzelhandel**, **Wirtschaftsvertrauen der Industrie**, **Verbrauchervertrauen**, **Verbraucherpreise (Inflation)**. Dazu der Verlauf und „seit letztem Monat“. Für Planung von Absatz, Lager und Personal – nicht für Börsengeschäfte.

## 2. Daten – geprüft am 10.12.2026 (alle Eurostat, frei, ohne Anmeldung)
| Kennzahl | Datensatz | AT | DE | CH | Stand |
|---|---|---|---|---|---|
| Industrieproduktion (Index, kalenderbereinigt) | `sts_inpr_m` | ✔ | ✔ | ✔ | bis Okt. 2026 |
| Einzelhandelsumsatz (Volumen) | `sts_trtu_m` | ✔ | ✔ | ✔ | bis Okt. 2026 |
| Vertrauen der Industrie (Saldo) | `ei_bsin_m_r2` | ✔ | ✔ | ✖ nicht geliefert | bis Nov. 2026 |
| Verbrauchervertrauen (Saldo) | `ei_bsco_m` | ✔ | ✔ | ✖ nicht geliefert | bis Nov. 2026 |
| Verbraucherpreise (Inflation) | HICP | ✔ haben wir | ✔ | ◐ | monatlich |
| Auftragseingang | `sts_inno_m` | ✖ Datensatz nicht gefunden | | | |
| Einkaufsmanagerindizes (PMI) | – | ✖ nicht frei (S&P Global) | | | **Datenlücke** |
| Arbeitslosigkeit | Eurostat `une_rt_m` | ◐ nicht geprüft | | | |
Die Schweiz hat bei den Umfragedaten Lücken – dort steht „Datenlücke“, nie ein Ersatzwert.

## 3. Lage – Vorschlag
Je Markt Punkte aus: **Richtung** (steigt/fällt seit 3 Monaten), **Niveau gegen Durchschnitt** (z. B. Vertrauen unter dem langjährigen Mittel) und **Tempo** (Veränderung zum Vormonat). Stufen wie überall: Stabil / Beobachten / Erhöht / Kritisch (hier: „Erhöht“ = **Abschwung-Signal**), **Unklar statt Entwarnung**. Aufschwung wird getrennt als **Chance** gezeigt (senkt die Lage nicht).

## 4. Wettbewerber
Konjunkturdienste (Wirtschaftsforschungsinstitute, Banken-Research, PMI-Anbieter) liefern Prognosen und Branchenberichte, meist **kostenpflichtig** oder als PDF. **Unser Weg:** amtliche Monatsdaten, einheitliche Ampel für DACH, **ohne Prognose** (nur gemessene Werte), mit ehrlichen Lücken.

## 5. Offene Entscheidungen
1. **Stimmt die Annahme** (Konjunktur und Nachfrage in DACH)? Sonst bitte Beschreibung.
2. **Nutzen:** Reicht eine reine Übersicht (je Markt eine Ampel), oder soll es mit den anderen Radaren verknüpft werden (z. B. „Industrieproduktion fällt → Rohstoffnachfrage sinkt“)?
3. **Zusammenlegen?** Alternativ als **„Wirtschaftslage“-Block auf der Startseite** statt eigenem Radar – weniger Aufwand.
4. **PMI** ist nicht frei – Datenlücke akzeptieren?

## 6. Aufwand und Einschätzung
Klein (alles Eurostat, ein Collector, einfache Engine). Der Nutzen hängt davon ab, ob Kunden das als **eigenes Radar** erwarten. **Empfehlung:** zuerst als Block „Wirtschaftslage“ auf der Startseite; zum eigenen Radar ausbauen, wenn Kunden es nutzen.
