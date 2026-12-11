# Pilotkunden und Interviews – Leitfaden (Entwurf)

Ziel: Wir kennen die **Kaufkriterien nicht aus erster Hand** (Wettbewerber-Prüfung, 11.12.). 3–5 Gespräche à 30 Minuten klären, **wofür jemand zahlen würde** – bevor wir weitere Funktionen bauen.

## Wen fragen (Zielprofil)
- Einkauf, Supply-Chain- oder Qualitätsleitung in **DACH-Unternehmen mit 50–1.000 Mitarbeitenden** (zu klein für Prewave/Resilinc, zu groß für „Excel und Bauchgefühl“).
- Mindestens je ein Kontakt aus: (a) Lebensmittel-/Frischwaren-Handel oder -Verarbeitung, (b) produzierende Industrie mit Importen aus Asien/Osteuropa, (c) Logistik-/Speditionsumfeld.
- Nicht: Konzerne mit eigener Risikoabteilung, Berater (verzerrt die Antworten).

## Einladung (Vorschlag, kurz)
> Betreff: 30 Minuten Rückmeldung zu einem neuen Lieferketten-Frühwarntool?
>
> Guten Tag [Name], wir haben mit CHECKALL Intelligence (checkall.at) ein Werkzeug gebaut, das für Ihre Lieferanten, Strecken und Rohstoffe zeigt, wo gerade etwas auffällt – mit Quelle und Stand, ohne Projekt. Wir suchen 3–5 Einkäufer:innen, die es 2 Wochen kostenlos ausprobieren und uns ehrlich sagen, was fehlt. Kein Verkaufsgespräch. Hätten Sie 30 Minuten?

## Ablauf (30 Minuten)
1. **Einstieg (5 Min.)** – Wie erfahren Sie heute, dass bei einem Lieferanten/auf einer Strecke etwas schiefgeht? Beispiel aus den letzten 12 Monaten (was war es, wie früh, was hat es gekostet)?
2. **Heutige Lösung (5 Min.)** – Was nutzen Sie (Excel, Nachrichten, Berater, Software)? Was kostet das (Zeit/Geld)? Was nervt?
3. **Vorführung (10 Min.)** – Nur: Lieferanten per Excel importieren → „Heute“ → Scorecard. Nicht erklären, **beobachten**: Wo zögert die Person? Was versteht sie nicht? (Schweigen aushalten.)
4. **Wert und Preis (5 Min.)** – Was davon würden Sie wöchentlich nutzen? Was müsste dazukommen, damit Sie zahlen? Ab welchem Preis wäre es „zu teuer“, ab welchem „zu billig, da stimmt was nicht“?
5. **Abschluss (5 Min.)** – Wer müsste noch zustimmen (IT, Datenschutz, Einkaufsleitung)? Dürfen wir in 2 Wochen nachfragen?

## Fragen, die wir beantwortet haben wollen
- Ist **Länderebene** (ohne Firmendaten) für Sie nützlich – oder ein K.-o.-Kriterium (Insolvenz, Cyber, Tier-2)?
- Brauchen Sie **Ereignisse beim Lieferanten** (Streik, Brand) – wie schnell, über welchen Kanal (Mail, Teams, App)?
- Wie wichtig sind **Lieferkettengesetz/EUDR**-Nachweise – wer macht das heute, womit?
- **Excel-Import** – wie viele Lieferanten haben Sie; war die Vorlage verständlich; was hat gestört?
- **Datenschutz/Sicherheit:** Was fragt Ihre IT (ISO 27001, Hosting, AV-Vertrag)?
- **Wer nutzt es** – eine Person oder ein Team (Firmenkonto)?
- Was fehlt, damit Sie es **Ihrer Chefin zeigen** würden?

## Auswerten (nach jedem Gespräch, 5 Zeilen)
| Frage | Antwort |
|---|---|
| Schmerz (konkretes Beispiel) | |
| Heutige Lösung und Kosten | |
| Stärkstes „Wow“ / größte Hürde | |
| Preisanker (zu teuer / angemessen / zu billig) | |
| Würde testen? zahlen? Wer entscheidet? | |

**Entscheidungsregel:** Nennen ≥ 3 von 5 dieselbe fehlende Funktion als Kaufbedingung, kommt sie als Nächstes. Nennt niemand Firmendaten als K.-o., bleiben wir bei Länderebene. Preisanker fließen in `docs/PREISMODELL.md`.

## Technik für Pilotphase
- Konten nur auf Anfrage (keine Selbstregistrierung); Radare je Pilotkunde freischalten, Testzeitraum 14 Tage notieren.
- **Rückmeldung** direkt in der Anwendung (Hilfe → Rückmeldung, Fuß „Rückmeldung“): geht als Mail an die Verwalter und wird gespeichert.
- Persönliche Daten aus den Gesprächen nur in Ihren eigenen Notizen, nicht im Repository.
