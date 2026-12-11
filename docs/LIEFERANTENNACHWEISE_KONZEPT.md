# Lieferanten-Nachweise & Scorecard – Konzept (Entwurf zur Freigabe)

Anlass: Vergleich mit TraceGains (Dokumenten- und Qualitätsverwaltung). Wir bauen **nur den kleinen, SCRM-nahen Teil** nach und bleiben beim Alleinstellungsmerkmal „Außenlage mit Quelle und Stand“.

## Was der Nutzer bekommt
1. **Nachweise je Lieferant** (z. B. IFS, BRC, Bio, GlobalGAP, ISO 9001, Haftpflichtversicherung, Vertrag): Art, Aussteller, Nummer/Bezeichnung, **gültig bis**, Notiz.
2. **Ablauf-Alarm**: 60 / 30 / 7 Tage vorher und bei Ablauf – als Hinweis auf der Seite, im Wochenbriefing und im Lage-Alarm (bestehende Technik). Abgelaufen = deutlich markiert, nie stillschweigend „ok“.
3. **Scorecard je Lieferant** (eine Seite, eine Zeile Kernaussage): Außenlage (heutige Stufe + Verlauf) · Nachweise (vollständig / läuft bald ab / abgelaufen / nicht erfasst) · eigene Notiz · Ersatz vorhanden.
4. **Nachweis-PDF** „Risikobewertung Lieferant X“ mit Quelle und Stand (für Audits), aufbauend auf dem bestehenden PDF-Export.

## Wer sieht was (Entscheidung des Auftraggebers vom 11.12.)
- **Jeder sieht nur seine eigenen Eingaben. Teilen zwischen Nutzern gibt es nicht** – weder freiwillig noch „für alle“.
- Fremde Lieferanten-/Nachweis-Nummern verhalten sich wie nicht vorhanden (404). Auch Verwalter (Admin) sehen private Einträge nicht.
- Nachweise und Notizen sind Eingaben des Nutzers, nicht geprüft, und fließen nie in die Risikostufe ein.
- Löschen: Der Nutzer kann Einträge löschen; mit dem Lieferanten oder dem Konto verschwinden auch die Nachweise.

## Bewusst nicht enthalten
- Keine Datei-Uploads in Stufe 1 (nur Angaben; spart Virenprüfung, Speicher, Datenschutz). Später möglich.
- Kein Qualitätsmanagement (CAPA, Audit, Rezeptur, Spezifikation) und kein eigenes Lieferantennetzwerk.
- Keine KI-Prüfung von Zertifikaten.

## Technik (Skizze)
- Tabelle `supplier_documents` (`user_id`, `supplier_id`, `type`, `issuer`, `reference`, `valid_until`, `note`, Zeitstempel). Zugriff nur über `user_id`-Filter.
- `SupplierDocs` (reine Funktion): Status je Nachweis aus Datum und Schwellen aus `config/supplier.php` (60/30/7 – versioniert, CHANGELOG).
- Alarm über bestehenden `LevelAlertRunner`-Weg, Briefing-Abschnitt „Nachweise“.
- Tests zuerst: Privatsphäre (fremder Nutzer und Admin sehen nichts), Fristen-Status, Alarm, PDF, Englisch, Rauchtest.
- Aufwand: mittel (ca. 1 Arbeitsschritt wie Logistik Schritt 2A).

## Reihenfolge nach Freigabe
Gebaut (11.12.): Nachweise + Fristen + Privatsphäre, Erinnerungs-Mail und Briefing, Scorecard-Seite + PDF.

Mockup: `docs/mockups/lieferanten-nachweise.html` (Beispieldarstellung).
