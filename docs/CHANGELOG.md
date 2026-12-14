# Changelog CHECKALL Intelligence (Projekt, nicht Laravel-Gerüst)

Format: SemVer. Methodikänderungen werden zusätzlich in `docs/METHODIK_V3.md` begründet.

## Euro-Wirkung bei Lieferanten – 2026-12-14
- Neues freiwilliges Feld **Jahreseinkauf in Euro** je Lieferant (Formular, Detailseite, Excel-Import/-Export, Vorlage mit Anleitung). Nur für den Eigentümer sichtbar.
- „Heute“ der Lieferanten zeigt **Einkaufsvolumen nach Lage**: wie viel Jahreseinkauf bei „Kritisch“/„Erhöht“ liegt, Verteilung nach Lage, größte betroffene Lieferanten. Reine Rechnung aus Kundenangabe und Lage – **keine Schadensprognose**; Lieferanten ohne Angabe sind eine Lücke („nicht mitgerechnet“), nie 0 €.
- Methodik (Lage/Handlung) unverändert; die Angabe beeinflusst die Lage nicht.

## Wochenbriefing je Markt – 2026-12-13
- Kunden mit mehreren Märkten (AT/DE/CH) wählen unter „Alarme → Wochenbriefing“, für welche Märkte sie das Briefing bekommen. **Je gewähltem Markt eine eigene E-Mail** (Markt im Betreff). Ohne Auswahl wie bisher nur der erste Markt.
- Briefing-Mail im Apple-Stil (große Überschrift, Karten je Bereich).

## Newsletter-Anmeldung (ohne Inhalt/Versand) – 2026-12-12
- **Anmeldung nach Double-Opt-in:** Eintrag „wartet“ → Bestätigungsmail → erst der Klick auf den Link aktiviert (7 Tage gültig; unbestätigte Adressen werden automatisch gelöscht). Einwilligung wird mit Zeitpunkt, Textfassung (`config/newsletter.php`), Herkunft und einem nicht umkehrbaren IP-Hash nachgewiesen.
- **Abmelden mit einem Klick:** Link mit stabiler Signatur (kann in jedem späteren Newsletter stehen), Knopf „Jetzt abmelden“ (Mail-Programme melden durch bloßes Prüfen des Links niemanden ab); zusätzlich Abmeldung per E-Mail-Adresse (Link per Mail, gleiche Antwort für bekannte/unbekannte Adressen).
- **Benutzer** schalten den Newsletter selbst in „Konto“ an/aus (kein zweites Bestätigen nötig, die Adresse ist durch die Anmeldung bestätigt).
- **Admin „Newsletter“** (Verwaltung): getrennt nach „Nur Newsletter“ und „Benutzer mit Newsletter“; Benutzerliste zeigt die Spalte „Newsletter“. Aktionen: Einladung (immer mit Bestätigung), Bestätigung erneut senden, abmelden, löschen, CSV nur der Angemeldeten.
- **Öffentliches Formular auf der Startseite ist AUS**, bis es im Admin freigegeben wird (Impressum und Datenschutzerklärung fehlen noch).
- Noch offen: Inhalt, Gestaltung und Versand des Newsletters (dort „List-Unsubscribe“-Kopfzeile ergänzen).

## Gartenbau im Rohstoff-Radar (Methodik 1.0.0) – 2026-12-12
- Neuer Reiter „Gartenbau“ (Rohstoffe): **Einfuhr von Schnittblumen, lebenden Pflanzen und Blumenzwiebeln** (Eurostat Comext, DS-045409, Wert in Euro, monatlich, ~3 Monate Verzug) je Markt (AT, DE) und Herkunftsland (NL, KE, EC, ET, CO, IT, DK, PL, BE) mit Vorjahresvergleich, Lage-Stufe, auffälligen Herkunftsländern und der Länder-Lage; dazu **Erzeugerpreisindex Düngemittel** (sts_inppd_m, C2015).
- Methodik `config/gartenbau_methodik.php`: 3-Monats- und 12-Monats-Rückgang zum Vorjahr; sinkende Einfuhr = Hinweis (nicht Ursache), steigende kein Risiko; zu wenig Verlauf/fehlender Monat/Vorjahr 0 = „Unklar“. Quelle `eurostat_gartenbau` (alle 3 Tage).
- Ehrlich als Datenlücke genannt: Marktpreise Schnittblumen, Topf-/Beetpflanzen, Erde, Pflanzenschutz; Schweiz (kein EU-Meldeland); Düngerpreise für Länder ohne Reihe (derzeit nur Deutschland belegt).
- Erklärseite, Hilfe, Vorübersetzung und Lizenzliste ergänzt. Grundlage: `docs/BLUMEN_PFLANZEN_DATEN.md`.

## Warengruppen Blumen/Pflanzen, Erde, Dünger – 2026-12-12
- Neue Warengruppen in der Lieferantenliste (und damit in den Excel-Dropdowns): „Blumen und Pflanzen“, „Erde und Substrate“, „Dünger und Pflanzenschutz“.
- Bei „Dünger und Pflanzenschutz“ verweist die Lieferanten-Seite auf die Düngerpreise im Rohstoff-Radar (Harnstoff, DAP, Kali, Rohphosphat; Weltbank, Monatswerte) und sagt ehrlich, dass es für Pflanzenschutzmittel keine Preisdaten gibt. Für Blumen/Pflanzen und Erde gibt es (noch) keine eigene Lage – nur die Ordnung nach Warengruppe.

## GDELT-Abruf robuster, Vorübersetzung erweitert – 2026-12-12
- **GDELT:** Verbindungs-Zeitüberschreitung auf 25 s, Antwortzeit 45 s, bei Verbindungsfehler ein zweiter Versuch nach Pause (vorher fiel der Abruf nach 10 s komplett aus). Die Problemmail für diese reine Hinweisquelle kommt erst nach einem Tag ohne Erfolg (`alert_after_minutes`); die Quelle bleibt als fehlerhaft sichtbar.
- **GDELT, Nachtrag:** Auf dem Server antwortete die Quelle trotz Pausen mit „HTTP 429“ (Abfragegrenze); Pause jetzt 10 s, Wartezeit vor dem zweiten Versuch 30 s.
- **Vorübersetzung:** Option `--nur-neue` (nur marktunabhängige Seiten), Verbindung wird im Workflow offen gehalten (Lauf brach nach ca. 5 Minuten ab; der Übersetzungsspeicher behält den Fortschritt).
- **Englisch:** Die Vorübersetzung (`freshradar:uebersetzen`, wöchentlich und von Hand) kannte die Seiten Logistik, Lieferanten, Rohstoff-Materialien, Startseite und Hilfe nicht – jetzt enthalten (marktunabhängig, je einmal). Neue Texte werden dadurch vorab übersetzt statt erst beim ersten englischen Aufruf.

## Seiten aufgeräumt (Lieferanten, Strecken, Startseite) – 2026-12-11
- **Listen schlank:** „Meine Lieferanten“ und „Meine Routen“ zeigen nur Name, Standort, Lage, Handlung, Nachweise und „Öffnen ›“ – nichts mehr wird seitlich abgeschnitten (auf dem Handy bleiben Lieferant/Strecke, Lage und „Öffnen“). Wichtigkeit, Ersatz, Einkaufsanteil, Lagerreichweite, Notiz, Alarm und Löschen stehen auf der Detailseite (Lieferant / Strecke).
- **Aufklappbare Bereiche** „Neuer Lieferant / Neue Strecke“ und „Excel-Import“ (offen, solange die Liste leer ist oder ein Fehler vorliegt).
- **„Bitte prüfen“ gebündelt:** ein Block je Eintrag mit allen Meldungen (statt je Meldung eine Zeile).
- **Eingabefelder** sichtbar abgesetzt (weißer Grund, feine Linie; vorher gleiche Farbe wie die Fläche) und einheitlich, auch Zahlenfelder; eigener deutscher Dateiknopf statt des Browser-Standards.
- **Startseite:** Überschrift „Ihre Radare“, durchgehend „Sie“ (stand „du“); fünf Kacheln in einer Reihe.
- **Sprache:** „Knoten“ heißt für Kunden jetzt „Station“ (Formular, Excel-Spalten „Station 1–6“, Meldungen, Hilfe); „Knoten 1–6“ in alten Dateien wird weiter gelesen.

## Logistik-Methodik 1.5.0: Länder von Start und Ziel – 2026-12-11
- Die Lage der Länder von **Start und Ziel** (Lieferanten-Radar: Naturereignisse, Reise-/Sicherheitshinweise, Stabilität, Rechtsstaat, Sanktionen) fließt wie ein Knoten in die Bewertung jeder Strecke ein: ruhig = ok, Beobachten, Erhöht, Kritisch; „Unklar“ = Datenlücke (benannt, macht die Strecke nicht besser). Gleiches Land zählt einmal.
- Absicherung: Stützen nur Länder die Strecke (Verkehrsträger „Unklar“, keine echten Knoten mit Messwerten), bleibt sie „Unklar“ – ruhige Länder allein sind keine Entwarnung; schlechte Länder zählen immer.
- Strecken ohne Start/Ziel (alte Einträge) bleiben unverändert und werden unter „Bitte prüfen“ zum Ergänzen gemeldet.
- Betrifft auch Lage-Alarm, Briefing und KI-Fakten der Strecken (gleiche Bewertung). Erklärseite, Hilfe und Quellenangabe im Fuß ergänzt. Mapping in `config/logisticsradar_methodik.php` (`country_nodes`).

## Datenprüfung der eingetragenen Lieferanten und Strecken – 2026-12-11
- Neuer Dienst `DataQuality`: prüft bereits vorhandene Einträge eines Kontos und sagt dem Kunden, was nicht passt – mit „Bearbeiten“-Link. „Korrigieren“ (Bewertung beeinträchtigt): unbekanntes Land, fehlender Name, Werte außerhalb des Bereichs, fehlender/ungültiger Start/Ziel der Strecke, Knoten, die es nicht mehr gibt oder nicht zum Verkehrsträger passen, unbekannter Verkehrsträger. „Hinweis“: Warengruppe/Produkt fehlt, Warengruppe nicht mehr in der Liste, Duplikate.
- Anzeige: Block „Bitte prüfen“ auf „Meine Lieferanten“ und „Meine Routen“ und ein Hinweis auf der Startseite (nur eigene Einträge).
- Verwaltung: auf den Übersichten Lieferanten/Logistik eine Zahlenübersicht (Konten, zu korrigieren, Hinweise) – keine Namen oder Inhalte.

## Logistik: Von/Nach und Excel-Dropdowns – 2026-12-11
- Strecken haben jetzt **Start und Ziel** (Land per Dropdown + Ort frei); der **Name** ist optional und wird sonst aus Von und Nach gebildet („Hamburg, Deutschland → Wien, Österreich“). Strecken sind nachträglich änderbar (Name anklicken); Start und Ziel erscheinen in der Tabelle, fehlende sind benannt.
- Excel-Vorlage Strecken neu: Verkehrsträger, Von Land/Ort, Nach Land/Ort, **Knoten 1–6** (je Zelle ein Dropdown, „Straße: A7“), Wichtigkeit – alles mit Dropdowns direkt in der Datei; Blatt „Listen“ ersetzt „Knoten“. Alte Einzelspalte „Knoten“ (mit Semikolon) wird weiter gelesen. Dateien ohne „Von Land“/„Nach Land“ werden mit klarer Meldung abgelehnt.
- Gemeinsame Länder-Erkennung `App\Support\CountryLookup` für beide Importe; Dropdown-Einbau `App\Support\XlsxValidation`.

## Zugangsanfragen: Mail an alle aktiven Administratoren – 2026-12-11
- Eine neue Zugangsanfrage löst die interne Meldung jetzt zusätzlich an alle aktiven Administratoren aus (bisher nur an das in der Server-Konfiguration eingetragene Postfach; fehlte es, kam keine Mail). Abschaltbar mit `FRESHRADAR_NOTIFY_ADMINS=false`.

## Lieferanten: Warengruppe, Bearbeiten, Excel-Dropdowns – 2026-12-11
- Neues Feld **Warengruppe** (feste Auswahlliste: Materialgruppen, Obst-/Gemüse-Gruppen, Verpackung, Energie, Textilien, Lebensmittel, Dienstleistung, Sonstiges) neben dem freien Feld **Produkt**; angezeigt in Tabelle, Länder-Seite, Szenario, Scorecard, Alarm-Auswahl, Wochenbriefing, PDF und CSV.
- Name, Land, Ort, Warengruppe und Produkt sind nachträglich **bearbeitbar** (Lieferanten-Seite → „Stammdaten ändern“); bisher ging das nicht.
- Excel-Vorlage mit **Dropdowns** (Land, Warengruppe, Wichtigkeit, Ersatz) und Zahlenprüfung (Anteil 0–100, Tage) direkt in der Datei; Blatt „Listen“ ersetzt „Länder“. Der Import prüft weiterhin jede Zeile.

## Hilfe ergänzt – 2026-12-11
- Neuer Abschnitt „Lieferanten und Strecken: Eingabe und Zusatzangaben“: Excel-Import, Einkaufsanteil, Lagerreichweite, Nachweise und Sorgfaltspflichten (Schwellen aus der Methodik-Konfiguration, keine festen Zahlen im Text).

## Lieferanten-Methodik 1.3.0: Einkaufsanteil und Lagerreichweite – 2026-12-11
- Zwei optionale Angaben je Lieferant (Formular, Scorecard, Import-Spalten): **Einkaufsanteil in %** und **Lagerreichweite in Tagen**. Leer = keine Wirkung.
- Regeln (`config/supplierradar_methodik.php`): Einkaufsanteil ab 30 % hebt die Wichtigkeit eine Stufe; Lagerreichweite ab 30 Tagen wirkt wie „Ersatz vorhanden“ (zusammen höchstens eine Stufe tiefer); unter 7 Tagen steigt die Dringlichkeit eine Stufe (nur Beobachten → Hohe Aufmerksamkeit → Sofort prüfen). Die Lage-Stufe selbst und „Unklar/Datenlücke“ bleiben unberührt.
- Jede Wirkung steht sichtbar bei der Dringlichkeit (Tabelle, Scorecard, PDF, CSV) und in „So wird bewertet“. Schwellen sind Startwerte.
- Importvorlage und Vorschau um die zwei Spalten erweitert (Zahlen werden geprüft: 0–100 %, ganze Tage).

## Quellen-Problemmail nennt den Fehlertext – 2026-12-11
- Die Mail „Datenquelle mit Problem“ enthält jetzt die letzte Fehlermeldung der Quelle (ohne Zugangswerte), damit die Ursache sofort erkennbar ist. Die Toleranz bleibt: Meldung erst, wenn zwei Abrufintervalle in Folge ohne Erfolg waren; je Quelle höchstens eine Mail pro Tag.

## Excel-Import für Strecken – 2026-12-11
- „Meine Routen“: Excel-/CSV-Vorlage (Blätter „Strecken“, „Anleitung“, „Knoten“ mit allen wählbaren Autobahnen, Häfen, Pegeln, Flughäfen), Upload, Vorschau, Bestätigung – wie beim Lieferanten-Import.
- Verkehrsträger auch als Lkw/Seefracht/Luftfracht/Bahn; mehrere Knoten je Zelle (Semikolon, Zeilenumbruch), Name oder Kürzel; Knoten, der zu einem anderen Verkehrsträger gehört, wird als solcher benannt; Tippfehler mit Vorschlag. Grenzen in `config/logistics.php` (`import`).
- Gemeinsamer Datei-Leser `App\Support\TableReader` für beide Importe. **Fehler behoben:** Spaltenüberschriften mit Umlauten (z. B. „Priorität“, „Verkehrsträger“) wurden nicht erkannt – jetzt in jeder Schreibweise.

## Startseite nachgezogen – 2026-12-11
- „Erste Schritte“: Konten mit Lieferanten-Radar (ohne Logistik) bekommen „Lieferanten eintragen – oder aus Excel hochladen“ statt des Rohstoff-Textes.
- Gesamtlage: Lieferanten-Radar ohne Lieferanten zeigt „Noch keine Lieferanten eingetragen“ mit Link (statt „Datenlücke“); bald ablaufende/abgelaufene Nachweise stehen unter „Ihre Nachweise“ (nur eigene).

## Rückmeldung in der Anwendung und Pilotkunden-Leitfaden – 2026-12-11
- Hilfe → „Rückmeldung“ (auch im Seitenfuß): Idee, Problem oder Frage senden; wird gespeichert (`feedback`) und per Mail an die Verwalter geschickt (nicht an den Absender); höchstens 5 je Stunde.
- `docs/PILOTKUNDEN_INTERVIEWS.md`: Zielprofil, Einladung, 30-Minuten-Ablauf, Fragen, Auswertungsbogen, Entscheidungsregel.

## Sorgfaltspflichten light (Lieferkettengesetz/EUDR) – 2026-12-11
- Neue Seite „Sorgfaltspflichten“ im Lieferanten-Radar: je Lieferant Länderrisiko (unsere Daten, mit „Datenlücke“ wo nötig) und die eigenen Nachweise Verhaltenskodex, Selbstauskunft, Risikoanalyse, EUDR-Nachweis (vorhanden / läuft ab / abgelaufen / fehlt); wichtigste Prüfung zuerst. Export als PDF und CSV.
- Neue Nachweisarten (mit „gültig bis“ = nächste Überprüfung) nutzen Erinnerung, Scorecard und Briefing der Nachweise.
- **Keine Rechtsberatung** (steht auf Seite und Export); bewertet werden Länder, nicht Firmen; Nachweise sind ungeprüfte Eigenangaben. Keine Gesetzestermine oder Schwellenwerte im Text (würden veralten).

## Nachrichten-Hinweise am Lieferantenstandort – 2026-12-11
- Neue Quelle `gdelt_news` (GDELT, Rolle „reference“): je Land mit Lieferanten bis zu 5 Schlagzeilen der letzten 3 Tage zu Streik, Brand, Unfall, Überschwemmung, Insolvenz – auf Scorecard und Länder-Seite, mit Link, Medium, Datum und Hinweis „ungeprüft“.
- Datenschutz: abgefragt werden nur Ländernamen, nie Lieferanten- oder Ortsnamen. Nur Schlagzeilen, die das Land nennen, nur http(s)-Links.
- Ehrlichkeit: Abruf fehlgeschlagen = **Datenlücke** (nie „keine Meldungen“); keine Wirkung auf die Lage-Stufe. Quellenangabe im Seitenfuß.

## Lieferanten-Import aus Excel/CSV – 2026-12-11
- Unter „Meine Lieferanten“: Excel-Vorlage zum Download (Blätter „Lieferanten“ mit Beispielzeilen, „Anleitung“, „Länder“), Upload (.xlsx oder CSV), **Vorschau vor dem Speichern**, Bestätigung.
- Prüfung je Zeile mit Zeile, Spalte, Eingetragenem und Hinweis, was zu tun ist; fehlerhafte Zeilen werden nicht übernommen, der Rest nach Bestätigung schon. Bereits vorhandene/doppelte Lieferanten werden übersprungen (Datei darf mehrfach hochgeladen werden).
- Robust gegen: Umlaute/Sonderzeichen/fremde Schriften, unsichtbare Zeichen, falsche CSV-Kodierung (Windows/UTF-8/BOM) und Trennzeichen, Titelzeilen über der Kopfzeile, Leerzeilen, Länder in deutsch/englisch/Kürzel/Tippfehler (mit Vorschlag), kaputte oder umbenannte Dateien, zu große Dateien. Nie eine Fehlerseite; unerwartete Fehler gehen ins Protokoll.
- Grenzen in `config/supplier.php` (`import`): 2 MB, 500 Zeilen je Datei, 500 Lieferanten je Konto. Datei wird nicht gespeichert; Vorschau nur in der eigenen Sitzung.
- Paket `openspout/openspout` jetzt ausdrücklich in `composer.json`.

## Lieferanten-Nachweise und Scorecard – 2026-12-11
- Je Lieferant eigene Nachweise (IFS, BRC, Bio, GlobalGAP, ISO, Versicherung, Vertrag …) mit „gültig bis“; Status gültig / läuft bald ab (≤ 60 Tage) / abgelaufen / noch nicht erfasst (nie stillschweigend „ok“).
- Erinnerungs-Mail an den Besitzer bei 60, 30, 7 Tagen und Ablauf (je Stufe einmal), Abschnitt im Wochenbriefing, Scorecard-Seite je Lieferant, Audit-PDF.
- **Privat:** jeder sieht nur seine eigenen Einträge (kein Teilen, auch nicht für Admins). Nachweise sind Nutzerangaben, nicht geprüft, ohne Einfluss auf die Lage. Warnstufen in `config/supplier.php` (`documents.warn_days`).
- Neue Tabelle `supplier_documents`, Feld `suppliers.note`.

## KI-Lauf: Radar ohne Daten ist kein Fehler – 2026-12-11
- Ein Radar ohne Messwerte oder ohne eingetragene Lieferanten (Lieferanten-Radar) gilt im KI-Lauf als „übersprungen“ statt „Fehler“. Der tägliche Lauf endet dadurch nicht mehr rot und löst keine Fehlermail aus. Echte Fehler (Zugang, Budget, Antwort der KI) melden weiterhin Fehler.

## Wetterwarnungen Deutschland (DWD) für Logistik und Obst & Gemüse – 2026-12-11
- **Neue Quelle ohne Anmeldung: Deutscher Wetterdienst** (amtliche Warnungen je Bundesland, alle 30 Minuten; Quellenangabe „Deutscher Wetterdienst“; Bedingungen vor Livebetrieb bestätigen). Berücksichtigt werden gerade geltende Warnungen und solche, die in den nächsten 24 Stunden beginnen; je Bundesland die höchste Stufe (Wetterwarnung, markante Wetterwarnung, Unwetterwarnung, extreme Unwetterwarnung) mit den Wetterlagen. Ohne frischen, vollständigen Abruf: **Datenlücke** – nie „keine Warnung“.
- **Logistik, Methodik 1.4.0:** „Wetterwarnungen“ der Straße berücksichtigt zusätzlich die DWD-Unwetterwarnungen auf den deutschen Straßen (ab 1 Bundesland mit Stufe 3+ = 1 Punkt, ab 3 oder einer extremen Warnung = 2 Punkte); es gilt der höhere Wert aus Marktalarm und DWD.
- **Anzeige:** Tabelle „Wetterwarnungen Deutschland nach Bundesland“ auf „Verkehrsträger“ (Logistik) und „Wetter“ (Obst & Gemüse), mit Stand und Quelle.

## Erdbeben (USGS) für Lieferanten; Kacheln „In Planung“ entfernt – 2026-12-11
- **Neue Quelle ohne Anmeldung: USGS-Erdbebenmeldungen** (Magnitude 4,5+, letzte 7 Tage, stündlich, gemeinfrei): im Lieferanten-Radar zählt das stärkste Erdbeben im Land in „Naturereignisse und Wetter“ (ab M 5,5 = 1, ab 6,0 = 2, ab 6,5 = 3 Punkte; Methodik 1.2.0). Zuordnung zum Land nach der Ortsangabe der Meldung; **Beben auf See ohne Landbezug werden keinem Land zugeordnet** (steht in der Lizenzangabe). Ist die Quelle nicht abrufbar, zählt nur GDACS – keine erfundenen Werte; „Naturereignisse“ ist erst bei Ausfall beider Quellen eine Datenlücke.
- Startseite: die Kacheln „Industriematerialien“, „Geopolitische Risiken“, „Marktentwicklungen“ (In Planung) entfernt – sie sind jetzt als „Materialien“ (Rohstoffe), „Länder“ (Lieferanten) und „Wirtschaftslage“ (Startseite) umgesetzt.

## Selbsterklärend, SCRM-Prüfung, Rechtsstaat/Korruption – 2026-12-11
- **Hilfe-Seite** („Hilfe“ im Menü: Stufen, Handlung, Datenlücke, Quelle und Stand, Beta, was man einstellen kann, KI) und aufklappbare **Legende** auf allen fünf „Heute“-Seiten.
- **Lieferanten, Methodik 1.1.0:** neue Dimension „Rechtsstaat und Korruption“ (Weltbank, Mittel aus Rechtsstaat und Korruptionskontrolle; relevant für Sorgfaltspflichten in der Lieferkette); Länder-Seite zeigt zusätzlich den Logistics Performance Index (nur Anzeige).
- **Dokumente:** `docs/SCRM_SICHT.md` (Prüfung aus Kunden-/SCRM-Sicht mit Lücken und Empfehlung), `docs/DATENQUELLEN_PRUEFUNG.md` (weitere Datenquellen: getestet, mit Registrierung, nicht frei).

## Industriematerialien und Wirtschaftslage – 2026-12-10
- **Materialien** (Erweiterung des Rohstoff-Radars, Reiter „Materialien“): amtliche Erzeugerpreis-Indizes von Eurostat (Monatsindex 2021 = 100) für zehn Materialgruppen (Metalle, Metallerzeugnisse, Kunststoff/Gummi, Chemie, Baustoffe, Papier, Holz, Elektronik, Elektro, Maschinen) in **AT, DE und CH** (2-stellige Branchen, weil nur diese in allen drei Ländern vorliegen). Lage nach Methodik 1.0.0 (`config/economyradar_methodik.php`): Preisanstieg in 3 Monaten gemessen an der üblichen Schwankung (mit Untergrenze), zum Vorjahr, zum Vormonat; fallende Preise = Einkaufschance, senken die Lage nicht; weniger als 14 Monatswerte = „Unklar“.
- **Wirtschaftslage** (Block auf der Startseite): Industrieproduktion, Einzelhandel (Volumen), Vertrauen der Industrie, Verbrauchervertrauen – Abschwung-Signale aus fallenden Werten, Aufwärtstrend als Hinweis; Schweiz ohne Umfragedaten = Datenlücke. Keine Prognose.
- Zwei neue Quellen (`eurostat_ppi`, `eurostat_economy`, frei, Quellenangabe), im Admin unter Rohstoffe sichtbar. Noch nicht: Alarm/Briefing/Export/KI für Materialien (später, falls gewünscht).

## Weltlage der Länder; Konzepte Industriematerialien und Marktentwicklungen – 2026-12-10
- **Lieferanten → Länder:** neuer Abschnitt „Weltlage: Länder mit Auffälligkeiten“ – alle Länder der Stammdaten, schlechteste zuerst, unabhängig von den Lieferanten (so geht „Geopolitik“ in die Länder-Seite auf, statt eines eigenen Radars). Wenige Abfragen (Sammelabruf), „Unklar“ getrennt ausgewiesen.
- **Konzepte (nichts gebaut):** `docs/MATERIALRADAR_KONZEPT.md` (Erzeugerpreis-Indizes von Eurostat für AT/DE/CH getestet, frei) und `docs/MARKTRADAR_KONZEPT.md` (Annahme: Konjunktur und Nachfrage in DACH; Eurostat-Monatsdaten für Produktion, Einzelhandel, Vertrauen getestet), jeweils mit Mockup (`docs/mockups/material-radar.html`, `markt-radar.html`) und offenen Entscheidungen.

## Ladezeiten-Runde – 2026-12-10
- Gemessen: Datenbankabfragen je Kundenseite (mit Beispieldaten). Die Lieferanten-Seiten lasen jedes Land doppelt (63 Abfragen bei 6 Lieferanten) – jetzt einmal je Land und der GDACS-Status einmal je Anfrage (unter 30). Alle anderen Seiten liegen bei höchstens 50 Abfragen und 5–16 ms (Test-Datenbank); keine weitere Änderung nötig.

## Absicherung vor dem Test: Rauchtest, Testliste, Lizenzliste, To-do-Mail – 2026-12-10
- **Rauchtest** (`tests/Feature/SmokeTest.php`): ruft jede Kundenseite aller fünf Radare und jede Admin-Seite auf – leer und mit Beispieldaten, Deutsch und Englisch, mit echtem Cache; keine Seite darf einen Serverfehler liefern. Hätte den Fehler der Startseite (Cache) vorab gefunden.
- **Dokumente:** `docs/TESTLISTE.md` (Klickliste für den Abend), `docs/LIZENZEN_UND_START.md` (Datenquellen und ihre Bedingungen, Aktionen bei Ihnen, Rechtliches und Betrieb vor dem Start).
- **To-do-Mail:** `freshradar:testmail` und der Workflow „FreshRadar Testmail“ nehmen jetzt mehrere Zeilen (je Zeile ein Absatz) und einen Betreff – damit können To-do-Listen an mb@checkall.at gesendet werden.

## SupplierRadar Schritt 2 (Beta): Maßnahmen, Szenario, Export, Verlauf, KI, Rundgang – 2026-12-10
- **Maßnahmen** je Lieferant (Vorschläge ab „Hohe Aufmerksamkeit“, ohne Ersatzlieferant mit Zusatzhinweis), **Szenario** („Was, wenn ein Land ausfällt?“ – betroffene Lieferanten, übrige Lieferländer, keine Empfehlung), **Export** PDF/CSV (nur eigene Lieferanten, mit Quellen und Methodik), **Verlauf** je Lieferant (neue Tabelle `supplier_levels`, ein Eintrag je Tag).
- **KI-Einschätzung** (Achtung, Ausblick, Nachrichten): nur mit Beleg; Fakten nur über Länder (ohne Namen von Lieferanten oder Kunden, ohne Quellennamen); eigener Schalter; **Tagesbudget 2 € je Bereich, gesamt jetzt 10 €**.
- Kurze „So einfach geht es“-Erklärung auf „Heute“. Rundgang in einfachen Worten: `docs/SUPPLIERRADAR_RUNDGANG.md`.
- Bewusst nicht gebaut: Märkte-Vergleich (die Lage hängt nicht vom Markt ab), Häfen/Seewege und Lebensmittelwarnungen je Lieferland (später, um das Radar einfach zu halten).

## SupplierRadar Schritt 1 (Beta): Lieferantenrisiken – 2026-12-10
- **Neues Radar „Lieferanten“ (Beta)** (Konzept `docs/SUPPLIERRADAR_KONZEPT.md`, Entscheidungen des Auftraggebers: nur Länderebene bei Sanktionen, GlobalRadar als „Länder“-Seite, Beta). Der Kunde trägt Lieferanten ein (Name, Land, Ort, Ware, Wichtigkeit, Ersatz vorhanden); das Radar bewertet **Orte und Länder, nicht Firmen**.
- **Methodik 1.0.0** (`config/supplierradar_methodik.php`, reine Engine `SupplierEngine`): Naturereignisse und Wetter (GDACS, MeteoAlarm), Reise- und Sicherheitshinweise (Auswärtiges Amt), politische Stabilität (Weltbank-Jahreswert), EU-Sanktionsprogramme (nur Länderebene, kein Compliance-Screening). Weniger als 2 Dimensionen mit Daten = „Unklar“. „Ersatz vorhanden“ senkt die Dringlichkeit um eine Stufe, sichtbar begründet. Wetterwarnungen in Ländern ohne Warndienst: „nicht abgedeckt“, nie „keine Warnung“.
- **Neue Quellen:** Auswärtiges Amt (Open-Data-Schnittstelle; Bedingungen: Herkunft nennen, unverändert übernehmen – Anfrage beim Amt vor Livebetrieb offen), Weltbank WGI (CC BY 4.0), EU-Sanktionsliste (Download braucht einen Zugangswert, den der Auftraggeber unter Datenquellen → Zugang eintragen hinterlegt; ohne ihn bleibt die Dimension Datenlücke).
- **Seiten:** Heute, Meine Lieferanten (Wichtigkeit, Ersatz, Alarm ab Stufe), Länder (nachschlagen), So wird bewertet. Lage-Alarm, Wochenbriefing und Suche kennen Lieferanten. Admin: eigene Gruppe „Lieferanten“ (Übersicht, Datenquellen, Methodik).
- Noch nicht in Schritt 1: Häfen/Seewege und Lebensmittelwarnungen je Lieferland, Maßnahmen, Vergleich, Export, Szenario, KI, Verlauf (Schritt 2).

## Fix: GDACS lieferte immer 0 Ereignisse – 2026-12-10
- **Ursache:** Die Quelle setzt das Feld „iscurrent“ bei allen Ereignissen auf „false“ (auch bei einer Dürre, die erst vor zwei Tagen endete). Wir hatten nur „iscurrent = true“ zugelassen und so alles ausgefiltert; „0 Datensätze“ war deshalb nie echt. Außerdem antwortete der Dienst ohne Zeitfenster langsam (≈ 15 s, zeitweise Fehler).
- **Jetzt:** Abruf mit 30-Tage-Fenster (≈ 5 s, kleiner); ein Ereignis gilt als laufend, wenn es als aktuell markiert ist oder sein Ende höchstens 2 Tage zurückliegt bzw. in der Zukunft liegt. Tests ergänzt.

## Konzept SupplierRadar (Lieferantenrisiken) und GlobalRadar – 2026-12-09 (nur Dokumente, nichts gebaut)
- `docs/SUPPLIERRADAR_KONZEPT.md` mit Datenprüfung (getestet: Reise- und Sicherheitshinweise des Auswärtigen Amts, EU-/UN-/OFAC-Sanktionslisten, Weltbank-Governance-Indikatoren; nicht erreichbar bzw. nicht frei: UCDP, GDELT, ACLED, Bonitätsdaten), Wettbewerber-Überblick, offene Entscheidungen; Mockup `docs/mockups/lieferanten-radar.html` (Beispieldarstellung).
- Empfehlung: GlobalRadar nicht als eigenes Radar, sondern als „Länder“-Seite im SupplierRadar; Sanktionen nur auf Länderebene (kein Compliance-Screening); Nutzung der AA-Schnittstelle beim Amt anfragen.

## Szenario, Erste Schritte, Verlauf, Rhein-Vorhersage, Dunkelmodus, Suche – 2026-12-09
- **Ausfall-Szenario (Logistik):** Knoten wählen (Hafen, Engstelle, Autobahn, Pegel, Flughafen) → eigene betroffene Strecken, gleichartige Knoten mit aktuellem Status, allgemeine Prüfpunkte. Wenn-dann-Betrachtung, keine Prognose; ob ein Ausweichknoten Menge und Entfernung schafft, wird nicht bewertet; Knoten ohne Daten sind Datenlücken.
- **Erste Schritte** auf der Startseite (Auswahl treffen, Alarm einstellen, Wochenbriefing wählen); verschwinden, sobald alles erledigt ist.
- **Verlauf der Lage:** Sparkline je Verkehrsträger (30 Tage, Punkte der Lage; „Unklar“-Tage bleiben Lücken) und je Strecke (neue Tabelle `logistics_route_levels`, ein Eintrag je Tag; Stufe als 0/33/67/100). Angezeigt erst ab 2 Werten.
- **Rhein-Vorhersage** (PEGELONLINE-Zeitreihe „WV“, frei, soweit die Verwaltung sie liefert, z. B. Kaub): Anzeige in „Verkehrsträger“ und im Knoten-Text; **zählt nicht in die Lage**. Fehlt sie, steht „Datenlücke“.
- **Dunkelmodus** (folgt der Geräte-Einstellung; Farben als Variablen, Karten angepasst) und **globale Suche** (Sorten, Rohstoffe, Energieträger, Verkehrsträger, Knoten, eigene Strecken – nur Bereiche, die das Konto sehen darf).
- **Wochenbriefing:** Administratoren mit allen bisherigen Bereichen haben jetzt auch Logistik aktiviert (Migration). Echtes Briefing mit allen vier Bereichen an mb@checkall.at gesendet.

## Design-Durchsicht (Apple-Stil, aufgeräumt) – 2026-12-09
- **Fehler behoben:** Die neue „Gesamtlage“ auf der Startseite lieferte mit dem echten Cache einen Fehler 500 (Datum-Objekte wurden zwischengespeichert). Jetzt nur einfache Werte; Test mit echtem Cache ergänzt.
- **Lage-Karten (alle Radare):** Dimensionen ohne Daten stehen als eine ruhige Zeile „Datenlücke“ mit Grund – ohne leeren Balken und doppelten Text. Mit Daten bleibt der Balken.
- **Handy:** Radar-Reiter, Bereichsmenü und Märkte stehen je in **einer wischbaren Zeile** statt mehrzeilig; Kacheln zweispaltig, kompaktere Karten.
- **Seiten über allen Radaren** (Startseite, Alarme, Konto, Wetter Europa) heben kein Radar mehr hervor und zeigen kein fremdes Bereichsmenü.
- **Gesamtlage und Alarme-Seite** gekürzt: eine ruhige Zeile statt wiederholter Sätze; „Unklar“ wird nicht mehr als Stufenzähler gelistet, sondern als „Noch keine Bewertung möglich (Datenlücke)“.

## Alarm an der Strecke und Gesamtlage auf der Startseite – 2026-12-09
- **Meine Routen:** je Strecke eine Auswahl „Alarm ab“ (Aus / Beobachten / Erhöht / Kritisch). Sie nutzt den vorhandenen Lage-Alarm (kein Dauerfeuer, „Unklar“ löst nichts aus).
- **Startseite:** neuer Block „Gesamtlage“ – je freigeschaltetem Radar eine Zeile mit Anzahl je Stufe, den wichtigsten Auffälligkeiten (höchstens 3) und Stand; ohne Messwerte steht „Datenlücke“, nie Ruhe. 10 Minuten zwischengespeichert. Wer nur ein Radar hat, kommt weiter direkt dorthin.
- Zurückgestellt: GSCPI (NY Fed) als Dimension der Seefracht – keine verlässlich abrufbare Datei gefunden (FRED führt die Reihe nicht); wird gebaut, sobald eine geprüfte Quelle feststeht.

## Logistik: Karten-Symbole und Verkehrsträger-Symbole – 2026-12-09
- **Karte der Knoten:** Flughäfen werden jetzt als Flugzeug gezeichnet (vorher Dreieck, obwohl die Legende ein Flugzeug zeigte). Die Legende zeigt dieselben Formen wie die Karte: Quadrat = Häfen, Raute = Pegel, Flugzeug = Flughäfen, Kreis = Engstellen auf Seewegen.
- **Symbole je Verkehrsträger** (Lkw, Zug, Schiff, Binnenschiff, Flugzeug als Linien-Symbole im Stil von SF Symbols): auf „Heute“ (Zeile unter der Überschrift und an den Lage-Karten), in „Meine Routen“ und im Märkte-Vergleich.

## LogisticsRadar Schritt 2 (Beta): Meine Routen, Maßnahmen, Alarme, Vergleich, Export, KI – 2026-12-09
- **Meine Routen** (Methodik 1.3.0): Kunden legen Strecken an (Name, Verkehrsträger, Wichtigkeit, Knoten wie Autobahnen, Häfen, Engstellen, Pegel, Flughäfen) – ohne Schnittstelle zum eigenen System. Lage der Strecke = schlechteste Stufe aus Verkehrsträger und Knoten; Knoten ohne Daten sind als Datenlücke genannt und zählen nie als „in Ordnung“; Handlung aus Lage × Wichtigkeit. Neue Schwellen `route_nodes.road` (Autobahn-Knoten: Sperrungen ab 1 / hoch ab 3, Verkehrsmeldungen ab 10 / hoch ab 25) – Startwerte, werden mit dem Verlauf geprüft. Tabelle `logistics_routes`; Seite „Meine Routen“ und Block auf „Heute“.
- **Maßnahmen** für Logistik (Vorschläge je Verkehrsträger nach Handlung, auch aus eigenen Strecken; `config/massnahmen.php`), **Lage-Alarm** für Verkehrsträger und eigene Strecken (`route:ID`, nur der Besitzer), **Wochenbriefing** mit Logistik-Abschnitt inkl. eigener Strecken, **Märkte im Vergleich**, **Export** (PDF/CSV, mit Pflicht-Namensnennung der Quellen).
- **KI-Einschätzung Logistik** (Achtung, Ausblick, Nachrichten): nur mit Beleg (wörtliches Zitat je Aussage, im Code geprüft), eigene Gruppe `logistik`, eigener Ein-/Aus-Schalter im Admin, **Tagesbudget 2 € je Bereich, gesamt jetzt 8 €** (vorher 6 €). Quellennamen stehen nicht in den Fakten.
- Radar-Auswahllisten (Briefing, Alarme, Wetter-Karte) kommen aus einer zentralen Liste `Radars::customer()` statt aus festen Listen.
- Englisch: alle neuen Seiten laufen über den Übersetzungsspeicher.

## Logistik Methodik 1.2.0: Luft über das Flughafenwetter – 2026-12-09
- **Luft hat jetzt eine Lage:** neue Quelle `aviationweather` (NOAA Aviation Weather Center, frei, alle 30 Minuten) mit der aktuellen Wettermeldung (METAR) von 10 Frachtdrehkreuzen (Frankfurt, Amsterdam, Paris CDG, Lüttich, Luxemburg, Köln/Bonn, München, Wien, Zürich, Mailand Malpensa). Beschränkter Betrieb = Instrumentenflugwetter (IFR/LIFR), Gewitter/Eisregen oder Böen ab 35 kt; 1/2/3/5 Drehkreuze = 1/2/3/4 Punkte. Weniger als 5 Meldungen = Datenlücke; Meldung älter als 2 Stunden = Lücke. Weil das Wetter die einzige Dimension der Luft ist, genügt dort eine Dimension (`min_dimensions` je Verkehrsträger); Flugverkehr, Kapazität und Frachtraten bleiben Datenlücke und sind so benannt.
- Karte und Seite „Verkehrsträger“ zeigen die Drehkreuze (Flugkategorie, Sicht, Wind, Wetter, Meldezeit). Startseite zählt die Flughäfen unter „Messorte“.
- ELWIS/DoRIS (Binnenschiff-Meldungen): keine offene Schnittstelle gefunden – Anfrage bei WSV/via donau empfohlen.

## Logistik: Treibstoff, Beta-Zeichen, Startseite mit Beobachtungsobjekten – 2026-12-09
- **Treibstoff gehört zur Logistik:** Methodik 1.1.0 – Diesel zählt bei Straße **und Binnenschiff**, Rohöl Brent (Schiffstreibstoff folgt dem Rohöl) bei See. Eigener Abschnitt „Treibstoff“ auf der Seite „Heute“ (Diesel je Markt des Kontos, Brent).
- **„Beta“-Zeichen** an den Radar-Reitern und an der Überschrift der Logistik (gilt für alle Beta-Radare).
- **Startseite:** zusätzlich zu den Datenquellen eine Anzeige **„Beobachtungsobjekte zur Auswahl“** (Sorten + Rohstoffe + Energieträger + Verkehrsträger) und **„Messorte liefern die Werte“** (Herkunftsregionen, Wetterorte, Häfen, Pegel, Autobahnen, Engstellen) – alle Zahlen live aus Stammdaten und Konfiguration, mit Aufschlüsselung. Sammelbegriff: *Beobachtungsobjekte*.
- Recherche zu fehlenden Daten und Wettbewerbern: `docs/LOGISTIK_DATENLUECKEN.md`.

## LogisticsRadar Schritt 1 (Beta) – 2026-12-09
- **Neues Radar „Logistik“ (Beta)**, sichtbar für alle mit Haken (Admins immer): Seiten „Heute“ (Lage je Verkehrsträger, Karte der Knoten, „seit gestern“, ehrliche Liste „Was fehlt noch“), „Verkehrsträger“ (alle Messwerte mit Quelle und Stand), „So wird bewertet“. Konzept und Mockup: `docs/LOGISTICSRADAR_KONZEPT.md`, `docs/mockups/logistik-radar.html`.
- **Neue Quellen (alle frei, ohne Anmeldung):** IMF PortWatch Häfen (10 Häfen, tägliche Schiffsanläufe, Abweichung zu den 28 Tagen davor), PEGELONLINE (Rhein-Pegel gegen gleichwertigen Wasserstand, Donau-Pegel nach Einstufung; österreichische Donau-Pegel nur Anzeige), Autobahn GmbH (12 Fernstraßen: Sperrungen, Verkehrsmeldungen, Baustellen). Dazu die vorhandenen: PortWatch-Engstellen, EU Oil Bulletin (Diesel), MeteoAlarm.
- **Methodik 1.0.0** (`config/logisticsradar_methodik.php`, reine Engine `LogisticsEngine`): Straße (Sperrungen, Verkehrsmeldungen, Diesel, Wetterwarnung), See (Häfen, Engstellen), Binnenschiff (Rhein, Donau); Schiene und Luft = Datenlücke mit Grund. Weniger als 2 Dimensionen mit Daten = „Unklar“. Schwellen sind Startwerte und werden mit dem Verlauf überprüft. Lage wird gespeichert (`logistics_scores`).
- **Admin:** eigene Gruppe „Logistik“ (Übersicht, Datenquellen, Methodik), Steuerzentrale und „Was fehlt noch“ um die Logistik ergänzt. Landing zählt die neuen Quellen mit.
- Noch nicht in Schritt 1: „Meine Routen“, Maßnahmen, Alarme, Märkte-Vergleich, Export, KI, Briefing (Schritt 2); Österreich/Schweiz Straße und Alpenübergänge (Schritt 3); Schiene und Luft (Schritt 4).

## Alles auf Englisch beim Umschalten – 2026-12-09
- **Alle Kundenseiten** werden auf Englisch gezeigt, wenn der Kunde „EN“ wählt – auch berechnete Texte (Bewertungssätze), KI-Texte, Erklärseiten, Sortennamen, Mails und PDF. Aufbau: festes Wörterbuch (`lang/en.json`) → Übersetzungsspeicher (Tabelle `translations`) → KI (Haiku, in Gruppen) für alles Neue; das Ergebnis wird gespeichert, jeder Text wird nur einmal übersetzt.
- **Zahlen** stehen als Platzhalter im Speicher (ein Satz mit anderen Zahlen = derselbe Eintrag) und erscheinen im englischen Format (1.234,5 → 1,234.5). Quelle, Stand und Zahlen werden nie von der KI verändert; fehlt ein Platzhalter in der Übersetzung, wird sie verworfen.
- **Sicherheitsregeln:** eigenes Tagesbudget 1 € mit automatischer Abschaltung (danach bleibt ein neuer Text deutsch – nie ein falscher Text), Schalter im Admin, Admin-Bereich bleibt deutsch.
- **Admin → Plattform → Übersetzungen (Englisch):** Schalter, Verbrauch, alle Übersetzungen prüfen und **korrigieren** (korrigierte gelten dauerhaft), „Seiten jetzt vorübersetzen“. Befehl `freshradar:uebersetzen` und Workflow `freshradar-uebersetzen.yml` (wöchentlich, manuell startbar).
- Mails (Briefing, Alarme) gehen in der Sprache, die der Kunde zuletzt gewählt hat (`users.locale`). **CSV-Exporte bleiben deutsch.**

## Wochenbriefing: Wetter und Meldungen, Admin-Nachbesserung – 2026-12-09
- **Neu im Briefing:** Block „Wetter und Meldungen der Woche“ – Zusammenfassung der nächsten 7 Tage im Markt des Kunden (Temperatur, Niederschlag; sonst ausdrücklich „Datenlücke“) und die auf der Karte markierten Meldungen (bis 5, gelb/orange/rot, mit Quelle) mit Link zur Wetterkarte.
- **Nachbesserung Admin-Aktivierung:** Administratoren mit leerer Auswahl (auch „leere Liste“ nach dem Speichern des Benutzerformulars) bekommen das Briefing für alle Bereiche (Migration); eine bewusst getroffene Auswahl bleibt.

## Wochenbriefing: Versand eingeschaltet – 2026-12-09
- **Freigabe des Auftraggebers (09.12.2026):** Versand an. Kunden bekommen das Briefing **nur, wenn sie es selbst aktivieren** (Seite „Alarme“, je Bereich); der Administrator kann es je Benutzer einstellen (Verwaltung → Benutzer).
- **Administratoren:** Das Briefing ist für alle bestehenden Administratoren sofort aktiv (alle Bereiche; Migration). Jeder kann es unter „Alarme“ abwählen.
- **Admin → Plattform → Wochenbriefing:** Schalter Versand an/aus (Tabelle `platform_settings`, hat Vorrang vor der Vorgabe), Übersicht wer es bekommt, „Briefing an mich senden“.
- **Wöchentlicher Versand:** Workflow `freshradar-briefing.yml` jeden Montag früh (06:23/07:23 Uhr AT) per SSH; manuell mit Adresse startbar, dann geht das echte Briefing mit aktuellen Daten nur an dieses Konto (`freshradar:briefing --jetzt=…`).

## Wetter Europa (Karte mit Meldungs-Pins) – 2026-12-09
- Neue Seite „Wetter Europa“ (Kopfmenü, für alle Konten mit Radar): Temperatur und Niederschlag je Ort (38 Orte, Open-Meteo, heute/7/14 Tage, Farbskalen wie die bestehende Wetterkarte), dazu Pins für wichtige Meldungen in **gelb = Hinweis, orange = wichtig, rot = kritisch** und darunter die Liste mit Quelle und Stand. Ein-/ausblendbar.
- Pins nur aus belegten Quellen: MeteoAlarm (Stufe gelb/orange/rot; Länder ohne Feed = „nicht abgedeckt“), GDACS (laufende Orange/Rot-Ereignisse), RASFF (ab 3 Schnellwarnungen in 30 Tagen), PortWatch (auffälliger Schiffsverkehr). Nachrichten mit Quellenbeleg (KI-Läufe, nur Bereiche des Kontos und nur bei eingeschalteter KI) stehen ohne Pin darunter. Fehlende Wetterdaten = Datenlücke.
- Neue Quelle `open_meteo_europe` (ein Abruf für alle Orte, alle 3 Stunden), Zugang wie bisher unter Datenquellen → Zugang eintragen (**kommerzieller Plan gewählt, Entscheidung des Auftraggebers vom 09.12.2026**). Ohne Key zeigt die Seite den Hinweis „nur nicht-kommerziell“. Orte und Ankerpunkte: `config/wetter_europa.php`.

## Wochenbriefing je Bereich wählbar – 2026-12-09
- Kunden wählen das Wochenbriefing **je Bereich** (Obst & Gemüse, Energie, Rohstoffe) an oder ab (Seite „Alarme“); der Administrator stellt es je Benutzer im Benutzerformular ein. Es zählen nur freigeschaltete Radare; ohne Haken kein Briefing. Spalte `users.briefing` ersetzt durch `users.briefing_radars`. Versand weiterhin AUS bis zur Freigabe.
- Muster **Wetter Europa** (Temperatur, Niederschlag, Pins für wichtige Meldungen) als Beispieldarstellung in `docs/mockups/wetter-europa-karte.html` – noch nicht gebaut, wartet auf Freigabe.

## Lage-Alarm, Märkte im Vergleich, Wochenbriefing (Muster), Englisch erweitert – 2026-12-09
- **Lage-Alarm für alle Radare** („Alarme“ im Kopfmenü): Mail, sobald die Lage einer Sorte, eines Energieträgers oder Rohstoffs die gewählte Stufe (Beobachten/Erhöht/Kritisch) erreicht – einmal je Erreichen, erst wieder nach zwischenzeitlichem Absinken; „Unklar“ löst nichts aus. Neue Tabelle `level_alerts`; Prüfung nach jeder Berechnung.
- **Märkte im Vergleich** für Rohstoffe und Energie: Lage, Handlung und Anfälligkeit je Markt nebeneinander (nur die Märkte des Kontos).
- **Wochenbriefing** (`freshradar:briefing`): kurz und kompakt, je freigeschaltetem Radar Überblick, Wichtigstes (max. 3), Veränderungen seit einer Woche, Einkaufschancen, Datenlücken. **Versand AUS** bis zur Freigabe (`FRESHRADAR_BRIEFING`); Muster als Beispieldarstellung in `docs/mockups/wochenbriefing-beispiel.html`. Neue Spalte `users.briefing` (Wunsch des Kunden, Schalter erscheint erst nach Freigabe).
- **Englisch erweitert:** Stufen- und Handlungsnamen, Überschriften und Beschriftungen der Rohstoff-/Energieseiten, Alarme, Maßnahmen, Vergleich. Erklärseiten, erzeugte Bewertungssätze und KI-Texte bleiben deutsch.

## Maßnahmen für Energie und Rohstoffe, Energie-Anfälligkeit – 2026-12-09
- **Maßnahmen** auch für Energie und Rohstoffe: eigene Liste je Radar (wie bei Obst & Gemüse) plus regelbasierte **Vorschläge** aus der aktuellen Handlung (nur „Hohe Aufmerksamkeit“/„Sofort prüfen“; bei Rohstoffen mit der eigenen Wichtigkeit aus „Meine Rohstoffe“ und zusätzlich bei hoher Anfälligkeit). Regeln in `config/massnahmen.php` (Version 1.0.0), Hinweis „keine Prognose, keine Beratung“. Neue Spalte `radar` in `fresh_actions`.
- **EnergyRadar Methodik 1.2.0: Anfälligkeit** (getrennt von der Lage): Importabhängigkeit Erdgas und Öl je Markt (Eurostat nrg_ind_id, Jahreswert; neue Quelle `eurostat_energy_dep`). Hoch ab 90 %, mittel ab 60 %. Strom und Schweiz: Datenlücke mit Grund.

## Preisalarm, Quellen-Mail, Englisch, Handyansicht – 2026-12-09
- **Preisalarm (Rohstoffe):** In „Meine Rohstoffe“ und auf jeder Rohstoffseite wählt der Kunde Schwelle (ab 3 / 5 / 10 % Änderung zum Vormonat) und Richtung (Anstieg, Rückgang, beides); Auswahl speichert sofort, „Alarm aus“ schaltet ab. Hinweis im Text: Preise sind Monatswerte, je Monatswert höchstens eine Mail, neue Werte meist zu Monatsbeginn. Versand nach jeder Berechnung (`CommodityAlertRunner`, in `freshradar:berechnen`); Datenlücke löst nie aus; nur Konten mit Zugang zum Radar. Neue Spalten in `commodity_watch`.
- **Mail bei Datenproblemen:** Anhaltender Ausfall oder veraltete Quelle → eine Sammelmail an die Administratoren, je Quelle höchstens einmal pro Tag (`SourceProblemMailer`). Kurze Einzelfehler und fehlende Zugänge (Auftraggeber trägt ein) lösen nichts aus.
- **Englisch:** Umschalter DE/EN (Sitzung, `/sprache/{de|en}`); übersetzt sind Startseite, Anmeldung/Passwort, Menü und Fußzeile (`lang/en.json`). Die Analyseseiten bleiben vorerst deutsch (Hinweis in der englischen Fußzeile).
- **Handyansicht:** alle Kundenseiten bei 390 px Breite geprüft; die Rohstoffliste lief seitlich über (Umschalter) → umbrechend.

## CommodityRadar Methodik 1.2.0: Ereignisse & Wetter, Gegenprüfung IWF – 2026-12-09
- **Vierte Dimension „Ereignisse & Wetter“** (max. 2 Punkte): auffällige Seewege-Engstellen, die für die Rohstoffgruppe eine Rolle spielen (PortWatch; 1 Engstelle = 1 Punkt, 2+ = 2), und El Niño/La Niña bei klimaempfindlichen Rohstoffen (moderat = 1, stark = 2; allgemeine Einschätzung, keine Ernteprognose). Summe höchstens 2. Ohne relevante oder abrufbare Quelle (z. B. Edelmetalle) bleibt es eine **Datenlücke**, nie „ruhig“. Zuordnung in `config/commodityradar_methodik.php` (`events`).
- **Gegenprüfung Weltbank ↔ IWF** (neue Quelle `imf_crosscheck`, Rolle Beleg): acht Reihen mit gleicher Einheit (USD/t). Gleicher Monat, Abweichung über 3 % wird im Admin (Rohstoffe → Übersicht) markiert. Fließt nicht in die Lage ein.
- Datenquellen: PortWatch jetzt auch für Rohstoffe, NOAA ENSO für Obst & Gemüse und Rohstoffe verlinkt; zwei Punkte aus „Was fehlt noch“ erledigt.

## Admin neu gegliedert: jeder Bereich getrennt steuerbar – 2026-12-09
- **Seitenleiste:** Plattform (Steuerzentrale, Datenquellen aller Bereiche, KI & Kosten gesamt) · je Bereich eine eigene Gruppe (Obst & Gemüse, Energie, Rohstoffe) mit Übersicht, Datenquellen, KI, Methodik · Verwaltung (Zugangsanfragen, Benutzer).
- **Steuerzentrale (Dashboard):** alle Radare nebeneinander mit Status, Datenquellen (aktuell/Problem), KI an/aus mit Verbrauch, Kunden mit Zugang und offenen Punkten.
- **Datenquellen:** jede Quelle trägt ihre Bereiche (`radars` in `config/freshradar.php`); die Liste zeigt „Genutzt in“ mit Links, eine Matrix Quelle × Bereich und den Reiter „Was fehlt noch“ (`config/luecken.php`: wir / Auftraggeber / nicht machbar). Filter je Bereich über `?radar=`.
- **Übersichten** für Energie und Rohstoffe (Lage, Quellen mit Status, KI, Methodik, offene Punkte); Methodik und KI je Bereich filterbar. Keine Änderung an Berechnungen oder Kundenansicht.

## Abgelehnte Zugangsanfragen werden automatisch gelöscht – 2026-12-09
- Abgelehnte Anfragen (Name, Firma, E-Mail, Interesse) werden **90 Tage nach der Bearbeitung** automatisch gelöscht (`Housekeeping`, läuft bei jeder Berechnung; ohne Bearbeitungsdatum zählt der Eingang). Freigeschaltete und offene Anfragen bleiben unberührt; im Protokoll steht nur die Anzahl. Das Ablehnen-Fenster im Admin nennt die Frist.

## Qualitätsprüfung der Kundenseiten für AT/DE/CH – 2026-12-09
- Alle Kundenseiten wurden je Markt mit echten Daten aufgerufen und nach Resten der österreichischen Sicht durchsucht. Behoben: (1) **Sortennamen** erschienen in Maßnahmen-Auswahl und KI-Seite in österreichischer Form (Fehler: `pluck()` lädt die Marktnamen nicht) → `Product::displayNames()`. (2) **Seite Markt**: sprach von „Österreichs Einfuhren“, „AT-Ernte“ und „RollAMA“ → je Markt (Deutschland/Schweiz, Eurostat bzw. Zollverwaltung). (3) **Saison** zeigte in DE/CH österreichische Monate auch für Sorten ohne heimischen Anbau → nur noch wo Anbau hinterlegt ist, Hinweis „vorerst wie in Österreich angenommen“. (4) **Wetterkarte** listete in DE/CH österreichische Regionen → nur Regionen, die für den Markt eine Rolle spielen (heimischer Anbau, Importherkunft, Ausweichregionen).
- **Neu: Kundenseite „So wird bewertet“** (Fußzeile und Datengrundlage): Lage 0–100 mit Stufen, Anfälligkeit, Wichtigkeit, Handlung (Matrix), welche Signale zählen (mit Höchstpunkten), Regeln (Datenlücke statt Ersatzwert, fallende Preise = Einkaufschance, KI rechnet nicht mit, Nachvollziehbarkeit), Märkte. Werte kommen live aus der Methodik-Konfiguration; keine Quellennamen.
- Lesbarkeit: Der Satz bei Wetter-Ersatz („Amtliche Warnungen veraltet (letzter Abruf …)“) ist ein Satz statt verschachtelter Klammern.

## Heimischer Anbau für Deutschland und die Schweiz, Schweizer Erntemengen – 2026-12-09
- **Heimischer Anbau je Markt** (`anbau_markt.json`, **Entwurf zur fachlichen Prüfung**): 31 Sorten für Deutschland, 35 für die Schweiz mit der wichtigsten Anbauregion (z. B. Apfel: Altes Land bzw. Thurgau; Kartoffel: Niedersachsen bzw. Berner Seeland). In der Saison gilt die Sorte dann als heimische Ware: Wetter- und Ereignisbewertung der Anbauregion, kein Importweg. Saison vorerst wie Österreich (Startwert). Sorten ohne Eintrag bleiben Importware und zeigen einen Hinweis. Die Regionen werden wie alle anderen auch für die Wettervorhersage abgerufen.
- **Schweizer Erntemengen** über Eurostat (Meldeland CH) angebunden; für Warengruppen, die nicht gemeldet werden, bleibt eine Datenlücke.
- **Schweizer Dieselpreis:** weiterhin Datenlücke. Gefunden wurden nur der Verbraucherpreis-Index (Energiedashboard, Datei nicht auffindbar) und wöchentliche PDF-Tabellen des Verbands ASTAG (Quelle IRU, nicht als offene Daten gekennzeichnet) – beides nicht als saubere Quelle geeignet. Mögliche spätere Wege: Lizenz bei ASTAG/IRU klären oder die Datei des Energiedashboards (BFE) finden.
- Notiz für später (EnergyRadar): Das BFE veröffentlicht offene Energiedaten (`bfe-ogd.ch`, u. a. Gasspeicher-Füllstände EU, Strompreis Day-Ahead, Stromflüsse) – der Gasspeicher-Füllstand käme damit ohne Anmeldung bei GIE.

## Schweiz: Importstatistik angebunden – 2026-12-09
- Neue Quelle **Schweizer Zollverwaltung (BAZG), Importe nach Tarifnummer und Herkunftsland** (offene Daten, opendata.swiss, keine Anmeldung): Die ca. 600 MB große Datei wird als Datenstrom gelesen und nach Kapitel 08 abgebrochen (Obst und Gemüse liegen in den ersten ca. 28 MB, Abruf ca. 5 Sekunden, kleiner Speicherbedarf). Werte in EUR, Herkunftsländer als Partner, Monate der letzten 26 Monate – gleiche Ablage wie bei Eurostat Comext, daher gleiche Rechenwege (Herkunftskonzentration, Marktgewicht). Unveränderte Datei (gleiche ETag) wird nicht erneut geladen.
- Sicherheitsprüfungen: Fehlt eine Pflichtspalte, ist es keine ZIP-Datei oder endet die Datei vor Kapitel 09, meldet der Abruf einen Fehler statt zu raten. Nichts gemeldet = Datenlücke, nie 0.
- Wirkung: Im Markt Schweiz entfällt die Datenlücke bei „Importabhängigkeit“; Sorten sind dadurch nicht mehr nur wegen fehlender Importdaten „Unklar“. Weiter offen für die Schweiz: Erntemengen und Diesel.

## Zugangsanfragen: Reiter, vollständiges Löschen von Benutzern – 2026-12-09
- Admin → Zugangsanfragen hat die Reiter **Offen** (Standard, nur neue Anfragen), **Bearbeitet** (freigeschaltet/abgelehnt) und **Alle**. Wer freigeschaltet ist, verschwindet aus „Offen“ und steht unter „Benutzer“.
- **Benutzer löschen = alles weg:** Konto, Maßnahmen, Merkliste, die zugehörige Zugangsanfrage (Name, Firma, E-Mail, Interesse), offene Passwort-/Einladungs-Links und Sitzungen. Das Bestätigungsfenster nennt das. Vorher blieb die Anfrage mit den persönlichen Angaben zurück.
- Neu: Testmail-Befehl und Workflow „FreshRadar Testmail“ (manuell, Empfänger frei wählbar); der Deploy zeigt je Mail-Secret nur „gesetzt“ oder „leer“ (nie den Wert).

## Mailversand einrichten – 2026-12-09
- **Mail-Zugang über GitHub-Secrets:** Der Deploy übernimmt `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `FRESHRADAR_REQUEST_MAIL` (optional `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_FROM_NAME`) in die `.env` des Servers – über die Standardeingabe, nur erlaubte Namen, keine Ausgabe der Werte (`freshradar:env-set`). Ohne Secrets bleibt alles wie bisher.
- **Admin → Zugangsanfragen:** „Testmail senden“ (zeigt sofort, ob der Versand klappt, ohne Zugangsdaten in Fehlermeldungen) und „Einladung erneut senden“ (neuer Link, ältere Links werden ungültig).
- Ist nur der Protokoll-Versand (`log`) aktiv, wird nichts als „gesendet“ vorgetäuscht: Anfrage = „Postfach nicht eingerichtet“, Einladung zeigt den Link zur persönlichen Weitergabe.
- **Adressen:** Absender aller Mails ist die „noreply“-Adresse (`MAIL_FROM_ADDRESS`). Das Büro-Postfach (`office@…`) ist für Rückfragen und das Impressum: Antworten auf jede Plattform-Mail gehen per Reply-To an die Kontaktadresse (`FRESHRADAR_CONTACT_MAIL`, sonst das Anfrage-Postfach); steht die Kontaktadresse ausdrücklich, nennt der Mailfuß sie („Fragen? Antworten Sie einfach auf diese E-Mail …“). Das interne Anfrage-Postfach erscheint nie im sichtbaren Text. Büro-Benachrichtigungen bleiben mit Reply-To auf den Anfragenden.
- Ablauf unverändert: Anfrage → Eingangsbestätigung an den Kunden („wird bearbeitet“, mit nächsten Schritten) + Benachrichtigung ans Büro → Freischalten per Knopf → Einladungsmail mit Link, über den der Kunde sein Passwort selbst festlegt (3 Tage gültig).

## Berechnungen vollständig und komprimiert aufbewahrt – 2026-12-09
- Siehe „Speicher (korrigiert)“ beim Grundgerüst der Märkte. Außerdem: Die Admin-Übersicht zeigt je Sorte die jüngste Berechnung des **aktuellen Marktes** (nicht mehr die zuletzt gerechnete).

## Märkte AT / DE / CH – Datenabrufe – 2026-12-09
- **Je Markt geholt** (Beobachtungen tragen den Markt): Eurostat Importe (Meldeland AT, DE), Erntemengen (AT, DE), Verbraucherpreise (AT, DE, CH), EU Oil Bulletin Diesel (Spalten AT, DE), Strom (AT über aWATTar; **neu** Energy-Charts für DE-LU und CH, CC BY 4.0). Fällt ein fremder Markt aus, bleibt dort „Datenlücke“, Österreich und die übrigen Märkte laufen weiter; Österreich bleibt Pflicht.
- **Schweiz:** Importstatistik (kein EU-Meldeland), Erntemengen und Diesel sind noch nicht angebunden und erscheinen mit Grund als Datenlücke; Sorten ohne Importdaten stehen daher auf „Unklar“. Verbraucherpreise, Wetter, Strom und Wechselkurs (Kreuzkurs in CHF) sind aktiv.
- Anzeigen: Texte nennen den Markt („Strompreis DE“, „Diesel CH“, „ab Almería nach Frankfurt am Main“); AMA und Statistik Austria nur im Markt Österreich; KI-Seite weist darauf hin, dass die Einschätzung noch nicht marktspezifisch ist; Startseite nennt Österreich, Deutschland und die Schweiz; Methodik-Seite listet die Marktprofile.

## Märkte AT / DE / CH – Grundgerüst – 2026-12-09
- **Marktprofile** in `config/markets.php` (Österreich: Wien; Deutschland: Frankfurt am Main; Schweiz: Zürich) mit Währung, Bezugsort, Länderkennungen, Strom-/Dieselquelle und „unavailable“-Gründen. Gilt für alle Radare (`App\Support\Market`).
- **Berechnung je Markt:** `fresh_scores.market`; alle Lese-Abfragen gelten automatisch für den aktuellen Markt. Entfernung ab dem Bezugsort des Marktes, Brenner-Regel nur AT/DE, heimischer Anbau/Saison nur dort, wo hinterlegt (heute Österreich; DE/CH = Importware, mit Hinweis). Währung des Marktes (CHF: Kreuzkurs aus EZB-Kursen). Beobachtungen tragen den Markt (`fresh_observations.market`, Eindeutigkeit inklusive Markt).
- **Speicher (korrigiert am 09.12.):** Zuerst wurden ältere Berechnungen auf Stufe/Wert/Handlung gekürzt – das war falsch, weil man sie dann nicht mehr nachvollziehen kann. Jetzt bleibt **jede Berechnung vollständig** (Ergebnis und alle Eingangswerte, komprimiert gespeichert, ca. 2,4 statt 5 KB): die letzten 14 Tage jeder stündliche Lauf, danach der letzte Lauf jedes Tages bis 400 Tage. **Verlust:** die Details der stündlichen Läufe vom 06.–08.12. (älter als 3 Stunden zum Zeitpunkt der ersten Kürzung) sind nicht mehr vorhanden, nur noch Stufe/Wert/Handlung.
- **Benutzer:** Admin → Benutzer: Checkboxen „Sichtbare Märkte“ und „Startmarkt“ (auch beim Freischalten von Anfragen). Ohne Auswahl Österreich, Administratoren sehen alle. Bei mehreren Märkten erscheint ein Umschalter „🇦🇹 AT | 🇩🇪 DE | 🇨🇭 CH“ (Wahl bleibt in der Sitzung).
- **Sortennamen je Markt** (`sortennamen_markt.json`): z. B. Deutschland „Tomate (Paradeiser)“, Schweiz „Peperoni (Paprika)“, „Süsskartoffel“. Die Suche kennt alle Namen. Exporte tragen Markt im Kopf und im Dateinamen.
- Noch nicht in diesem Schritt: Datenabrufe für DE/CH (folgen), KI-Texte bleiben vorerst auf die österreichische Sicht bezogen.

## Radar-Auswahl je Benutzer – 2026-12-07
- Neue Spalte `users.radars` (Liste der freigeschalteten Radare). **Administratoren sehen immer alle.** Benutzer sehen nur angehakte Radare; leer oder nicht gesetzt = keines (nie „alles“). Bestehende Benutzer behalten das FreshRadar.
- Admin → Benutzer: Checkboxen „Sichtbare Radare“ beim Anlegen und Bearbeiten (nur bei Rolle Benutzer; Radare „in Planung“ können vorab angehakt werden). Auch beim **Freischalten einer Zugangsanfrage** wählbar (Standard: FreshRadar). In der Benutzerliste steht je Person, welche Radare sie sieht.
- Prüfung vor jeder Seite des Radars (`RadarAccess`-Prüfung); ohne Freischaltung Weiterleitung zur Startseite mit Hinweis. Umschalter und Startseite zeigen nur freigeschaltete Radare; ist nur eines freigeschaltet, geht es direkt hinein. Konto und Passwort bleiben immer erreichbar.

## Radar-Grafik auf der öffentlichen Startseite – 2026-12-07
- Unter dem Titel dreht sich ein Radar (reines CSS, kein Skript): Suchstrahl, Ringe, Signale in Grün/Gelb/Rot, die beim Überstreichen aufleuchten. Rot trägt einen Blitz mit Welle (Handlung erforderlich), Gelb ein kleines Warndreieck (Hinweis), Grün bleibt ruhig. Reine Dekoration (kein Messwert, `aria-hidden`); bei „Bewegung reduzieren“ steht sie still.

## Methodik 3.3.0: Dieselpreis im Score, öffentliche Startseite mit Datenbasis – 2026-12-07
- **Dieselpreis AT geht in „Preise & Kosten“ ein**: Anstieg der neuesten Woche gegenüber 4 Wochen davor, ab 2 % = 1, ab 4 % = 2, ab 8 % = 3 Punkte, mal Gewicht 0,5 (wirkt auf alle Sorten gleich, soll die Dimension nicht dominieren). Rückgang ändert den Score nicht und erscheint als Einkaufschance (ab −5 %). Wochenwert älter als 21 Tage oder weniger als 5 Wochen Verlauf = Datenlücke („Fehlt noch: Dieselpreis“), nie 0. Alle Werte in `prices` (`diesel_*`), dargestellt auf der Methodik-Seite (Admin) und im Text der Dimension.
- **Methodik-Seite (Admin)** zeigt jetzt alle Preisbestandteile mit ihren Schwellen (Verbraucherpreise, Wechselkurs, Strom, Diesel) und die Einkaufschancen-Schwellen aus 3.2.0 (waren dort noch nicht aufgeführt).
- **Öffentliche Startseite** (ohne Anmeldung): neuer Abschnitt „Viele Quellen. Eine klare Bewertung.“ mit Zahlen und Balken (angebunden / in der Berechnung / Referenz), den vier Schritten Lage, Anfälligkeit, Wichtigkeit, Handlung und dem Versprechen „keine erfundenen Zahlen“. Keine Quellennamen, kein Datenbankzugriff (Zahlen aus der Konfiguration).

## Datenlücken und Exporte ohne Quellennamen – 2026-12-07
- Für Kunden nennen Datenlücken nur noch, **was** fehlt (z. B. „Wetterwarnungen“, „Wechselkurse“), nicht **wer** es liefert (zentral `Labels::neutral()`; angewendet auf Überblick, Heute, Entscheidungen, Sortenseite, Wetter, Markt). Die Quellennamen sehen nur Administratoren (Admin → Datenquellen, Detailansicht). Auf „Heute“ steht statt der Quellenliste nur noch die Anzahl der Quellen mit Verzug.
- **Alle Exporte** tragen das CHECKALL-Logo (PDF: Kopf mit Zeichen und Schriftzug; CSV: erste Zeile „✓ CHECKALL Intelligence“), nennen **keine Quellen**, sagen „Es werden keine Zahlen erfunden“ (Lücken gekennzeichnet, nie 0) und beschreiben die Methodik der Berechnung (Lage, Anfälligkeit, Wichtigkeit, Handlung, dünne Datenbasis = „Unklar“).

## Rückweg Admin → Webseite – 2026-12-07
- Im Admin-Bereich gibt es links ganz oben „Zur Webseite (Kundenansicht)“ und denselben Punkt im Benutzermenü (oben rechts). Dieselbe Anmeldung, keine neue nötig; die Seite sieht aus wie bei den Kunden.

## Export der Entscheidungen, Datengrundlage auf der Startseite – 2026-12-07
- **Export** (Seite Entscheidungen, folgt der gewählten Rolle): **PDF-Bericht** (A4 quer, mit Stand, Methodik-Version, Datenlücken und Hinweis „Jede Zahl mit Quelle und Stand“) und **Excel (CSV)** (Semikolon, UTF-8 mit BOM, eine Zeile je Sorte; Lücken bleiben leer mit Grund in eigener Spalte, Formelzeichen am Zellanfang werden entschärft). Erzeugt bei Abruf, nichts wird gespeichert; nur Angemeldete. Dateiname z. B. `entscheidungen-einkauf-2026-12-08.pdf`. PDF über das Paket `dompdf/dompdf` (reines PHP, kommt beim Deploy mit).
- **Datengrundlage** auf „Heute“: Zahlen und Balken zu angebundenen Quellen, davon in der Berechnung (Rolle Score) und Referenz, jeweils aktuell oder nicht aktuell; nur Zahlen und Balken, die Namen der Quellen werden auf der Startseite bewusst nicht genannt. „Aktuell“ = innerhalb der zulässigen Höchstdauer wie bei `/status`.

## Bananenpreis (IMF), Schritt 3 geprüft – 2026-12-07
- Neue Quelle **Bananenpreis Weltmarkt** (IMF, über FRED, US-Dollar je Tonne, monatlich, ca. 1 Monat Verzug): Anzeige im Reiter Einkauf der Sorte Banane mit Veränderung zum Vormonat und Vorjahresmonat; fehlende Monate = Lücke. Referenz, nicht im Score.
- Geprüft und nicht gebaut: **Drewry Container-Index** (Seite blockiert automatische Abrufe, HTTP 429), **WAPA** (nicht erreichbar), **NY Fed Lieferketten-Index GSCPI** (nur als altes Binär-Excel; bräuchte ein schweres Zusatzpaket mit Speicherrisiko auf dem Hosting). Später prüfen: Alternativen mit offener Schnittstelle.

## Großhandelspreise Deutschland (BLE), Schritt 2 geprüft – 2026-12-07
- Neue Quelle **BLE Marktpreisbericht Obst & Gemüse**: Die Excel-Datei der jüngsten Berichtswoche wird auf der BLE-Seite gesucht und gelesen (Großmärkte Frankfurt, Hamburg, München, Berlin). 20 Sorten sind zugeordnet (`database/data/freshradar/ble_zuordnung.json`; Einheit je Sorte laut Berichtskopf: meist € je 100 kg, bei Blumenkohl, Kopfsalat und Schlangengurken € je 100 Stück). Anzeige im Reiter Einkauf je Herkunft mit Veränderung zur Vorwoche und zum Vorjahr (nur aus Zeilen, die beide Werte haben; fehlt der Vergleich = Datenlücke, nie 0). Referenz, nicht im Score.
- Excel-Lesen als gemeinsame Hilfsklasse (`XlsxRows`, Datenstrom, ca. 40 MB Speicher), vom Dieselabruf mitgenutzt.
- Spanien: nur als PDF (Informe Semanal de Coyuntura) veröffentlicht, ohne feste Adresse und ohne Datei-Download → zu fehleranfällig, vorerst nicht gebaut. Frankreich (RNM/FranceAgriMer, Dateien über data.gouv.fr): von der Entwicklungsumgebung aus nicht erreichbar, daher nicht geprüft.

## Einkaufschancen bei fallenden Preisen (Methodik 3.2.0), Dieselpreis – 2026-12-07
- Entscheidung erneut geprüft: Fallende Preise bleiben **außerhalb des Risiko-Scores** (ein günstiger Preis sagt nichts über die Verfügbarkeit; der Score misst Versorgungsrisiko). Neu: Sie werden **getrennt als „Einkaufschancen“** ausgewiesen (Reiter Einkauf): Verbraucherpreise ab −2 % zum Vorjahr, Einkaufskosten der Herkunftswährung ab −3 % in 30 Tagen, Strom ab −10 % (Vorschau ggü. 7 Tage). Ab −10 % bei den Verbraucherpreisen kommt der Zusatz „Ursache prüfen“ (Überangebot, Qualität oder schwache Nachfrage). Schwellen in `prices.opportunity`. Lücken erzeugen keinen Hinweis. Die frühere Zeile in „Gute Nachrichten“ entfällt, damit nichts doppelt steht.
- Neue Quelle **EU Oil Bulletin** (Dieselpreis Österreich inkl. Steuern, €/1.000 l, wöchentlich, Verlaufsdatei der EU-Kommission als Datenstrom gelesen, ca. 45 MB Speicher). Anzeige im Reiter Disposition mit Veränderung zu 4 Wochen davor; Referenz, nicht im Score.
- Geprüft und bewusst nicht gebaut: Brenner-Dosierkalender (gilt nur Richtung Süden, für Importe aus Italien ohne Wirkung – nur als Hinweis bei Export), EUROPHYT (öffentliche Dateien enden 2021, keine laufenden Daten).

## KI: nur bezahlen, wenn etwas fehlt – 2026-12-07
- Jede Funktion je Warengruppe wird nur angefragt, wenn es keinen erfolgreichen Lauf innerhalb des Mindestabstands gibt (Achtung/Nachrichten 20 Stunden, Ausblick 72 Stunden). Neu: nach einem echten Fehlschlag 2 Stunden Pause und höchstens 3 Fehlversuche je Tag und Funktion, damit ein dauerhafter Fehler (z. B. abgelehnte oder abgeschnittene Antworten) nicht im 10-Minuten-Takt Kosten erzeugt. Fehlender Zugang und fehlende Berechnung zählen nicht. „Jetzt erzeugen“ von Hand bleibt möglich; das Tagesbudget gilt immer.

## Zeitdienst: drei Adressen, Hintergrundstart, AMA nur bei neuer Ausgabe – 2026-12-07
- `/cron/run` startet den Datenabruf als Hintergrundprozess (Antwort in unter 1 s, kein Zeitlimit des Webservers); Ersatz im Aufruf, wenn der Hoster das nicht erlaubt. Neu: `/cron/ki` (KI-Läufe, nur Fälliges, Budget bleibt Obergrenze) und `/cron/backup` (täglich, höchstens alle 20 Stunden). Sperren in den Befehlen verhindern doppelte Läufe von Zeitdienst und GitHub.
- AMA: Es wird täglich nur die Übersichtsseite geprüft; das PDF wird nur gelesen, wenn ein neuer Link erscheint (die AMA veröffentlicht etwa einmal im Monat).
- Datenquellen: Die Zeile „Anthropic“ zeigt „Eigener Bereich (KI-Einschätzung)“ und den letzten KI-Lauf statt „Nicht verbunden / Datenlücke“.

## GDACS robuster, Alarm erst bei echtem Verzug, Methodik 3.1.3 – 2026-12-07
- Der Dienst GDACS antwortet manchmal erst nach über 20 Sekunden. Abruf jetzt mit 60 s Zeitlimit und 3 Wiederholungen; Daten gelten bis 12 Stunden als aktuell (Stand wird angezeigt), darüber Datenlücke (Einstellung `max_age_minutes` je Quelle).
- `/status` und damit der Uptime-Monitor melden nur noch, wenn die Daten über die zulässige Höchstdauer hinaus alt sind – ein einzelner Fehlversuch bei aktuellen Daten löst keinen Alarm aus. In Datenquellen bleibt der Fehler sichtbar.
- Cron-Anstoß von cron-job.org getestet: Antwort `{"status":"ok","ran":2,"deferred":0,"calculated":true}`.

## Cron-Anstoß ohne Geheimnis – 2026-12-07
- cron-job.org verbietet Zugangsdaten in Adresse, Header und Antwort (Nutzungsbedingungen § 7) und speichert Antworten samt Headern. Deshalb braucht `/cron/run` jetzt **keinen Token** mehr: nur fällige Quellen, höchstens ein echter Lauf je 4 Minuten für alle Aufrufer, Begrenzung je Absender, Antwort nur als Zählung, keine Cookies/Sitzung. Token bleibt optional möglich.

## Maßnahmen: Sichtbarkeit und Löschung durch den Administrator – 2026-12-07
- Bestätigt und per Test abgesichert: Private Maßnahmen sieht nur der Verfasser (auch Administratoren nicht), geteilte alle Angemeldeten mit Verfasser. Löschen darf nur der Verfasser.
- Neu: Admin → Benutzer → „Maßnahmen löschen“: löscht alle Maßnahmen einer Person (auch geteilte) mit Bestätigung, ohne den Inhalt zu zeigen (nur die Anzahl). Im Protokoll steht nur Anzahl und Beteiligte, kein Inhalt.

## Menü gekürzt, Saison, Lieferketten-Streifen, RASFF je Sorte – 2026-12-08
- Menü: statt 8 nur noch **Heute · Sorten · Regionen · Maßnahmen · KI**. Zusammengehöriges liegt hinter einem Umschalter: Sorten = Liste / Entscheidungen / Markt & Relevanz / Saison; Regionen = Länder & Klumpen / Wetter / Ausfall-Szenario. Keine Seite entfällt, alle Adressen bleiben gültig.
- Neu: **Saison** – Kalender aller Sorten über 12 Monate (heimische Saison laut Stammdaten, Planungshilfe).
- Neu: **Lieferketten-Streifen** je Sorte (Feld & Herkunft, Transport, Lager & Qualität, Preis & Handel): Einordnung der vorhandenen Signale, kein eigener Messwert.
- Neu: **RASFF je Sorte** im Qualitäts-Reiter: Meldungen werden über eine redaktionelle Begriffsliste (`rasff_begriffe.json`, längster Treffer gewinnt) der Sorte zugeordnet; der Score bleibt unverändert (Länderzuordnung). Gilt nach dem nächsten RASFF-Abruf.
- Mockup (Beispieldarstellung) für den Export der Entscheidungen als PDF/CSV: `docs/mockups/export-entscheidungen.html`; gebaut wird erst nach Freigabe.

## Zugangsanfrage, Einladung, Passwort – 2026-12-08
- Startseite: echtes Anfrageformular (statt Platzhalter) mit Einwilligung, Köderfeld, Zeit-Token und Begrenzung (5 je Stunde). Empfängerpostfach nur in der `.env` des Servers (`FRESHRADAR_REQUEST_MAIL`), nie sichtbar.
- Admin „Zugangsanfragen“: Freischalten (Konto + Einladungs-Mail, Passwort legt die Person selbst fest), Ablehnen, Details, Zähler für neue Anfragen. Ohne Mailversand bleibt die Anfrage gespeichert und der Einladungslink wird dem Administrator angezeigt.
- Passwort: „Passwort vergessen?“ (Link 60 Min., gleiche Antwort für bekannte und unbekannte Adressen), Einladungslink 3 Tage, „Konto → Passwort ändern“ (mit aktuellem Passwort, mind. 10 Zeichen). Auch im Admin-Login.
- Mails im Stil der Plattform: Eingangsbestätigung (fasst die Angaben zusammen, nennt die nächsten Schritte, ohne Zusage) und Einladung nach Freischaltung (Link 3 Tage gültig, mit Ablaufdatum und Hinweis auf „Passwort vergessen?“ bei Ablauf).
- Offen: Impressum und Datenschutzerklärung (Text vom Betreiber) – die Einwilligung nennt sie noch nicht.

## Warum so viele „Unklar“ – Ursache und Abhilfe, Methodik 3.1.2 – 2026-12-07
- Ursache 1 (Hauptursache): Der MeteoAlarm-Abruf überschritt auf dem Server das Speicherlimit (128 MB; allein der Deutschland-Feed ist > 7 MB). Das war ein Abbruchfehler, der den **ganzen** Abruf beendete – alle Quellen nach GDACS (Wetterwarnungen, Wechselkurse, Strompreis …) wurden nie aktualisiert. Behoben: Warnungen werden als Datenstrom gelesen (Spitze 47 MB), und jede Quelle läuft in einem eigenen Prozess, ein Abbruch betrifft nur sie und wird in den Datenquellen als Fehler gezeigt.
- Ursache 2: Die geplanten GitHub-Läufe liefen nur 2-mal in 10 Stunden. Amtliche Wetterwarnungen und GDACS gelten nach 3 Stunden als veraltet.
- Abhilfe 1: Datenabruf alle 15 Minuten. Abhilfe 2: externer Zeitdienst ruft `/cron/run` auf (Token nur in der `.env`).
- Methodik 3.1.2: Sind die amtlichen Warnungen nicht aktuell oder nicht abrufbar, gilt die aktuelle Wettervorhersage (MET Norway, jetzt für alle Herkunftsregionen) als gekennzeichneter, auf 2 Punkte gedeckelter Ersatz („teilweise belegt“). Ohne Vorhersage bleibt es eine Datenlücke.
- Heute zeigt, warum Sorten „Unklar“ sind (fehlende Dimension und häufigster Grund).

## Überblick „Heute“, Rollen-Sichten, SCRM, Sortenwerte, Betrieb, Methodik 3.1.1 – 2026-12-08
- Neu: **Heute** als Startseite je Warengruppe: Änderungen seit gestern (Stufe/Handlung/Datenlage), „Jetzt handeln“, Wetterwarnungen, auffällige Seewege, KI-Hinweise, eigene Merkliste, Datenlage. Trend-Pfeile (Lage-Wert ±5) und 7-Tage-Verlauf je Sorte. Ohne Vergleichsstand (älter als 20 Stunden) steht „kein Vergleich“, nie „unverändert“.
- Neu: **Sortenansicht mit Reitern** Überblick / Einkauf / Disposition / Qualität: Preise, Markt, Alternativen und Saison (Einkauf); Lage entlang der Lieferkette, 14-Tage-Wetter der Herkunftsregion, Seewege, Transit-Hinweise (Disposition); RASFF-Meldungen mit Datum, EPPO, Regelwerk (Qualität).
- Neu (SCRM): **Ausfall-Szenario** je Herkunftsland (direkt/teilweise betroffene Sorten, Ausweichregionen in anderen Ländern; Schwelle 30 % Importanteil als Startwert), **Merkliste** und **Maßnahmen** (Besitzer, Frist, Status; privat oder geteilt, löschen nur der Verfasser).
- Neu (Admin): **Sortenwerte** – Wichtigkeit einer Sorte (1–5) festlegen oder automatisch lassen; wirkt ab der nächsten Berechnung und wird in der Herleitung benannt.
- Betrieb: tägliches **Datenbank-Backup** (`freshradar:backup`, 14 Tage, per GitHub Actions), **Frische-Watchdog** unter `/status` (200 = frisch, 503 = Verzug) für einen externen Uptime-Monitor.
- Methodik 3.1.1: Der Hinweis „Hitze-Wetter ist nicht angebunden“ in der Qualität entfällt (nicht Teil der Methodik); die Qualitäts-Dimension gilt damit bei vorhandenem EPPO und RASFF als voll belegt.
- Offene fachliche Entscheidungen: Wetter nach Anbauphase gewichten (braucht agronomische Vorgaben), Seewege als gedeckelter Zusatz im Score, Kalibrierung der Schwellen nach 4 Wochen Verlauf.

## Wetterkarte – 2026-12-08
- Neu: Wetterkarte (Europa und Welt) am Anfang der Seite „Wetter“: Regen oder Temperatur je Herkunftsregion für heute, 7 und 14 Tage. Aktive Herkunftsregionen sind hervorgehoben, Datenlücken grau. Vorhersage (Modellwerte), nicht im Score.
- Neue Quelle Open-Meteo (nur Anzeige). **Lizenz offen:** ohne Key läuft der kostenlose Zugang, der nur für nicht-kommerzielle Nutzung gilt; für den Betrieb kommerziellen Plan wählen und Key unter Datenquellen eintragen. Auf der Seite steht der Hinweis, solange kein Key hinterlegt ist.
- Kartenumrisse: Natural Earth (gemeinfrei), erzeugt mit `tools/build_maps.py`.

## Markt & Relevanz, Wetter, Apple-Feinschliff, Methodik 3.1.0 – 2026-12-08
- Neu (Benutzerseite): **Markt & Relevanz** – Importwert und -menge (12 vollständig gemeldete Monate), AT-Ernte, heimischer Angebotsanteil (= Ernte ÷ (Ernte + Importmenge), Näherung ohne Export/Lager), Herkunftskonzentration (HHI: niedrig < 0,25, hoch ≥ 0,5). Reine Anzeige, nicht im Score. Datenlücke statt 0, auch wenn nur die Menge fehlt.
- Neu: **Wetter** – je aktuellem Herkunftsland amtliche Warnungen (MeteoAlarm) bzw. Vorhersage (MET Norway, „nicht amtlich“), für Österreich zusätzlich regionale GeoSphere-Hinweise. Beobachtetes Wetter/Karten sind nicht angebunden.
- Comext-Abruf holt zusätzlich die Importmengen (100 kg). Scheitert nur die Mengenabfrage, bleibt der Wertabruf gültig; die Menge wird als Datenlücke geführt.
- Übersicht und Entscheidungen im Apple-Stil überarbeitet (Liste statt Tabelle, Segment-Schalter, ruhigere Flächen, größere Typografie).

## Gliederung nach Warengruppe, KI-Läufe von Hand – 2026-12-08
- Benutzerseite: `/app` = Warengruppen-Auswahl (bei nur einer verfügbaren Gruppe direkt weiter), darunter je Gruppe die Bereiche. Adressen jetzt `/app/obst-gemuese/…` (alte Adressen leiten weiter). Die Auswahl erscheint automatisch, sobald ein zweites Radar in `config/radars.php` auf „available“ steht und eine `home`-Route hat.
- Admin: Navigation gegliedert in „Obst & Gemüse“ (Übersicht, KI-Einschätzung, Datenquellen, Methodik) und „Verwaltung“ (Benutzer).
- KI-Einschätzung: „Alle 18 jetzt erzeugen“ und „Diese Gruppe erzeugen“ (Warteschlange, ein Lauf je Anfrage, stoppt bei Tagesbudget).
- Entscheidung: Klumpen-Startwert bleibt 5 Sorten; Überprüfung nach 4 Wochen Echtdaten, danach Gewichtung nach Wichtigkeit statt reiner Zählung.

## Regionen, Methodik-Seite (Admin), überarbeitete Benutzerseite, Methodik 3.0.4 – 2026-12-08
- Neu: Benutzerseite „Regionen“ (Sorten je Herkunftsland, Lage, Klumpenrisiko ab 5 Sorten je Land – Startwert in `freshradar_methodik.php`).
- Neu: Admin-Seite „Methodik“ (nur Administratoren), alle Werte live aus der Konfiguration.
- Entscheidung des Auftraggebers: Preisrichtung bleibt „nur Anstieg zählt“.
- Benutzerseite: Sortendetail und KI-Einschätzung neu gestaltet (Ausblick mit Zeitraum und Richtung, Sortennamen statt Schlüssel, Belege aufklappbar); „Lage-Wert“ wird bei „Unklar“ nicht mehr gezeigt.

## Benutzerseite, Benutzerverwaltung, Entscheidungen, Methodik 3.0.3 – 2026-12-08
- Neu: Benutzerseite unter `/app` (Anmeldung unter `/anmelden`): Obst & Gemüse, Entscheidungen, KI-Einschätzung, Sortendetail mit Quelle und Stand. Alle angemeldeten Benutzer sehen derzeit alle Dashboards; Einschränkungen folgen später.
- Neu: Benutzerverwaltung im Admin (Benutzer anlegen, bearbeiten, sperren, löschen; Rollen Benutzer/Administrator). Keine Selbstregistrierung. Der letzte Administrator kann nicht gelöscht, herabgestuft oder gesperrt werden. Alle bisherigen Konten wurden Administratoren. Das Admin-Panel ist nur noch für aktive Administratoren offen.
- Neu: Entscheidungen – alle Sorten nach Handlungsstufe (Sofort prüfen, Hohe Aufmerksamkeit, Datenlage prüfen, Beobachten, Normal), Filter nach Rolle (Einkauf, Disposition, Qualitätsmanagement; abgeleitet aus dem stärksten Treiber).
- Methodik 3.0.3: Bei Herkunft im Euroraum zählt „kein Währungsrisiko“ nicht mehr als belegter Preis-Teilwert. Fehlten Preisindex und Strompreis, entstand sonst „Preise: 0 (teilweise belegt)“ – eine stille Null. Jetzt Datenlücke.

## KI-Einschätzung – 2026-12-07
- Neu: je Warengruppe (6 Gruppen) die drei KI-Funktionen **Achtung**, **Ausblick** und **Nachrichten**, Admin-Seite „KI-Einschätzung“ mit Quelle, Stand und Kennzeichnung „KI-generiert, nicht im Score“.
- Belegpflicht im Code: Aussagen brauchen eine nummerierte Tatsache samt wörtlichem Zitat; Nachrichten nur mit Adresse aus den echten Suchtreffern (Datum aus dem Treffer, nicht vom Modell). Ohne Beleg verworfen und mit Grund protokolliert.
- Tagesbudget 2 € (hart, auch bei „Jetzt erzeugen“), Verbrauch je Gruppe und Funktion gemessen. Mindestabstände: Achtung/Nachrichten 20 h, Ausblick 72 h.
- Modell Standard Sonnet 5.5 (`config/freshradar_ki.php`). Preis der Websuche ist eine Annahme und mit der Preisliste abzugleichen.
- Täglicher Lauf per GitHub Actions (`freshradar-ki.yml`).

## Methodik 3.0.2 – 2026-12-06
- Wetter ohne amtliche Warnquelle: Vorhersage von MET Norway (kostenlos, kommerziell nutzbar mit Quellenangabe) statt „Unklar“. Gedeckelt auf 2 Punkte, als nicht amtlich gekennzeichnet.
- Hohe Anfälligkeit hebt nur noch von „Beobachten“ auf „Erhöht“, nie auf „Kritisch“.
- Navigation: „Obst & Gemüse“ statt „FreshRadar Übersicht“.

## Datenquellen komplett – 2026-12-06
- Neu angebunden: RASFF (mit Qualitätszuschlag), EPPO, ENSO, PortWatch, DG AGRI, Statistik Austria (VPI, Großhandel), JRC MARS, GeoSphere, AMA (monatlicher PDF-Link, Tabelle aus dem PDF).
- Behoben gegenüber dem Altsystem: JRC nahm den ersten statt den neuesten Bulletin-Link (blieb auf einer Ausgabe von September); AMA-Adresse im Fachpaket falsch („gemuese“, richtig „gemuse“); ENSO-Stufen als Zahlenschlüssel überschrieben sich.
- Admin: Referenzangaben je Sorte („Weitere Informationen“) und „Klima und Seewege“ in der Übersicht, jeweils mit Quelle und Stand.

## Methodik 3.0.1 – 2026-12-06
- Lage-Wert wird als 0–100 ausgewiesen (einheitlich mit der Wichtigkeit). Berechnung und Schwellen unverändert.

## Zugänge im Admin – 2026-12-06
- API-Zugänge Dritter werden im Admin eingetragen (verschlüsselt, nur schreibend, nie angezeigt, aus Fehlermeldungen entfernt). Projektregel in `CLAUDE.md` entsprechend angepasst.

## FreshRadar Methodik 3.0.0 – 2026-12-06
- Neue Methodik: Lage (aktuelle Signale) und Anfälligkeit (dauerhafte Eigenschaften) getrennt; fünf Lagestufen in Worten; eine einheitliche Handlungsstufe aus Lage × Wichtigkeit; Lücken statt stiller Nullen; nur Kostenanstieg zählt als Preisrisiko; Importkonzentration über die letzten drei vollständigen Monate; „Gute Nachrichten“ je Sorte.
- Admin: „FreshRadar Übersicht“ (alle 60 Sorten, Detailfenster mit Quelle und Stand), „Datenquellen“ (Status, Internetseite, Zugang, manueller Abruf).
- Daten: Collector GDACS, MeteoAlarm, Wechselkurse, Strompreis, Comext-Importe, HICP-Preisindex, Erntemenge (Eurostat). Stammdaten: 60 Sorten, Regionen, Länder.
- Abruf per GitHub Actions (stündlich, nur fällige Quellen), Berechnung danach.

## Unveröffentlicht – CommodityRadar: Herkunft der Importe (Anfälligkeit), Methodik 1.1.0
- Neuer Abruf `comext_commodities` (Eurostat Comext): Importe je Rohstoff nach Lieferland, Summe der letzten 12 Monate, für **Österreich und Deutschland** (Warencodes je Rohstoff in `config/commodities.php`, 42 Rohstoffe, mehrere Codes werden zusammengezählt). Schweiz: Datenlücke mit Grund (die Schweizer Zollstatistik ist für diese Warengruppen noch nicht angebunden). Fehlende Meldungen sind Datenlücken, Sammelcodes zählen nicht als Land.
- **Anfälligkeit (Herkunft)** als eigener Wert **neben** der Lage (wie im FreshRadar, nicht in der Lage): Konzentration der Lieferländer (HHI), hoch ab 0,60 oder wenn ein Land ab 80 % liefert, mittel ab 0,35, sonst niedrig; unter 6 Monaten Daten = Datenlücke. Wichtig: Die Zollstatistik nennt bei EU-Käufen das **Versandland**, nicht den Ursprung (Deutschland ist z. B. Handelsplatz für Metalle). Deshalb wird „niedrig“ nur behauptet, wenn die Importe nicht zu mindestens 50 % aus EU-Ländern kommen – sonst „nicht aussagekräftig“ (z. B. Kakao über Niederlande/Belgien). Das steht auch in der Anzeige und in „So wird bewertet“.
- **Methodik 1.1.0:** die frühere Dimension „Versorgung & Herkunft“ in der Lage entfällt (war Datenlücke und gehört fachlich zur dauerhaften Anfälligkeit); die Lage besteht aus Preis, Schwankung, Währung (Ereignisse & Wetter noch Datenlücke).
- Anzeige: „Woher kommt …?“ mit Anteilen je Lieferland auf dem Rohstoff-Blatt, Spalte „Abhängigkeit“ in den Listen und im Export, Anfälligkeit in den KI-Fakten (nur wo sie auffällt).

## Unveröffentlicht – CommodityRadar: KI-Einschätzung und Export
- **KI im CommodityRadar** (gleiche Regeln: nur mit Beleg, Belegprüfung im Code, nie in der Lage, keine Kauf-/Verkaufsempfehlung): Achtung (20 Std.), Ausblick (72 Std.) und Nachrichten mit Websuche (20 Std.). Weil Weltmarktpreise für alle Märkte gleich sind, gibt es **eine** Gruppe (Preise in US-Dollar) statt je Markt – das spart Kosten. Fakten ohne Quellennamen; Begründungen nur dort, wo etwas auffällt (spart Eingabe-Token). Neue Kundenseite „KI“ im Rohstoff-Menü.
- **Budget:** je Bereich 2 € (Obst & Gemüse, Energie, Rohstoffe), zusammen höchstens **6 €** pro Tag; **Ein-/Aus-Schalter je Bereich** im Admin (jetzt drei). Ist ein Bereich erreicht, pausiert nur er, die anderen laufen weiter; das Gesamtbudget stoppt alles.
- **Export** der Rohstoff-Lage als **PDF (A4)** und **CSV (Excel)**: Lage je Gruppe, „Meine Rohstoffe“ des Benutzers mit Kostenanteil und Wirkung, Einkaufschancen, alle Rohstoffe mit Preis in €/CHF/US-Dollar und Veränderungen, Lage und Lücken. Mit CHECKALL-Logo, „Keine erfundenen Zahlen“ und Methodik, ohne Quellennamen (nur die Quellenangabe der Weltbank-/EZB-Daten).

## Unveröffentlicht – CommodityRadar Schritt 2: Methodik 1.0.0 und „Meine Rohstoffe“
- **Methodik 1.0.0** (`config/commodityradar_methodik.php`, reine Engine `app/Modules/CommodityRadar/Risk/CommodityEngine.php`): Lage je Rohstoff und Markt aus **Preis** (Veränderung zu Vormonat und 3 Monaten gemessen an der üblichen Schwankung des Rohstoffs – so gilt für Gold dasselbe Maß wie für Kakao), **Schwankung** (letzte 12 Monate gegenüber der gesamten gespeicherten Zeit) und **Währung** (Wertverlust von € bzw. CHF gegenüber dem US-Dollar in 3 Monaten – der einzige Unterschied zwischen AT/DE und CH). Herkunft/Versorgung und Ereignisse/Wetter sind Datenlücke bis zur Anbindung. Stufen 20/40/60 %, weniger als 2 Dimensionen mit Daten = Unklar. Schwellen als Paare (Kommazahlen als PHP-Schlüssel würden gerundet).
- **Einkaufschancen** (ungewöhnlich starker Rückgang, außerhalb des Scores), **Lage je Gruppe**, **„Was ist neu seit gestern?“**; Bewertungen werden in `commodity_scores` gespeichert, aber nur bei Änderung oder nach 20 Stunden (Monatswerte ändern sich selten); Aufbewahrung 14 Tage alle, danach je Tag der letzte bis 400 Tage.
- **„Meine Rohstoffe“** (Tabelle `commodity_watch`): Merkliste je Benutzer mit optionalem **Kostenanteil in %**. Daraus ergeben sich die Wichtigkeit (ab 10 % hoch, ab 3 % mittel) und die rechnerische Wirkung auf die Materialkosten (Anteil × Preisänderung zum Vormonat, keine Prognose). Auf „Heute“ und je Rohstoff.
- Die Datenquelle `wb_pinksheet` zählt jetzt als „fließt in die Berechnung“. „So wird bewertet“ erklärt alle Schwellen live aus der Konfiguration; Hinweis im Admin unter Methodik.
- Noch offen: Herkunft/Anfälligkeit aus Importstatistik, Export, KI, Gegenprüfung der Weltbank-Preise mit den IWF-Reihen.

## Unveröffentlicht – CommodityRadar Schritt 1 (Beta), Startseite, Tab-Symbol
- **CommodityRadar (Rohstoffe)** als Beta: neues Modul `app/Modules/CommodityRadar`, Abruf `wb_pinksheet` (Weltbank „Pink Sheet“, Excel, Monatswerte in US-Dollar, bis zum Vormonat) mit **42 Rohstoffen** in 5 Gruppen (Metalle, **Edelmetalle**, Landwirtschaft & Lebensmittel, Dünger, Holz & Naturfasern) und 5 Weltbank-Indizes; Wechselkurse EUR/USD und EUR/CHF (EZB, Monatsmittel). Energie bleibt im EnergyRadar. Reihen ohne aktuellen Wert (z. B. Gerste) oder mit zu altem Wert (über 4 Monate) sind Datenlücken, nie 0; fehlt der Kurs, wird ehrlich in US-Dollar gezeigt.
- Seiten `/app/rohstoffe`: Heute (Index-Kacheln, größte Bewegungen, Gruppen, Preisübersicht), Rohstoffe (Liste mit Gruppenfilter und Suche), Blatt je Rohstoff (Verlauf 1/3/5/10 Jahre, Veränderung zu Vormonat/3 Monaten/Vorjahr), So wird bewertet. Preise in € bzw. CHF je Markt oder in US-Dollar. Noch **keine Lagebewertung** (Methodik 1.0.0 folgt).
- `XlsxRows` kann jetzt ein benanntes Tabellenblatt lesen.
- **Startseite:** EnergyRadar und CommodityRadar stehen als **Beta** mit „Radar öffnen“; die Zahlen der Datenquellen zählen jetzt **alle** Radare zusammen (angebunden / in der Berechnung / Kontext und Belege). Die Energie-Quellen zählen als „fließen in die Berechnung“. Die Leiste im FreshRadar zählt weiter nur dessen eigene Quellen.
- **Tab-Symbol (Favicon):** neues CHECKALL-Zeichen (blaues Quadrat mit weißem Haken) als SVG, ICO und Apple-Touch-Icon für Portal, Kundenbereich, Anmeldung und Admin; das alte leere `favicon.ico` ist ersetzt.

## Unveröffentlicht – EnergyRadar: KI-Einschätzung, Budget je Bereich, Ein-/Aus-Schalter
- **KI im EnergyRadar** (gleiche Regeln wie FreshRadar: nur mit Beleg, Belegprüfung im Code, nie in der Lage, keine Kauf-/Verkaufsempfehlung): je Markt **Achtung** (alle 20 Std.) und **Ausblick** (alle 48 Std.), dazu einmal **Nachrichten** für DACH/Europa (Websuche, alle 20 Std.). Die Fakten sind die Messwerte, Lage und Datenlücken des Marktes, ohne Quellennamen. Neue Kundenseite „KI“ im EnergyRadar.
- **Budget je Bereich:** Obst & Gemüse 2 €, Energie 2 € pro Tag, zusammen höchstens 4 € (`config/freshradar_ki.php`). Ist ein Bereich erreicht, pausiert nur dieser; das Gesamtbudget stoppt alles.
- **Ein-/Aus-Schalter je Bereich** im Admin unter KI-Einschätzung (Tabelle `ai_switches`; ohne Eintrag = an, aktuell beide an). Aus = keine Anfragen, keine Kosten (auch nicht von Hand), und Kunden sehen für diesen Bereich keine KI-Texte.
- **Kostenbremse:** Märkte, die kein Kunde nutzt (Deutschland, Schweiz), bekommen keine KI-Läufe; Österreich läuft immer. Modell bleibt Sonnet mit niedrigem/mittlerem Aufwand; Websuche nur bei den Nachrichten (höchstens 3 Suchen je Lauf).

## Unveröffentlicht – EnergyRadar: Methodik 1.1.0 – Ausblick Wind und Sonne
- Neuer Abruf `energy_forecast` (Energy-Charts, Day-Ahead-Prognose für Wind, Photovoltaik und Last; AT, DE, CH, alle 3 Stunden). Für jeden Markt: Wie viel vom erwarteten Verbrauch decken Wind und Sonne in den nächsten Stunden – verglichen mit den letzten 7 Tagen zur gleichen Tageszeit. Fehlt eine der drei Prognosen (z. B. Schweiz: nur heute), gibt es keinen Wert (Datenlücke), nichts wird ergänzt.
- Methodik **1.1.0**: Dimension „Erzeugungspotenzial“ beim Strom ist jetzt befüllt: Rückgang gegenüber den letzten 7 Tagen ab 15/30/50 % = 1/2/3 Punkte, dazu +1 bei Dunkelflaute (unter 10 % Deckung in einem 6-Stunden-Fenster). Prognosezeitraum unter 6 Stunden = Datenlücke. Ist die übliche Abdeckung zur Tageszeit ohnehin unter 10 % (nachts), ist ein niedriger Wert nicht auffällig.
- „Heute“: neuer Abschnitt „Ausblick Wind und Sonne“ mit Zeitraum, Abdeckung und Vergleich.
- Hinweis: Die Prognose reicht je nach Markt und Tageszeit nur etwa 9–48 Stunden voraus (nicht 7 Tage); der Zeitraum steht immer dabei.

## Unveröffentlicht – EnergyRadar: Export
- Export der Lage je Markt als **PDF (A4)** und **CSV (Excel)**: Lage und Handlung je Energieträger mit Begründung und Datenlücken, Einkaufschancen, Kennzahlen mit Vorperiode/Vorjahr und Bezug. Mit CHECKALL-Logo, Satz „Keine erfundenen Zahlen“ und Methodik; keine Quellennamen (nur die lizenzbedingte Namensnennung der Strommarktdaten, CC BY 4.0). Links unter „Lage je Energieträger“ auf „Heute“; nur mit freigeschaltetem Radar.

## Unveröffentlicht – EnergyRadar: Lage speichern und „was ist neu seit gestern“
- Neue Tabelle `energy_scores`: Lage, Handlung und Eingabewerte je Markt und Energieträger, komprimiert gespeichert; wird mit jedem `freshradar:berechnen` (stündlich nach dem Abruf) geschrieben. Aufbewahrung: 14 Tage alle Läufe, danach der letzte Lauf je Tag bis 400 Tage. Ein Fehler im EnergyRadar stoppt die FreshRadar-Berechnung nicht.
- „Heute“: Abschnitt „Was ist neu seit gestern?“ (Stufe/Handlung/Datenlage geändert) – Vergleich mit der Berechnung, die mindestens 20 Stunden zurückliegt; ohne Vergleichsstand steht das so da.

## EnergyRadar Schritt 2: Methodik 1.0.0 (Lagebewertung)
- Neue versionierte Konfiguration `config/energyradar_methodik.php` (1.0.0) und reine Engine `app/Modules/EnergyRadar/Risk/EnergyEngine.php`; Eingaben baut `EnergyAssessment` aus den Messwerten.
- Bewertet werden **Strom** (Preis gegen 7-Tage-Schnitt + Preisspitze, Netto-Import), **Erdgas** (Preis gegen Vormonat/Vorjahr, Seewege) und **Öl & Treibstoffe** (Brent gegen 30 Tage, Diesel gegen Vorwoche, Seewege). Stufen wie FreshRadar (20/40/60 %); weniger als 2 Dimensionen mit Daten = „Unklar“, nie Entwarnung.
- Fallende Preise = Einkaufschancen, außerhalb des Scores. Handlung = Lage × Wichtigkeit (Startwerte je Markt, kuratiert).
- Noch Datenlücken: Gasspeicher, Wind-/Sonnenprognose (Erzeugungspotenzial), Anfälligkeit (Importabhängigkeit). Wasserkraft, Wind, PV, Biomasse, Kohle, Atom, CO₂ werden gemessen, aber noch nicht bewertet.
- Darstellung: Lage-Karten auf „Heute“ und „Energieträger“, Einkaufschancen, vollständige Erklärung aller Schwellen unter „So wird bewertet“ (live aus der Konfiguration) und Hinweis im Admin unter Methodik.
- Noch nicht enthalten: Verlauf der Lage („seit gestern“), Export, KI-Einschätzung, Maßnahmen.

## EnergyRadar Schritt 1 (Beta)
- Neues Modul `app/Modules/EnergyRadar`: Abrufe `energy_power` (Energy-Charts: Strompreis Day-Ahead je Stunde heute/morgen mit Vergleichswerten, aktueller Erzeugungsmix, Erneuerbaren-Anteil, Austausch; für AT, DE, CH) und `fred_energy` (Brent täglich, Erdgas EU, Kohle, Uran monatlich). Ausfall einer Reihe = Datenlücke, nie 0; veraltete Werte werden als Datenlücke gezeigt.
- Seiten unter `/app/energie`: Heute (Kacheln, Preisverlauf, Erzeugungsmix, Preistabelle mit Vorperiode/Vorjahr/Verlauf, DACH-Vergleich), Energieträger, So wird bewertet. Quellennamen nur für Admins sichtbar; die nach CC BY nötige Namensnennung steht in der Fußzeile.
- Radar-Registry: EnergyRadar von „Planung“ auf „Beta“. Sichtbar für alle Benutzer, bei denen das Radar angehakt ist (Admins immer).
- Quellen mit `radar => energy` zählen nicht in die Datenbasis-Leiste des FreshRadar.
- Noch **keine Lagebewertung** (Methodik 1.0.0 folgt), Gasspeicher/CO₂/Terminpreise = Datenlücke.
- `docs/mockups/energie-radar.html`: Beispieldarstellung (Platzhalterwerte).
