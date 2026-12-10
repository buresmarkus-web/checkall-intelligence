# Plattform aus Kunden- und SCRM-Sicht (Supply Chain Risk Management) – Prüfung vom 11.12.2026

SCRM = Lieferketten-Risikomanagement: **Risiken erkennen → bewerten → Maßnahmen festlegen → überwachen → dokumentieren.** Gefragt wird: Kann ein Einkäufer, Risikomanager oder Nachhaltigkeitsbeauftragter damit arbeiten – und versteht er es ohne Einschulung?

## 1. Was die Plattform für SCRM schon leistet
| SCRM-Schritt | Was wir bieten |
|---|---|
| **Erkennen** | fünf Radare (Obst & Gemüse, Rohstoffe/Materialien, Energie, Logistik, Lieferanten), Weltlage der Länder, Wirtschaftslage |
| **Bewerten** | feste, versionierte Regeln (Methodik), Stufen mit Begründung, **„Unklar“ statt Entwarnung**, Handlung aus Lage × Wichtigkeit |
| **Betroffenheit** | Meine Strecken, Meine Lieferanten, Meine Rohstoffe: nur das, was den Kunden betrifft; „Ersatz vorhanden“ senkt die Dringlichkeit sichtbar |
| **Szenarien** | „Was, wenn dieser Knoten/dieses Land ausfällt?“ – ohne Prognose |
| **Maßnahmen** | Vorschläge je Handlung und eigene Liste mit Verantwortlichem, Termin, Status, Teilen |
| **Überwachen** | Lage-Alarm per E-Mail, Wochenbriefing, Verlauf je Lieferant/Strecke |
| **Dokumentieren/Berichten** | PDF/CSV mit Quellen, Stand und Methodik; „Keine erfundenen Zahlen“ |
| **Nachvollziehbarkeit** | Jede Zahl mit Quelle und Stand, Datenlücken benannt, KI nur mit Beleg |

## 2. Lücken aus SCRM-Sicht (nach Nutzen geordnet)
| # | Lücke | Warum wichtig | Vorschlag | Aufwand |
|---|---|---|---|---|
| 1 | **Lieferanten per Excel/CSV importieren** | Einkaufsabteilungen haben 50–500 Lieferanten; Einzeleingabe schreckt ab | Import mit Vorlage (Name, Land, Ort, Ware, Wichtigkeit, Ersatz); Fehlerbericht je Zeile | klein |
| 2 | **Risikoregister (ein Export über alle Bereiche)** | Audits, Lieferkettengesetz (LkSG/CSDDD) und Geschäftsführung wollen *eine* Liste: Risiko · Ursache · Auswirkung · Wahrscheinlichkeit (Stufe) · Verantwortlicher · Maßnahme · Status · Datum | Excel/PDF „Risikoregister“ aus Lage + Maßnahmen + Verlauf | mittel |
| 3 | **Firmenkonto mit mehreren Benutzern** | SCRM ist Teamarbeit; heute gehören Lieferanten/Strecken einem Konto | Firma → Benutzer; gemeinsame Lieferantenliste, Rollen (lesen/bearbeiten) | mittel–groß |
| 4 | **Mehr Angaben je Lieferant (freiwillig)** | Auswirkung = Betroffenheit × Abhängigkeit: Einkaufsanteil, Lagerreichweite (Tage), mehrere Standorte, Kategorie | optionale Felder; Handlung berücksichtigt Lagerreichweite | mittel |
| 5 | **Sorgfaltspflichten (LkSG/CSDDD)** | Dimension „Rechtsstaat und Korruption“ ist seit Methodik 1.1.0 drin; es fehlen Menschenrechts-/Umweltindikatoren | prüfen, welche freien Länderindizes es gibt (siehe Datenquellen-Prüfung) – **keine Rechtsberatung** | mittel |
| 6 | **Änderungsprotokoll („Was hat sich seit …?“)** | Nachweis für Audits, Übergabe im Team | Verlauf je Lieferant/Strecke als Protokoll mit Datum und Grund | klein–mittel |
| 7 | **Schnittstelle (CSV-Abruf per Link/API)** | Anbindung an ERP/BI später | gesicherter Abruf der eigenen Daten | mittel |
| 8 | **Mehrstufige Lieferketten** (Lieferanten der Lieferanten) | SCRM-Standard, aber ohne Kundendaten nicht belastbar | bewusst nicht im Umfang | – |
| 9 | **Finanz-, Cyber-, ESG-Firmenrisiko** | gehört zu SCRM, Daten nur kostenpflichtig | bewusst nicht im Umfang; klar benannt | – |

## 3. Verständlichkeit (Kundensicht) – Prüfung und Maßnahmen
| Befund | Maßnahme (erledigt am 11.12.) |
|---|---|
| Begriffe „Lage“, „Handlung“, „Datenlücke“, „Unklar“, „Beta“ ohne Erklärung | **Hilfe-Seite** (oben im Menü) und aufklappbare **Legende „Was bedeuten die Stufen und die Handlung?“** auf allen fünf Heute-Seiten |
| Leere Seiten wirken wie Fehler | Leere Zustände erklären, was zu tun ist („Lieferanten eintragen ›“); Lieferanten-Seite mit Kasten „So einfach geht es“ |
| „Unklar“ könnte als „alles gut“ gelesen werden | überall „keine Entwarnung“ dazu; Legende hebt es hervor |
| Mehrere Radare gleichzeitig wirken komplex | Startseite mit **Erste Schritte** und **Gesamtlage**; Reiter je Radar wischbar |
| Offen | Kurze Videoanleitung/Rundgang im Produkt; Rückmeldeknopf „Das verstehe ich nicht“ je Seite |

## 4. Empfehlung
1. **Excel-Import für Lieferanten und Strecken** (Lücke 1) – größter Hebel für die Einführung bei echten Einkaufsabteilungen.
2. **Risikoregister-Export** (Lücke 2) – macht die Plattform für Audits und Sorgfaltspflichten brauchbar.
3. **Optionale Zusatzfelder** je Lieferant (Lücke 4) – dann wird aus „Standortlage“ eine echte Betroffenheit.
4. Firmenkonto (Lücke 3) erst, wenn der erste Kunde mit mehreren Nutzern kommt.
