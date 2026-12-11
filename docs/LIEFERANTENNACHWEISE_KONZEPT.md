# Lieferanten-Nachweise & Scorecard – Konzept (Entwurf zur Freigabe)

Anlass: Vergleich mit TraceGains (Dokumenten- und Qualitätsverwaltung). Wir bauen **nur den kleinen, SCRM-nahen Teil** nach und bleiben beim Alleinstellungsmerkmal „Außenlage mit Quelle und Stand“.

## Was der Nutzer bekommt
1. **Nachweise je Lieferant** (z. B. IFS, BRC, Bio, GlobalGAP, ISO 9001, Haftpflichtversicherung, Vertrag): Art, Aussteller, Nummer/Bezeichnung, **gültig bis**, Notiz.
2. **Ablauf-Alarm**: 60 / 30 / 7 Tage vorher und bei Ablauf – als Hinweis auf der Seite, im Wochenbriefing und im Lage-Alarm (bestehende Technik). Abgelaufen = deutlich markiert, nie stillschweigend „ok“.
3. **Scorecard je Lieferant** (eine Seite, eine Zeile Kernaussage): Außenlage (heutige Stufe + Verlauf) · Nachweise (vollständig / läuft bald ab / abgelaufen / nicht erfasst) · eigene Notiz · Ersatz vorhanden.
4. **Nachweis-PDF** „Risikobewertung Lieferant X“ mit Quelle und Stand (für Audits), aufbauend auf dem bestehenden PDF-Export.

## Wer sieht was (Entscheidung des Auftraggebers vom 11.12.)
- **Standard: privat.** Jeder Eintrag ist nur für den eigenen Nutzer sichtbar.
- **Freigabe je Eintrag** („Für alle freigeben“, jederzeit zurücknehmbar). Voreinstellung immer „privat“.
- **Was geteilt wird** (nur bei Freigabe): Lieferantenname, Land, Art des Nachweises, Aussteller, gültig bis. **Nie** geteilt: Notizen, Nummern, interne Bewertung, Einkaufsanteil, Ersatz-Angaben, der Name des Nutzers (anonym: „von einem Nutzer freigegeben“).
- Geteilte Angaben sind **Nutzerangaben, nicht geprüft**; das steht dabei. Sie fließen **nie** in die Risikostufe ein.
- Verwalter (Admin) sehen private Einträge **nicht**, nur Zahlen (Anzahl Nutzer/Einträge). Zugriffe nur im Rahmen der Datenschutzerklärung.
- Löschen: Der Nutzer kann Einträge löschen; bei Kontolöschung verschwinden auch freigegebene Einträge.
- **Offen (Ihre Entscheidung):** „Für alle“ = alle Nutzer der Plattform (so gebaut, da es noch kein Firmenkonto gibt). Kommt später das Firmenkonto, wird „für meine Firma“ als zweite Stufe ergänzt.

## Bewusst nicht enthalten
- Keine Datei-Uploads in Stufe 1 (nur Angaben; spart Virenprüfung, Speicher, Datenschutz). Später möglich.
- Kein Qualitätsmanagement (CAPA, Audit, Rezeptur, Spezifikation) und kein eigenes Lieferantennetzwerk.
- Keine KI-Prüfung von Zertifikaten.

## Technik (Skizze)
- Tabelle `supplier_documents` (`user_id`, `supplier_id`, `type`, `issuer`, `reference`, `valid_until`, `note`, `shared` bool, Zeitstempel). Zugriff nur über `user_id`-Filter; geteilte Sicht über eigene, schmale Abfrage ohne Notiz/Nummer/Nutzer.
- `SupplierDocs` (reine Funktion): Status je Nachweis aus Datum und Schwellen aus `config/supplier.php` (60/30/7 – versioniert, CHANGELOG).
- Alarm über bestehenden `LevelAlertRunner`-Weg, Briefing-Abschnitt „Nachweise“.
- Tests zuerst: Privatsphäre (fremder Nutzer sieht privat nichts, Admin auch nicht), Freigabe zeigt nur die erlaubten Felder, Fristen-Status, Alarm, PDF, Englisch, Rauchtest.
- Aufwand: mittel (ca. 1 Arbeitsschritt wie Logistik Schritt 2A).

## Reihenfolge nach Freigabe
1 Nachweise + Fristen + Privatsphäre → 2 Alarm + Briefing → 3 Scorecard + PDF.

Mockup: `docs/mockups/lieferanten-nachweise.html` (Beispieldarstellung).
