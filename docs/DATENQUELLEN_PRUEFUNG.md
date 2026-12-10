# Weitere Datenquellen – Prüfung vom 11.12.2026

Legende: **✔ getestet** (Abruf aus unserer Umgebung geklappt) · ◐ gefunden, nicht getestet/Bedingungen offen · ✖ nicht frei bzw. nicht erreichbar.

## Neu angebunden heute
| Quelle | Inhalt | Verwendung |
|---|---|---|
| ✔ **Weltbank WGI – Rechtsstaat und Korruptionskontrolle** | Jahreswerte je Land | Lieferanten: neue Dimension „Rechtsstaat und Korruption“ (Methodik 1.1.0) |
| ✔ **Weltbank Logistics Performance Index** (Logistikleistung 1–5, zuletzt 2023) | Qualität von Zoll, Infrastruktur, Sendungsverfolgung je Land | Lieferanten → Länder: nur Anzeige |

## Gut verwendbar, noch nicht angebunden
| Quelle | Inhalt | Status | Nutzen / Aufwand |
|---|---|---|---|
| ✔ **USGS Erdbeben** (GeoJSON, 7 Tage, M4.5+) | weltweite Erdbeben | frei, ohne Anmeldung | ergänzt GDACS bei Naturereignissen (Lieferanten) – klein |
| ✔ **Eurostat Güterverkehr Straße** (`ttr00005` u. a.) | Verkehrsleistung je Land (jährlich/quartalsweise) | frei | Kontext für Logistik – klein, geringer Nutzen |
| ✔ **DWD Open Data Warnungen** (CAP) | Wetterwarnungen Deutschland, genauer als MeteoAlarm | frei | Logistik/Obst: genauere Warnungen DE – mittel |
| ◐ **FAO Food Price Index** | Weltnahrungsmittelpreise monatlich | Seite erreichbar, Datei-Adresse nicht gefunden | Obst & Gemüse/Rohstoffe: Kontext – klein, sobald Adresse bekannt |
| ◐ **Statistik Austria Open Data** (Erzeugerpreise AT im Detail) | feinere Materialpreise AT | Adresse nicht gefunden | Materialien: Detail Österreich |

## Mit kostenloser Registrierung (Ihre Aktion)
| Quelle | Inhalt | Radar |
|---|---|---|
| ASFINAG (persönlicher Link) | Straße Österreich | Logistik Schritt 3 |
| opentransportdata.swiss | Straße/Bahn Schweiz | Logistik Schritt 3 |
| **GIE AGSI+** (Gasspeicher EU) – Zugriff ohne Schlüssel verweigert | Füllstand Gasspeicher je Land | **Energie** (Gasspeicher fehlt heute) |
| **ENTSO-E Transparency** | Strom: Erzeugung, Last, Netz, Kraftwerksausfälle | Energie |
| Destatis GENESIS | Erzeugerpreise Deutschland im Detail | Materialien |
| NASA FIRMS | Waldbrände weltweit (Satellit) | Lieferanten/Obst |
| UN OCHA ReliefWeb (neue API v2, Anwendungsname freizugeben) | humanitäre Lagen/Katastrophen | Lieferanten |

## Nicht frei oder nicht nutzbar
| Quelle | Grund |
|---|---|
| ✖ GDELT, UCDP (Konflikte) | aus unserer Umgebung nicht erreichbar; UCDP ggf. mit Token |
| ✖ ACLED (Konflikte) | Registrierung, kommerziell kostenpflichtig |
| ✖ OpenSanctions | frei nur nicht-kommerziell; kommerziell Lizenz |
| ✖ EU Safety Gate (Produktwarnungen) | Schnittstelle antwortet nicht auf einfache Abfragen; später prüfen |
| ✖ CO₂-Tagespreis, PMI, Stahl-/Schrott-/Chip-Tagespreise, Frachtraten, Bonität | kostenpflichtig |
| ✖ Transparency International CPI | Datei unter Namensnennung/ohne Bearbeitung; für automatische Nutzung Lizenz klären (Weltbank-Korruptionskontrolle deckt den Zweck ab) |

## Empfehlung
1. **Sofort:** erledigt (Rechtsstaat/Korruption, Logistikleistung).
2. **Klein, ohne Anmeldung:** USGS-Erdbeben zu den Naturereignissen im Lieferanten-Radar; danach DWD-Warnungen.
3. **Für Sie (je 2 Minuten):** GIE-AGSI-Schlüssel (schließt die Lücke „Gasspeicher“ im Energie-Radar) und ENTSO-E-Zugang.
4. FAO-Index, sobald die Datei-Adresse gefunden ist.
