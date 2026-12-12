# Blumen, Pflanzen, Erde, Dünger – Datenprüfung (12.12.2026)

Zweck: klären, ob ein Bereich „Blumen und Pflanzen“ (Gartenbau) mit offenen Daten tragfähig ist. **Getestet** = Abruf aus unserer Umgebung hat Daten geliefert. Alles andere ist ausdrücklich als nicht geprüft markiert.

## Ergebnis in einem Satz
Für **Außenhandel, Düngerkosten, Energie, Wetter und Länderrisiko** gibt es offene Daten; für **Marktpreise von Schnittblumen, Topf- und Beetpflanzen und Erde** habe ich **keine offene Quelle** gefunden.

## Getestet und nutzbar
| Quelle | Inhalt | Stand / Frequenz | Lizenz | Bemerkung |
|---|---|---|---|---|
| **Eurostat Comext** `DS-045409` (Endpunkt `…/api/comext/dissemination/statistics/1.0/data/DS-045409`) | EU-Außenhandel nach Warencode, **monatlich**: HS 0601 Zwiebeln/Knollen, 0602 lebende Pflanzen, 0603 Schnittblumen; je Meldeland (DE, AT, NL …), Partnerland (z. B. NL, KE, EC), Wert in € und Menge | Beispiel: Schnittblumen-Einfuhr DE aus NL bis **08/2026** (Datensatz „updated“ 13.11.2026) → **rund 3 Monate Verzug** | Eurostat: frei, auch kommerziell, Quelle nennen (CC BY 4.0). Ausnahme: Handelsdaten Österreich (8-stellige KN) nicht zum Verkauf | Abruf ohne Anmeldung. Ältere Pfade (`…/statistics/1.0/data/DS-045409` ohne `comext`) liefern 404 |
| **Eurostat** `sts_inppd_m`, NACE `C2015` | Erzeugerpreisindex **Düngemittel** (2021=100), monatlich, je Land (DE: 08/2026 129,8 · 09/2026 131,9 · 10/2026 134,5) | aktuell (Stand 12.12.2026) | wie oben | passt zu unserem bestehenden Eurostat-Collector |
| **Weltbank Pink Sheet** (bereits im Rohstoff-Radar) | Weltmarktpreise Harnstoff, DAP, TSP, Kali, Rohphosphat; Index „Fertilizers“ | monatlich, ~1 Monat Verzug | CC BY 4.0 | schon angebunden |
| **Energie-Radar** (bereits) | Strom-/Gaspreise für beheizte Gewächshäuser | täglich | – | schon angebunden |
| **Wetter** (Open-Meteo, MeteoAlarm, DWD) | Frost, Hitze, Trockenheit, Warnungen | täglich | Open-Meteo: kommerzielle Lizenz offen | teils angebunden |
| **Länder-Lage** (Lieferanten-Radar) | Risiko der Herkunftsländer (z. B. Kenia, Ecuador, Äthiopien, Kolumbien) | täglich | – | angebunden |

## Nicht gefunden / nicht nutzbar
- **Royal FloraHolland** (Preise, Auktion): Abruf mit 403 verweigert; ob öffentliche Preisreihen existieren, **nicht geprüft**. Üblicherweise Mitgliederdaten.
- **AMI** (Zierpflanzen): Meldungen frei lesbar, **Marktberichte und Charts im Shop** (kostenpflichtig, Preise nicht ersichtlich). Nutzungsbedingungen für automatische Auswertung **nicht gelesen**.
- **BLE-Marktpreise Zierpflanzen**: die geprüfte Adresse lieferte 404; ob die BLE Zierpflanzenpreise veröffentlicht, **ist unbelegt**.
- **Destatis GENESIS**: nur Weiterleitungsseite gelesen; Tabellen und Zugang **nicht geprüft** (nach meinem Wissen ist für die API eine Registrierung nötig – **unbelegt**).
- **CBS (Niederlande)**: Katalog erreichbar, aber nur zwei Tabellen zu „glastuinbouw“ (biologische Schädlingsbekämpfung) – keine Preis- oder Handelsreihe zu Blumen gefunden.
- **Eurostat Erzeugung/Preise Zierpflanzen**: im Katalog nur die Agrarstruktur-Erhebung (`ef_lus_allcrops`, Hektar je Kultur, Erhebungsjahr 2023) – **kein Frühwarn-Datensatz**.
- **Erde/Torf/Substrate**: keine offene Preis- oder Mengenquelle gefunden. Der Eurostat-Erzeugerpreisindex für Torfgewinnung (NACE B0892) wurde **nicht geprüft**.
- **Pflanzenschutzmittel**: keine Preisdaten.
- **ZVG, AMA, Statistik Austria**: nicht erreichbar bzw. keine Zierpflanzen-Daten belegt.

## Was ein Bereich „Blumen und Pflanzen“ heute leisten könnte
**Lage statt Preise**: Anbau- und Kostenrisiko (Wetter, Energiekosten, Dünger), Lieferrisiko der Importländer, **Außenhandelsverlauf** (z. B. Einfuhr von Schnittblumen nach DE/AT, aufgeteilt nach Herkunftsland – sinkende Mengen aus einem Land = Hinweis auf Lieferproblem, mit ~3 Monaten Verzug) und Logistik (Luftfracht-Drehkreuze).
**Nicht möglich**: „Der Preis für Rosen steigt um x %“ – dafür fehlt eine offene Quelle. Das muss auf der Seite ehrlich als Datenlücke stehen.

## Empfehlung
1. Warengruppen in der Lieferantenliste (erledigt, 12.12.).
2. Als Nächstes **kein neues, großes Radar**, sondern ein kompakter Bereich **„Gartenbau“ im Rohstoff-Radar** mit: Dünger (vorhanden, Eurostat-Index ergänzen), Energiekosten für Gewächshäuser (Verweis), **Einfuhrverlauf Blumen und Pflanzen** (neu, Eurostat Comext) und Wetter/Länder-Hinweise. Aufwand: mittel. Methodik versioniert, wie bei den anderen.
3. Parallel mit den Gärtnerei-Kunden klären, welche Preisquelle sie ohnehin nutzen (AMI, FloraHolland) – ein späterer Import eigener Preise wäre dann möglich.
