# Changelog CHECKALL Intelligence (Projekt, nicht Laravel-Gerüst)

Format: SemVer. Methodikänderungen werden zusätzlich in `docs/METHODIK_V3.md` begründet.

## Methodik 3.0.1 – 2026-12-06
- Lage-Wert wird als 0–100 ausgewiesen (einheitlich mit der Wichtigkeit). Berechnung und Schwellen unverändert.

## Zugänge im Admin – 2026-12-06
- API-Zugänge Dritter werden im Admin eingetragen (verschlüsselt, nur schreibend, nie angezeigt, aus Fehlermeldungen entfernt). Projektregel in `CLAUDE.md` entsprechend angepasst.

## FreshRadar Methodik 3.0.0 – 2026-12-06
- Neue Methodik: Lage (aktuelle Signale) und Anfälligkeit (dauerhafte Eigenschaften) getrennt; fünf Lagestufen in Worten; eine einheitliche Handlungsstufe aus Lage × Wichtigkeit; Lücken statt stiller Nullen; nur Kostenanstieg zählt als Preisrisiko; Importkonzentration über die letzten drei vollständigen Monate; „Gute Nachrichten“ je Sorte.
- Admin: „FreshRadar Übersicht“ (alle 60 Sorten, Detailfenster mit Quelle und Stand), „Datenquellen“ (Status, Internetseite, Zugang, manueller Abruf).
- Daten: Collector GDACS, MeteoAlarm, Wechselkurse, Strompreis, Comext-Importe, HICP-Preisindex, Erntemenge (Eurostat). Stammdaten: 60 Sorten, Regionen, Länder.
- Abruf per GitHub Actions (stündlich, nur fällige Quellen), Berechnung danach.
