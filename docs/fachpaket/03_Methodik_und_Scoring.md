# 03 – Methodik und Scoring (Spezifikation, Stand Methodik v2.0)

Dies ist die vollständige Rechenlogik des Altsystems, so beschrieben, dass sie ohne den alten Code nachgebaut werden kann.
Der ausführliche Text der Methodik-Seite (für Anwender) steht in `methodik-seite-volltext.md`.
Alle Konstanten sind **konfigurierbar** anzulegen (Altsystem: fest im Code – das war eine Schwäche).

Referenz im Altcode: `includes/scoring.php` (`frr_compute_alle_ergebnisse()` ist die Hauptfunktion).

---

## 1. Grundidee

- **Gegenstand:** 60 Sorten (`daten/produkte.json`), je Sorte ein **Gesamtrisiko 0–10** entlang Feld → Transport → Lager → Filiale für Österreich.
- **Aktive Region je Sorte:** Ist die Sorte in Österreich gerade in Saison (Status `ernte`, `lager`, `saison`) **und** meldet die amtliche Statistik eine AT-Ernte > 0 t,
  gilt die österreichische Anbauregion (`region_at`). Sonst gilt die Import-Herkunftsregion (`region_import`). Das bestimmt Wetter, Warnungen, Ereignisse, Währung, Distanz.
- **Saison-Status** je Monat (`frr_saison_status`): Liste der AT-Saison-Monate; liegt der Monat in der Liste, gilt `ernte`, wenn er im ersten Drittel (Index/Länge < 0,35) liegt,
  sonst `lager` (Lagerware) bzw. `saison`; liegt er außerhalb: `zwischensaison`; Sorten ohne AT-Saison: `import`.
- **Plausibilitätsprüfung Anbau (Pflicht):** Meldet Eurostat `apro_cpsh1` für die Kultur keine AT-Ernte (0 t), wird auf Import-Herkunft umgestellt, mit Hinweis (z. B. Kiwi).
- **Herkunftshinweis Zwischensaison:** Stammten im Vorjahresmonat weniger als **5 %** der AT-Importe dieser Ware aus dem Land der Importregion, steht ein Hinweis „Bewertung in dieser Jahreszeit unsicher“.

## 2. Die sechs bewerteten Dimensionen (Gesamtscore)

| Dimension | Max. | Berechnung | Ampel (grün ≤ / gelb ≤) |
|---|---|---|---|
| **Wetterwarnungen** | 4 | GeoSphere: aktive Warnung heute = +2 (nur AT-Anbau). MeteoAlarm: höchste Schwere Moderate +1 / Severe +2 / Extreme +3. Summe max. 4. **Datenlücke** (Score `null`), wenn keine Warnquelle belastbar (kein MeteoAlarm-Land, Abruffehler, keine Region). **Ersatz:** beobachtetes Wetter (Frost/Hitze ≥ 35 °C/Sturm), Stufe 0–2 gedeckelt, Kennzeichnung „Beobachtung“ | 1 / 2 |
| **Globale Ereignisse** | 4 | je GDACS-Ereignis im Herkunftsland (Orange 1, Rot 2), Summe max. 4, **× 0,5** | 0,5 / 1,5 |
| **Importabhängigkeit & Verfügbarkeit** | 5 | HHI × 5 (HHI = Σ Anteil² über alle gemeldeten Comext-Partner, 0–1). Ohne Comext: Saison-Wert × 2 (`ernte` 0, `saison` 0, `lager` 1, `zwischensaison` 2, `import` 1) | 1,7 / 3,3 |
| **Preise & Kosten** | 4 | `|HICP-Veränderung z. Vorjahr %| / 4` + Wechselkurs-Teilwert (0–3) + Strom-Teilwert (0–3) × (Lagerware 1,0 / Frischware 0,4), gedeckelt auf 4 | 1,3 / 2,7 |
| **Logistik & Transit** | 4 | Distanz Wien ↔ Importregion (Haversine): < 1000 km = 0, < 3000 = 1, < 6000 = 2, sonst 3; **+2 bei Nicht-EU**; **+1 bei Italien-Route (Brenner-Achse)**; nur wenn Import/Zwischensaison; Deckel 4 | 1 / 3 |
| **Qualität & Lebensmittelsicherheit** | 3 (rechnerisch + Zuschläge) | Haltbarkeit (kurz 2, mittel 1, lang 0) + 1 bei Hitze ≥ 30 °C in Wien + EPPO-Zuschlag (max. 1,0) + RASFF-Zuschlag (max. 0,5) | 1 / 2 |

**Nicht im Score (bewusst):** KI-Wetterforecast (AIFS/EC46) – informativ; Agrardürre – dauerhaft Datenlücke (Quelle nicht abfragbar).

### Gesamtrisiko (0–10)

```
gewicht_verfuegbar = Σ dim_max   über alle Dimensionen mit Score ≠ null
gesamt            = Σ score      über dieselben Dimensionen
skalierung        = Σ aller dim_max / 2,2          (= 24 / 2,2)
gesamt_norm       = min( 10 ,  gesamt / gewicht_verfuegbar × skalierung ),  gerundet auf 0,1
```

- Der Skalierungsfaktor ist so gewählt, dass bei vollständigen Daten dasselbe Ergebnis wie in Methodik v1 herauskommt, damit die empirisch kalibrierten Ampelschwellen gelten.
- **Ampel Gesamtrisiko:** grün ≤ **2,7**, gelb ≤ **4,4**, rot darüber. Kalibriert an 3.920 echten Snapshots über 98 Zyklen (Wertebereich 0,7–5,4, Median 3,2): 2,7 markiert die ruhigsten ~28 %, 4,4 die schlechtesten ~6 %.
  **Feste** Schwellen, kein Prozentrang je Zyklus (sonst wirkt eine echte marktweite Krise „normal“).
- **Skala-Hinweis in der Oberfläche:** „Skala 0–10 · gelb ab 2,7 · rot ab 4,4“. Der Höchstwert 10 würde voraussetzen, dass alle Dimensionen gleichzeitig am Maximum stehen – real liegen Werte deutlich darunter
  (der Auftraggeber hatte gefragt, „wie weit das geht“ – das gehört sichtbar erklärt).
- **Haupttreiber:** Dimension mit dem höchsten Anteil `score / dim_max`, nur wenn Anteil > 0,2; sonst „stabil“. Dazu ein sprechender Detailtext aus echten Werten (Warntext, GDACS-Ereignisname, Importanteil, Kurs-/Strom-/Preisveränderung, Distanz, EPPO-Meldung).
- **Zeithorizont** (Kategorie, keine Tagesangabe): Wetter/Ereignisse = Jetzt (0–7 Tage); Logistik/Preise = Kurzfristig (1–3 Wochen); Importabhängigkeit/Qualität = Ausblick (4–8 Wochen).
- **Datenabdeckung:** Anteil der 6 Dimensionen mit Score ≠ null: ≥ 90 % „Hoch“, ≥ 60 % „Mittel“, sonst „Eingeschränkt“; Ersatzquellen (Beobachtung) werden genannt.
- **Trend:** Vergleich mit dem Stand vor 24 h aus der Snapshot-Tabelle (▲/▼/▬); 30-Tage-Vergleich; 14-Tage-Verlauf (Tagesmittel).

### Methodik-Versionierung
Bei jeder Änderung der Formel `FRR_METHODIK_VERSION` erhöhen und 14 Tage lang einen Hinweis zeigen („Methodik v2.0 seit …“). Alte Zeitreihen nicht stillschweigend mit neuer Formel mischen.

## 3. Geschäftsgewicht (1–5)

- Pro Sorte manuell setzbar. **Startwert automatisch** (nur für Sorten ohne Eintrag, überschreibt nie manuelle Werte):
  Perzentil des AT-Importwerts (Comext, Monatswert × 12) und Perzentil der AT-Erntemenge (Eurostat, Tonnen) innerhalb der 60 Sorten, gemittelt (wenn beide vorhanden);
  Bucket: ≥ 0,8 → 5, ≥ 0,6 → 4, ≥ 0,4 → 3, ≥ 0,2 → 2, sonst 1. Die Herleitung wird als Text („Automatisch hergeleitet aus …“) gespeichert und angezeigt.
- **Priorität (alt)** = Gesamtrisiko × Geschäftsgewicht. Sortierung der Listen nach Priorität, nicht nach reinem Risiko (damit riskante Nischensorten wichtige Hauptsorten nicht verdrängen).
- **Gewichte je Nutzer:** im Altsystem *global* (ein Wert für alle). Gewünscht war „Gewichte je Nutzer mit Standard-Rückfall“ – im Neubau von Anfang an so bauen.

## 4. Business Impact Score (0–100)

```
marktgroesse      = (geschaeftsgewicht − 1) / 4                           Gewicht 0,40
konzentration     = HHI   (fehlt HHI: 0,5 neutral, nie erfinden)           Gewicht 0,25
saison            = ernte/saison 1,0 · lager 0,7 · zwischensaison 0,5 · import 0,4    Gewicht 0,15
substituierbarkeit= 1 − min(1, Anzahl bewerteter Alternativherkünfte / 3)  Gewicht 0,20
score = round(100 × clamp(Σ Gewicht × Faktor, 0, 1))      Stufe: ≥ 70 hoch · ≥ 40 mittel · sonst niedrig
```
Hinweistext Pflicht: „Ohne interne Unternehmensdaten (Absatzmenge, Umsatzanteil, Werbeplanung) proxy-basiert …“ – es ist **keine Umsatzmessung**.
Alternativen je Sorte: `daten/alternativen_map.json`; Alternativen werden live bewertet: `vergleichswert = min(10, (Wetterscore × 1,0 + Transportscore × 1,3) / 2,0)`.

## 5. Decision Priority Score (0–100)

```
decision_priority = round( (gesamtrisiko / 10) × (business_impact / 100) × 100 )
Stufen: ≥ 70 „Sofort prüfen“ (rot) · ≥ 50 „Hohe Aufmerksamkeit“ (orange) · ≥ 30 „Beobachten“ (gelb) · sonst „Normal“ (grün)
```
Schwellen konfigurierbar. Confidence = der **schwächere** Wert aus Datenabdeckung des Risikos und Confidence des Business Impact.

## 6. Confidence-Indikator

`Anteil realer Signale / Gesamtsignale`: ≥ 90 % **Hoch**, ≥ 50 % **Mittel**, sonst **Eingeschränkt** (bei Datenabdeckung der Dimensionen gelten 90/60).
Fehlende Signale werden neutral gewertet (z. B. HHI unbekannt → 0,5) oder senken das Label – **nie** ein stillschweigend „geschönter“ Score. Bei „Eingeschränkt“ steht direkt beim Score:
„Begrenzte Datenbasis – Empfehlung mit Vorsicht interpretieren“.

## 7. Quality Risk Score, Rollen-Tabs

- **Quality Risk (0–100):** Dimension Qualität (0–3), auf 0–100 skaliert; Basis immer vorhanden (Haltbarkeit + Wiener Filialtemperatur); optional angereichert um Live-Hitze und EPPO.
  Qualitätsauswirkungen („↑ Fäulnisrisiko“, „↓ Shelf-Life“) **nur bei konkretem Signal** (Hitze ≥ 30 °C, kurze Haltbarkeit, Strecke ≥ 5.000 km, neu regulierte EPPO-Meldung). Prüfparameter je Familie (z. B. Kernobst: Festigkeit/Brix/Druckstellen).
- **Rolle einer Sorte** aus dem Haupttreiber: Importabhängigkeit/Preise → **Einkauf**; Logistik/Wetter/Ereignisse → **Disposition**; Qualität → **QM**; sonst „gesamt“.
- **Rollen-Kennzahlen (0–100):** Beschaffungsrisiko = Importabhängigkeit/5; Preisrisiko = Preise/4; Verfügbarkeitsrisiko = Mittel aus Importabhängigkeit, Logistik, Wetter (je auf 0–1).
  Empfehlungen sind Textbausteine nach stärkster Dimension, formuliert als **Prüfhinweis** („Bestandsreichweite und offene Bestellungen prüfen“), ohne interne Bestandsdaten keine Mengenangaben.
- **Beste bewertete Alternative** nur anzeigen, wenn für Sorte/Saison tatsächlich eine bewertete Alternative vorliegt – keine Länder erfinden.

## 8. Hazard / Exposure / Vulnerability (nur Vorschau, ersetzt den Score nicht)

```
hazard        = min(1, (wetter + ereignisse + preise) / (4+4+4))
exposure      = min(1, (importabhaengigkeit + max(0, logistik − 1 bei Brenner)) / (5+4))
vulnerability = min(1, (qualitaet + 1 bei Brenner + Knappheit_Alternativen) / (3+1+1))     Knappheit: 0 Alt. = 1, 1 Alt. = 0,5, sonst 0
impact_potential = 0,6 × exposure + 0,4 × vulnerability
risk_v2 = min(10, 10 × hazard × impact_potential)
```
Wertvolle Einordnung: „strukturell fragil, aktuell aber ruhig“ (hazard < 0,15, impact_potential ≥ 0,5) trennt, was der additive Score vermischt. **Umstellung nur gestuft und nach Entscheidung des Auftraggebers.**

## 9. Aufmerksamkeit, Anomalie-Scan, Klumpenrisiko

- **„Was braucht heute Aufmerksamkeit?“:** bis zu 5 Sorten nach Priorität **plus** bis zu 3 Sorten mit starker Veränderung seit gestern (≥ 0,5 Punkte), jede Karte mit sichtbarem Aufnahmegrund; gibt es keine ausreichend bewegte Sorte, bleibt die Liste kürzer (nicht auffüllen).
- **Anomalie-Scan** (regelbasiert, nur echte Daten, ohne Score-Einfluss): (a) **Risiko-Sprung** ≥ 1,5 Punkte vom eigenen Tagesmittel der Vortage (mind. 5 volle Tage Historie; fehlt sie, Hinweis statt stillem Überspringen);
  (b) **AMA-Preissprung** ≥ 25 % **und** oberstes Dezil aller aktuell gemeldeten Wochenänderungen (dynamische Schwelle); (c) **Regionales Cluster** ≥ 3 Sorten derselben Herkunftsregion mit gleichzeitigem Risiko-Sprung.
- **Geografisches Klumpenrisiko je Region:** `exposure = Σ(Risiko × Gewicht × (0,5 + 0,5 × HHI)) / Σ(Gewicht × (0,5 + 0,5 × HHI))`.
- **Inlandsanteil (Selbstversorgung):** AT-Ernte ÷ (Ernte + Import − Export) in Tonnen, gleiches Jahr; Jahreswert, kein Marktabsatz; nur wenn belastbar, sonst Grund; Nettoexport separat. Kein Score.

## 10. Preislogik – Befund und offene Entscheidung (wichtig)

- Die Dimension Preise wertet **jede** Preisänderung als Risiko (Betrag), auch einen Rückgang. Der Auftraggeber vermutete, sinkende Preise bedeuteten Überschuss.
- **Test mit echten Daten** (AT-Erntemenge-Änderung vs. VPI-Gruppenpreis-Änderung, 2011–2025, 57 Paare): Korrelation nur **+0,11**, in 27 von 57 Fällen entgegengesetzte Richtung →
  **Preisrichtung zeigt nicht verlässlich Überschuss oder Knappheit.** Daher wurde entschieden (ausdrücklich: „baue das aktuell noch nicht ein“), die richtungsabhängige/gruppenbezogene Preiskomponente **nicht** zu bauen.
  Gruppenindizes (Statistik Austria) bleiben Referenz. Ein neuer Ansatz braucht zuerst Besprechung.

## 11. Hinweise für den Neubau

- Alle Schwellen, Gewichte, Deckel in **Konfiguration** (Datenbank oder Datei) mit Versionsnummer, nicht im Code verstreut.
- Jeder Score speichert **Eingangswerte + Methodikversion** mit (Reproduzierbarkeit, spätere Neuberechnung).
- Fehlende Eingänge **nie** als 0 speichern. Im Altsystem gab es noch drei Stellen, die genau das taten (Strompreis-, Wechselkurs- und Preisindex-Ausfall wurden als 0 gewertet statt als Lücke) – im Neubau von Anfang an als Lücke behandeln (siehe `06`).
