# Changelog – FrischeRadar

Alle nennenswerten Änderungen am Plugin stehen hier. Format angelehnt an
[Keep a Changelog](https://keepachangelog.com/de/1.1.0/), Versionierung nach
[Semantic Versioning](https://semver.org/lang/de/) (`MAJOR.MINOR.PATCH`):

- **MAJOR** – grundlegend neues Konzept oder Änderung, die Bestehendes inhaltlich verändert
- **MINOR** – neue Funktion, abwärtskompatibel
- **PATCH** – Fehlerbehebung ohne neue Funktion

**Regel ab 3.2.0:** Jede Auslieferung bekommt einen Versionssprung und einen Eintrag hier –
die Version steht im Plugin-Header (`frischeradar.php`), in der Konstante `FRR_VERSION`
und im ZIP-Dateinamen.

Die Versionen 3.0.0 und 3.1.0 sind rückwirkend aus der Git-Historie und den Auslieferungen
zugeordnet; vorher stand die Version unverändert auf 2.0.0.

## [3.11.0] – 2026-10-20

### Hinzugefügt
- **Morgenlage, Wetter: neuer Reiter „Letzte 7 Tage“** (steht vorn und ist vorgewählt). Er zeigt auf der Karte, wie warm und wie nass die vergangene Woche gegenüber dem Üblichen war, damit bereits gefallener
  Regen sichtbar ist (z. B. Starkregen in Spanien). Quelle ist die Modellanalyse des ECMWF AIFS über Open-Meteo (`past_days`), also keine Stationsmessung; das steht im Hinweis unter der Karte.
- Neue Rangliste „Stärkster Tagesniederschlag“ (ab 20 mm an einem Tag) für die letzten 7 Tage sowie Woche 1 und 2; der stärkste Tag steht auch im Tooltip jedes Kartenpunkts.
- Abschnittstitel und Methodik (Abschnitt 23) angepasst.

### Geändert
- Das Klimanormal deckt jetzt auch die zurückliegende Woche ab (Fenster beginnt 9 Tage vor dem Abruf). Beim ersten Lauf nach dem Update baut es sich daher einmal neu auf (schrittweise, siehe 3.10.1).

## [3.10.1] – 2026-10-20

### Behoben
- **Wetterausblick blieb auf dem Live-System leer**: Der erstmalige Aufbau des Klimanormals (10 Jahre Archivdaten, mit Wartezeiten wegen des Minutenlimits von Open-Meteo) dauerte mehrere Minuten in einem einzigen Aufruf und konnte an
  Zeitlimits des Servers scheitern. Der Aufbau läuft jetzt schrittweise (höchstens 4 Jahre je Aufruf, Teilergebnisse bleiben gespeichert) und setzt sich über einen Folgetermin (WP-Cron, 75 Sekunden später)
  selbst fort. Bis alles vorliegt, steht im Gesundheitsbereich „Klimanormal wird aufgebaut (x von 10 Jahren)“. Ein Jahr, das dreimal nicht lieferbar ist, wird übergangen; es genügen mindestens 5 Jahre.

## [3.10.0] – 2026-10-20

Wetteraussichten für die nächsten drei Wochen am Ende der Morgenlage (Referenz, kein Einfluss auf den Gesamtscore).

### Hinzugefügt
- **Neue Quelle „Wetterausblick 3 Wochen“** (Open-Meteo, ohne Key): ECMWF AIFS für Woche 1 und 2, ECMWF-EC46-Ensemble (Mittel der Mitglieder) für Woche 3, jeweils für 36 Rasterpunkte
  in Europa und den Herkunftsregionen. Abweichung der Höchsttemperatur und des Niederschlags gegenüber dem Mittel 2016 bis 2025 (Open-Meteo-Archiv, wird etwa alle drei Wochen neu berechnet).
  Frostnächte und Hitzetage (ab 32 °C) für Woche 1 und 2. Abruf täglich im Lauf „Klima und Logistik“ (07:25), Anzeige im Gesundheitsbereich mit Aktualisierung und nächstem Abruf.
- **Morgenlage, neuer Abschnitt „Wetteraussichten für die nächsten drei Wochen“** ganz unten: Karte mit Umschalter Woche 1/2/3 und Temperatur/Niederschlag, Legende, Hinweis zur Verlässlichkeit
  und Rangliste der auffälligsten Punkte. Woche 3 ist als Trend gekennzeichnet.
- Methodik, neuer Abschnitt 23 zur Herkunft und Aussagekraft der Aussichten.

### Behoben
- Morgenlage: WordPress wandelte in einem Skript `&&` in `&#038;&#038;` um und brach so das Laden der Karten ab; die betroffenen Vergleiche sind umgeschrieben.

## [3.9.0] – 2026-10-12

Drei weitere Datenquellen, jeweils ohne Key, automatisch geladen und als Referenz angezeigt (kein Einfluss auf den Gesamtscore).

### Hinzugefügt
- **NOAA ENSO (El Niño / La Niña)**: Textdatei mit festen Spalten (`oni.ascii.txt`), täglich geprüft, Daten monatlich. Aktuell: sehr starker El Niño (Index +2,16, Juli bis September 2026).
  Im Produkt-Detail erscheint ein Klima-Hinweis für Herkunftsländer, die bei El Niño typischerweise betroffen sind (Peru, Ecuador, Brasilien, Kolumbien, Südafrika, Costa Rica); die Zuordnung ist
  klimatologisches Allgemeinwissen und als solches gekennzeichnet. Auf der Morgenlage im neuen Abschnitt „Klima-Treiber und Seewege“.
- **IMF PortWatch (Seewege-Engstellen)**: öffentliche ArcGIS-REST-Schnittstelle, 8 Engstellen (Suezkanal, Bab-el-Mandeb, Straße von Hormus, Panamakanal, Gibraltar, Bosporus, Kap der Guten Hoffnung,
  Dover). 7-Tage-Schnitt der Durchfahrten gegenüber den 28 Tagen davor und gegenüber dem Vorjahreszeitraum; „auffällig“ bei ≥ 20 % bzw. ≥ 50 % Abweichung. Daten stammen aus Satelliten-AIS (geschätzt) und sind
  etwa eine Woche alt. Der Vorjahresvergleich zeigt dauerhafte Einbrüche: Straße von Hormus aktuell rund 95 % unter dem Vorjahr (seit März 2026 nur noch 2 bis 13 statt 70 bis 100 Durchfahrten pro Tag).
- **Eurostat Comext, monatliche Importmengen**: Menge der letzten drei Monate gegenüber dem Vorjahreszeitraum je Warenposition (JSON-API, dieselbe wie die bestehende Außenhandelsabfrage), im Produkt-Detail
  unter Importabhängigkeit als Referenz; bei Sammelpositionen nicht angezeigt.
- Backend: „Jetzt aktualisieren“ für Klima und Seewege; täglicher Lauf 07:25; Takt und nächster Abruf in „Quellen & Gesundheit“; der Knopf „Alle Quellen jetzt neu abrufen“ umfasst die neuen Quellen.

## [3.8.0] – 2026-10-12

### Hinzugefügt
- **Beobachtetes Wetter als Ersatz für fehlende amtliche Warnungen**: Für Herkunftsländer ohne MeteoAlarm-Abdeckung (außerhalb Europas) oder bei Abruffehler zählt die Dimension „Wetter“
  jetzt ersatzweise das beobachtete Wetter der Region (Open-Meteo, 7 Tage zurück + 7 Tage Vorschau) statt einer Lücke. Nur akute Ereignisse zählen (Frost, Hitze ab 35 °C, Sturmböen);
  der Niederschlags-/„Dürre“-Anteil bleibt außen vor, weil er auf nur 14 Tagen beruht und Trockenregionen mit Bewässerung dauerhaft als gefährdet zeigen würde.
  Die Stufen entsprechen der Skala der amtlichen Warnungen und sind bei 2 („schwer“) gedeckelt. Im Produkt-Detail als „Beobachtung“ gekennzeichnet; die Datenabdeckung nennt die Ersatzquelle.
  Betroffen sind 17 Sorten; Sorten ohne Region (Holunder) bleiben eine Lücke.
- **Kennzeichnung der Preisindizes**: Der Eurostat-Index im Score heißt „Mixindex“ (ein Index für alle Sorten einer Kategorie); der Statistik-Austria-Index zeigt „Gruppenindex“ bzw. „Mixindex
  (Obst/Gemüse gesamt)“ und ist als „Referenz“ markiert.

### Geändert
- Wegen der neuen Wetter-Werte verschieben sich die Gesamtrisiken der betroffenen Sorten: bisher wurden die übrigen Dimensionen bei fehlender Wetter-Dimension hochgerechnet, was die
  Werte nach oben zog (z. B. Kirsche 5,6 → 4,9, Banane 5,2 → 4,5). Zwei Sorten wechseln dadurch von rot auf gelb (Limette, Melanzani).

## [3.7.1] – 2026-10-11

### Hinzugefügt
- **„Quellen & Gesundheit“ zeigt je Datenquelle den Takt und den nächsten Abruf.** Bisher standen bei den geplanten Läufen nur Quellen mit eigenem Termin; alle anderen
  (Wetter, Warnungen, Eurostat, Währung, Strompreis …) laufen in der Hauptberechnung alle 15 Minuten und werden erst abgerufen, wenn ihr Zwischenspeicher abgelaufen ist
  (10 Min., 1 Std. oder 24 Std.). Das steht jetzt in der Quellentabelle (Spalten „Aktualisierung“ und „Nächster Abruf“) und in einem Erklärtext über den Läufen.
- **Knopf „Alle Quellen jetzt neu abrufen“**: leert die Zwischenspeicher der Datenquellen, startet JRC MARS, RASFF, AMA und Statistik Austria und führt die Hauptberechnung aus.
  KI-Läufe sind bewusst nicht enthalten (kostenpflichtig, eigene „Jetzt testen“-Knöpfe).

### Behoben
- Die Anzeige „veraltet“ in der Quellentabelle nutzte für alle Live-Quellen dieselbe 6-Stunden-Grenze und meldete Quellen mit 24-Stunden-Zwischenspeicher (Eurostat) fast den
  ganzen Tag fälschlich als veraltet. Das erlaubte Alter richtet sich jetzt nach dem Takt der jeweiligen Quelle.

## [3.7.0] – 2026-10-11

### Hinzugefügt
- **Statistik Austria Open Data** (`includes/statistik-austria.php`, täglicher Lauf 07:20, „Jetzt aktualisieren“ im Backend): Verbraucherpreisindex Obst/Gemüse nach Produktgruppen
  (Basis 2025, COICOP 2018, aktuell bis 2026-08) und Großhandelspreisindex für Obst, Gemüse und Kartoffeln (CPA 46.311, bis 2026-09). Erscheint im Produkt-Detail
  unter Preise als Referenz (nicht im Score). Der gesamte Katalog wurde geprüft: Landwirtschaftliche Daten gibt es dort nicht; Außenhandel nach Warenposition nur als
  Jahreswerte bis 2024 (nicht aktuell), daher bleibt Eurostat Comext dafür maßgeblich. Veraltete Perioden (> 4 Monate) werden nicht angezeigt.
- **MeteoAlarm über die JSON-Schnittstelle**: nur aktuell gültige Warnungen (abgelaufene Meldungen bleiben dort im Feed und werden herausgefiltert; Österreich hatte 22
  Meldungen, alle abgelaufen), je Warnung Stufe, Gefahrenart und Gebiet. Neu: Gefahrenarten (Wind, Gewitter, Starkregen, Frost, Hitze …), Zahl der betroffenen Gebiete und
  Warnungen der nächsten 48 Stunden; Rückfall auf den Atom-Feed bei Ausfall. Länderliste um Polen, Portugal, Schweiz, Slowenien, Kroatien, Tschechien, Slowakei, Rumänien und
  Bulgarien erweitert (Wetter-Überblick Europa auf der Morgenlage).
- **AMA**: Ausgabedatum und Kalenderwochen werden aus dem Bericht gelesen („Ausgabe vom 29. August 2026, KW 32–35“) und beim Preis genannt; Zeilen mit abweichender Wochenzahl
  (verrutschte Spalten) werden verworfen.

### Behoben
- **AMA-Preise fehlten bei geänderten Produktbezeichnungen**: Die Bezeichnungen wechseln je Ausgabe („Äpfel“ im Juli, „Apfel“ im August; „Tomaten“ bzw. „Paradeiser“; „Marille“ statt „Marillen“).
  Der Abgleich ist jetzt tolerant (Umlaute, Einzahl/Mehrzahl, Synonyme); von 46 zugeordneten Sorten finden sich in der August-Ausgabe 30 (die übrigen stehen saisonbedingt nicht darin).
  Außerdem zählt je Herkunft die letzte Woche *mit* Meldung (nicht nur die letzte Spalte), und die Kalenderwoche wird beim Preis genannt.
- **Dauerhafter „HTTP-Fehler“ bei MeteoAlarm im Backend**: Albanien ist nicht an MeteoAlarm angebunden (Feed liefert 404) und hat die ganze Quelle bei jedem Lauf auf „Fehler“
  gesetzt. Länder ohne Feed gelten jetzt als „nicht abgedeckt“; der Quellenstatus wird aus dem Abrufstatus je Land abgeleitet („teilweise (Ausfall: …)“ statt Totalfehler).

## [3.6.1] – 2026-10-11

Datenprüfung der Verarbeitung im Hintergrund; Korrekturen der dabei gefundenen Fehler.

### Behoben
- **Herkunft und Flagge passten nicht zusammen**: Die Flagge und die Prozentzahl neben der Region gehörten zum größten *Importpartner* der Außenhandelsstatistik
  (z. B. Belgien bei Kiwi), nicht zur Region. Jetzt steht die Flagge des Landes der aktiven Region vor der Region, der Importpartner getrennt dahinter
  („Import v. a. 🇧🇪 75 %“).
- **Anbau in Österreich nur mit amtlichem Beleg**: Meldet Eurostat für eine Kultur keine österreichische Ernte (0 t, z. B. Kiwi, Tafeltraube), wird die Sorte nach der
  Importherkunft bewertet statt nach einer österreichischen Region, in der nichts geerntet wird; ein Hinweis nennt den Grund.
- **Preisindex war 10 Monate alt**: Eurostat hat die HICP-Reihen auf COICOP 2018 umgestellt; der bisher gelesene Datensatz `prc_hicp_manr` endet bei 2025-12.
  Jetzt `prc_hicp_minr` (aktuell 2026-08). Ist die Periode älter als 5 Monate, zählt der Wert als Datenlücke. Abruf einmal täglich statt alle 10 Minuten.
- **Fehlende Warndaten zählten als „kein Risiko“**: Für Herkunftsländer ohne MeteoAlarm-Abdeckung (außerhalb Europas), bei Abruffehlern und bei Sorten ohne Region
  steht die Dimension Wetterwarnungen jetzt als Datenlücke (statt 0 / grün). Dadurch sinkt die Datenabdeckung dieser Sorten korrekt auf „Mittel“.
- **AMA-Preise wirkten aktueller als sie sind**: Die Ausgabe (Monat) wird genannt, der Preisvergleich nutzt eine einheitliche Basis (kein künstlicher Sprung, wenn eine
  Woche mit und die andere ohne „bis“-Wert gelesen wird), und der Anomalie-Scan nennt die Ausgabe statt „ggü. Vorwoche“.
- **Quellenstatus**: Eine frühere Fehlerursache bleibt nicht mehr neben „OK“ stehen. Open-Meteo wird als „Anzeige in der Lieferkette, nicht im Gesamtscore“ ausgewiesen
  (so ist es berechnet), nicht als „im Artikelscore“.

### Hinzugefügt
- **Herkunftshinweis in der Zwischensaison**: Stammten im Vorjahresmonat weniger als 5 % der österreichischen Importe der Ware aus dem Land der angezeigten Importregion
  (Außenhandelsstatistik), steht ein Hinweis, dass die Bewertung in dieser Jahreszeit unsicher ist (11 Sorten betroffen, z. B. Kirsche aus der Türkei im Oktober).
- **Risk Score mit Skala**: Im Produkt-Detail steht „Skala 0–10 · gelb ab 2,7 · rot ab 4,4“ (Schwellen aus dem Code), damit klar ist, wie weit der Wert reicht.

## [3.6.0] – 2026-10-10

### Hinzugefügt
- **Anmerkungen je Nutzer**: Die Maßnahmen-Anmerkungen (Besitzer, Frist, Status, Notiz) gehören jetzt dem jeweiligen Konto. Jeder sieht standardmäßig
  nur seine eigenen; mit „teilen“ wird eine Anmerkung für alle angemeldeten Nutzer sichtbar, mit Hinweis auf den Verfasser. Bisherige Anmerkungen
  bleiben erhalten und gelten als gemeinsamer Bestand (für alle sichtbar). DB-Schema 3 (`user_id`, `geteilt`, Primärschlüssel je Risiko und Nutzer),
  automatische Umstellung beim Update.
- **Merkliste je Konto** (Dashboard „Meine Watchlist“): angemeldet auf jedem Gerät gleich, gespeichert im Benutzerkonto. Eine bereits im Browser
  vorhandene Liste wird beim ersten Laden ins Konto übernommen. Ohne Anmeldung (öffentlicher Modus) bleibt der Browser-Speicher.
- REST-Endpunkt `/api/watchlist` (GET/POST).

### Geändert
- Der Wochenbriefing-Cache enthält nur noch den gemeinsamen Bestand; die Anmerkungen des angemeldeten Nutzers werden erst in der REST-Antwort daraufgelegt.

## [3.5.0] – 2026-10-10

### Hinzugefügt
- **Login-Pflicht**: Alle FrischeRadar-Seiten und alle Daten-Schnittstellen sind nur nach Anmeldung erreichbar (Backend-Schalter
  „Zugang“, jederzeit auf „öffentlich“ umstellbar). Administratoren sind immer angemeldet. Öffentlich bleiben Visitenkarte, Anmeldeseite,
  Impressum, Datenschutz, die Zahlen-Schnittstelle der Visitenkarte und das Anfrageformular.
- **Schnittstellen-Schutz**: die REST-Schnittstelle `frischeradar/v1` wird mitgeschützt (sonst wären die Daten unabhängig von den Seiten
  direkt abrufbar). Die Seiten senden dafür das WordPress-Sicherheitstoken zentral mit; läuft es ab, lädt die Seite einmal neu.
- **Anmeldeseite** im Look der Plattform (statt WordPress-Standardmaske) mit Rückleitung zur angeforderten Seite, „Passwort vergessen“ und
  „Angemeldet bleiben“; Fehlversuch-Begrenzung (8 Fehlversuche je Absender und Benutzername, dann 15 Minuten Sperre).
- **Rolle „FrischeRadar-Nutzer“**: sieht die Seiten, hat keinen Zugriff aufs Backend und keine Admin-Leiste. Nutzer legt der Administrator an;
  keine Selbstregistrierung (Hinweis im Backend, falls „Jeder kann sich registrieren“ aktiv ist).
- **„Abmelden“** in der Navigation der geschützten Seiten.
- **Visitenkarte „Über FrischeRadar“** als öffentliche Startseite: Funktionen mit Beispielgrafiken ohne Echtdaten, Datenquellen, „Ehrlich bei
  Lücken“, Zielgruppen und Zugangsformular. Die Zahlen (Sorten, angebundene Quellen, Intervall) werden aus dem System gelesen; fehlt eine,
  wird sie nicht angezeigt. Wird einmalig als Startseite gesetzt.
- **Zugangsanfragen**: Formular mit Spam-Schutz (Köderfeld, Zeit-Token, höchstens 5 Anfragen je Stunde und Absender); Mail an die im Backend
  eingestellte Adresse (Standard info@21n.at), jede Anfrage zusätzlich im Backend gespeichert.
- **Impressum**: leere Seite angelegt, falls keine existiert; der rechtlich nötige Text muss vom Betreiber ergänzt werden.
- Geschützte Seiten und die Anmeldeseite werden für Suchmaschinen auf „noindex“ gesetzt.

## [3.4.1] – 2026-10-07

### Behoben
- **KI-Läufe schlugen mit „tool_choice: type "tool" and "any" are not supported for this model“ fehl.** Opus 5.5, Sonnet 5.5 und
  Fable/Mythos erlauben keinen erzwungenen Funktionsaufruf. Der API-Aufruf (`frr_anthropic_messages_api`) stellt bei diesen Modellen
  automatisch auf „auto“ mit ausdrücklicher Anweisung um; Opus 5 und ältere Modelle behalten den erzwungenen Aufruf.
  Gilt zentral für alle vier KI-Funktionen (Herleitung, Ausblick, Meldungen, Morgenlage).
- **„Antwort enthielt kein gültiges Ergebnis“**: häufige Ursachen werden jetzt abgefangen. Pausiert die API einen langen Lauf mit Web-Suche
  (`pause_turn`), wird bis zu 4-mal fortgesetzt; fehlt der Funktionsaufruf, kommt eine einmalige Nachfrage; Teilantworten werden mit
  Verbrauch zusammengeführt. Bei Modellen mit adaptivem Denken gilt mindestens 12.000 `max_tokens` (Denk-Token zählen dazu) und Effort
  „medium“ (Option `frr_ki_effort`).
- Fehlermeldungen nennen jetzt den konkreten Grund (abgeschnitten, pausiert, kein Funktionsaufruf mit Stop-Grund, abgelehnt).

## [3.4.0] – 2026-10-07

### Hinzugefügt
- **Neue Seite „Morgenlage“** (Navigation, Elementor-Widget, Shortcode `[frischeradar_morgenlage]`): Wetter Österreich/Europa,
  Lieferketten-Meldungen, Top 10 Weltnachrichten und SCRM-Maßnahmen für Obst & Gemüse, dazu eine Europa- und eine Weltkarte
  (Natural Earth, vereinfacht, `assets/morgenlage-karten.json`).
- **Basis ohne KI-Kosten**: MeteoAlarm-Warnungen je Herkunftsland, GDACS-Ereignisse, Exposure je Anbauregion, höchste
  Prioritäten und Auffälligkeiten aus dem Anomalie-Scan, aktualisiert mit dem 15-Minuten-Lauf.
- **KI-Recherche** (optional, täglich 07:30, Web-Suche): jede Meldung muss eine URL aus einem Suchergebnis des Laufs belegen,
  sonst wird sie verworfen; zu alte Meldungen und Maßnahmen ohne Bezug fallen weg. Fehlt die Recherche, zeigt die Seite die Lücke.
- **Backend** (Einstellungen): Aktiv, API-Key (ohne eigenen Key wird der Key einer anderen KI-Funktion mitgenutzt), Modell,
  „Jetzt testen“ und Ergebnisanzeige; Eintrag auf „Quellen & Gesundheit“ inkl. Verbrauchsmessung.
- **Dashboard-Teaser** „Morgenlage“ mit Kernaussage und Link zur Seite.
- REST-Endpunkt `/api/morgenlage`.

## [3.3.0] – 2026-10-07

### Hinzugefügt
- **KI-Verbrauchsmessung**: Jeder KI-Lauf protokolliert die von Anthropic gemeldeten Tokens, Web-Suchen
  und das Modell (Option `frr_ki_nutzung`, 60 Tage). Auf „Quellen & Gesundheit“ erscheint die Summe je
  Funktion für heute und die letzten 7 Tage. Gemessene Werte, keine Preise/Schätzungen.
- **Mindestabstand für den 8-Wochen-Ausblick** (Einstellung, Standard 3 Tage ≈ zweimal pro Woche,
  0 = täglich). Der Cron-Lauf überspringt den Ausblick, solange der letzte erfolgreiche Lauf jünger ist;
  „Jetzt testen“ läuft immer.
- Zusätzliche Modellauswahl: Claude Opus 5.5 und Claude Sonnet 5.5.

### Geändert
- **Standardmodell** für alle drei KI-Funktionen ist jetzt Sonnet 5.5 statt Opus (Kostensenkung).
  Eine im Backend bereits gespeicherte Modellauswahl bleibt unverändert.

## [3.2.0] – 2026-10-07

### Hinzugefügt
- **Anomalie-Scan** auf dem Dashboard („Auffälligkeiten im Scan“): regelbasiert über alle Sorten,
  nur aus echten Daten, ohne Einfluss auf Scores. Regeln: Risiko-Sprung (≥ 1,5 Punkte vom eigenen
  Tagesmittel, ≥ 5 Tage Historie), AMA-Preissprung (≥ 25 % und oberstes Dezil aller gemeldeten
  Wochenänderungen – dynamische Schwelle), regionales Cluster (≥ 3 Sorten je Herkunftsregion).
  Fehlt Historie, wird das als Hinweis ausgewiesen. (`includes/anomalien.php`)
- **Inlandsanteil am Verbrauch („Selbstversorgungsgrad“)** je Sorte auf „Markt & Relevanz“:
  AT-Ernte ÷ (Ernte + Import − Export), Eurostat apro_cpsh1 + Comext-Jahresmengen, gleiches Jahr.
  Sammelpositionen und unplausible Fälle werden als Datenlücke ausgewiesen, Nettoexport separat.
  Kein Score-Einfluss. (`frr_build_selbstversorgung()`, `frr_fetch_comext_jahresmengen()`)
- **Backend-Seite „Quellen & Gesundheit“**: Zustand aller Datenquellen, Status der drei
  KI-Funktionen inkl. konkretem Hinweis bei leerem Anthropic-Guthaben, geplante Läufe (WP-Cron),
  Datenlücken je Sorte. (`includes/admin-health.php`)
- Methodik-Seite: Abschnitte 18 (Auswahl Aufmerksamkeit), 19 (Inlandsanteil), 20 (Anomalie-Scan).
- Neue Quellenart `anzeige` im Quellenregister („nur Anzeige, kein Score“).

### Geändert
- **„Was braucht heute Aufmerksamkeit?“**: bis zu 5 Sorten nach Priorität **plus** bis zu 3 Sorten mit
  starker Veränderung seit gestern (≥ 0,5 Punkte), jede Karte mit sichtbarem Aufnahmegrund. Gibt es
  keine ausreichend bewegte Sorte, bleibt die Liste kürzer. Kein neuer Score, nur die Auswahl.
- Marktdaten-Modell 1.0 → 1.1 (zusätzliches Feld `selbstversorgung`).

### Entfernt
- Veralteter Quellenregister-Eintrag „Eurostat Comext (AT-Exporte)“ (wird nicht mehr befüllt;
  einmalige Bereinigung beim ersten Aufruf).

## [3.1.0] – 2026-09-05

### Hinzugefügt
- **Rollen-Tabs** im Produkt-Detail (Einkauf / Disposition / QM) mit rollenspezifischen Kennzahlen
  und Empfehlungen; Quality Risk Score.
- **Confidence-Indikator** (Hoch / Mittel / Eingeschränkt) für Business Impact, Decision Priority
  und Quality Risk.
- **JRC MARS** Crop-Monitoring-Bulletin als Bestätigungssignal (täglicher Lauf 06:45).
- **RASFF** Lebensmittelsicherheits-Meldungen je Herkunftsland (täglicher Lauf 07:00); gedeckelter
  Zuschlag auf die Dimension Qualität & Sicherheit (max. +0,5).
- **AMA Marktbericht** Großhandelspreise je Sorte/Herkunft aus dem PDF (Pure-PHP-Parser,
  vendored Smalot\PdfParser; täglicher Lauf 07:15; manuell auslösbar).
- „Jetzt aktualisieren“-Buttons im Backend für JRC MARS, RASFF, AMA.
- **Aktuelle Meldungen (KI)**: Zeitbezug je Meldung („zeitliche Relevanz“), 7-Tage-Archiv zum
  Ausklappen, Vermeidung von Doppelungen, Rückgriff auf ältere, weiterhin relevante Ereignisse.
- „Entscheidungen dieser Woche“ im Wochenbriefing; Orange-Stufe in den Ampel-Tokens.
- Methodik-Seite: Abschnitte 12–17.

### Behoben
- DG AGRI: HTTP 404 (keine Daten) wird als Datenlücke statt als Fehler ausgewiesen.
- Rollen-Tabs reagierten nicht auf Klicks (Event-Delegation statt Inline-Handler).

## [3.0.0] – 2026-09-02

Rückwirkende Baseline: Stand mit **Decision Intelligence**.

### Hinzugefügt
- Business Impact Score und Decision Priority Score (Gewichte/Schwellen als Konstanten).
- Neue Seite „Entscheidungen“ (Cockpit).
- KI-Funktionen: KI-Herleitung, 8-Wochen-Ausblick, Aktuelle Meldungen (echte Web-Suche),
  Wiederholung bei HTTP-5xx der Anthropic-API.
- Selbstheilende DB-Migration (`FRR_DB_SCHEMA_VERSION`) ohne Neuaktivierung.

### Enthalten (Bestand seit 2.0.0)
- Native WordPress-Umsetzung: WP-Cron, eigene Tabellen (`frr_snapshots`, `frr_annotations`,
  `frr_gewichte`), REST-API `frischeradar/v1`, Elementor-Widgets (Dashboard, Regionen,
  Markt & Relevanz, Wochenbriefing, Methodik).
- Live-Quellen: Open-Meteo, GeoSphere, MeteoAlarm, GDACS, Eurostat (Comext, Preisindex,
  Agrarproduktion), DG AGRI, EPPO, EZB-Kurse, aWATTar.
