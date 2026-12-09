<?php

/*
 * „Was fehlt noch?“ – bekannte Lücken je Bereich (Admin → Datenquellen → Tab „Was fehlt noch“, Plattform-Dashboard).
 * Bewusst von Hand gepflegt und ehrlich: Eintrag löschen, sobald erledigt (und im docs/CHANGELOG.md festhalten).
 * status: wir (liegt bei uns) | auftraggeber (wartet auf den Auftraggeber) | lizenz (kostenpflichtig / Entscheidung nötig) | nicht_machbar (keine freie Quelle)
 * radar: fresh | energy | commodity | platform
 */
return [
    'status' => [
        'wir' => ['label' => 'Wir bauen', 'color' => 'info'],
        'auftraggeber' => ['label' => 'Wartet auf Sie', 'color' => 'warning'],
        'lizenz' => ['label' => 'Lizenz / Entscheidung', 'color' => 'warning'],
        'nicht_machbar' => ['label' => 'Keine freie Quelle', 'color' => 'gray'],
    ],

    'items' => [
        // ---- Plattform
        ['radar' => 'platform', 'status' => 'auftraggeber', 'title' => 'Uptime-Monitor einrichten', 'why' => 'Meldet per E-Mail, wenn die Plattform nicht mehr erreichbar ist oder Daten veralten.', 'next' => 'Bei einem Dienst Ihrer Wahl (z. B. UptimeRobot) die Adresse https://checkall.at/status überwachen lassen.'],
        ['radar' => 'platform', 'status' => 'auftraggeber', 'title' => 'Impressum und Datenschutz', 'why' => 'Rechtlich nötig für Österreich, Deutschland und die Schweiz.', 'next' => 'Texte liefern (Kontakt office@checkall.at); wir binden sie ein.'],

        // ---- Obst & Gemüse
        ['radar' => 'fresh', 'status' => 'auftraggeber', 'title' => 'Open-Meteo: kommerziellen Key eintragen', 'why' => 'Kommerzieller Plan ist gewählt; die Wetterkarten (Herkunftsregionen und Europa) brauchen den Key für den Betrieb mit Kunden.', 'next' => 'Key bei open-meteo.com beziehen und unter Datenquellen → Zugang eintragen.', 'source' => 'open_meteo'],
        ['radar' => 'fresh', 'status' => 'auftraggeber', 'title' => 'Entwurf der Anbaugebiete (DE/CH) und Saison (CH) prüfen', 'why' => 'Für Deutschland und die Schweiz sind Anbauregionen und Saison als Entwurf hinterlegt.', 'next' => 'Fachlich prüfen und korrigieren lassen.'],
        ['radar' => 'fresh', 'status' => 'nicht_machbar', 'title' => 'Großhandelspreise Spanien und Frankreich', 'why' => 'Keine freie, stabile Quelle gefunden.', 'next' => 'Bei Bedarf kostenpflichtige Quelle prüfen.'],
        ['radar' => 'fresh', 'status' => 'nicht_machbar', 'title' => 'Dieselpreis Schweiz (auch für Energie)', 'why' => 'Es gibt keine saubere offene Preisreihe.', 'next' => 'Optional beim Verband ASTAG anfragen.'],
        ['radar' => 'fresh', 'status' => 'nicht_machbar', 'title' => 'Frachtindizes (Drewry, WAPA, GSCPI)', 'why' => 'Nicht frei abrufbar.', 'next' => 'Nur bei Lizenz.'],
        ['radar' => 'fresh', 'status' => 'wir', 'title' => 'Nachrichtenlage (GDELT) testen', 'why' => 'Im Test aus der Entwicklungsumgebung gedrosselt.', 'next' => 'Vom Server aus testen, dann entscheiden.'],
        ['radar' => 'fresh', 'status' => 'auftraggeber', 'title' => 'ASFINAG Verkehrsdaten', 'why' => 'Für Transit-/Verkehrslage; persönlicher Zugangslink nötig.', 'next' => 'Registrieren auf opendata.asfinag.at und den Link unter Datenquellen eintragen.', 'source' => 'asfinag'],

        // ---- Energie
        ['radar' => 'energy', 'status' => 'auftraggeber', 'title' => 'Gasspeicher-Füllstand (GIE AGSI+)', 'why' => 'Ohne ihn fehlt beim Erdgas eine ganze Dimension (Versorgung).', 'next' => 'Kostenloses Konto auf agsi.gie.eu anlegen, API-Schlüssel erzeugen und unter Datenquellen eintragen.'],
        ['radar' => 'energy', 'status' => 'auftraggeber', 'title' => 'Wasserspeicher und Kraftwerksausfälle (ENTSO-E)', 'why' => 'Wichtig für Wasserkraft und Atom in den Nachbarländern.', 'next' => 'Konto auf transparency.entsoe.eu anlegen, per E-Mail „RESTful API access“ beantragen, Token unter Datenquellen eintragen.'],
        ['radar' => 'energy', 'status' => 'lizenz', 'title' => 'CO₂-Preis (EU-Zertifikate) und Gaspreis täglich', 'why' => 'Keine freie Tagesquelle (EEX/ICE kostenpflichtig).', 'next' => 'Entscheiden: Datenlücke lassen, Feed kaufen oder wöchentlich von Hand pflegen.'],
        ['radar' => 'energy', 'status' => 'lizenz', 'title' => 'Terminpreise Strom (Futures)', 'why' => 'Für Einkäufer der größte Mehrwert (Absicherung).', 'next' => 'Lizenz bei EEX/EPEX anfragen.'],
        ['radar' => 'energy', 'status' => 'wir', 'title' => 'Anfälligkeit (Importabhängigkeit, Herkunft der Energie)', 'why' => 'Fehlt als dauerhafter Wert neben der Lage.', 'next' => 'Aus der Eurostat-Importstatistik aufbauen.'],
        ['radar' => 'energy', 'status' => 'wir', 'title' => 'Bewertung von Wasserkraft, Wind, PV, Biomasse, Kohle, Atom, CO₂', 'why' => 'Werden gemessen, aber noch nicht eingestuft.', 'next' => 'Nächste Methodik-Version.'],

        // ---- Rohstoffe
        ['radar' => 'commodity', 'status' => 'auftraggeber', 'title' => 'Lizenz der Weltbank-Daten bestätigen', 'why' => 'Die Rohstoffpreise stammen aus dem Weltbank „Pink Sheet“ (laut Weltbank CC BY 4.0).', 'next' => 'Bedingungen vor dem Livebetrieb bestätigen; Quellenangabe steht in der Fußzeile.', 'source' => 'wb_pinksheet'],
        ['radar' => 'commodity', 'status' => 'lizenz', 'title' => 'Tages- und Börsenpreise (LME, COMEX, CBOT, ICE) und Terminpreise', 'why' => 'Die freien Daten sind Monatswerte mit etwa einem Monat Verzug.', 'next' => 'Entscheiden, ob ein lizenzierter Feed gebraucht wird (Kosten klären).'],
        ['radar' => 'commodity', 'status' => 'nicht_machbar', 'title' => 'Stahl-, Zellstoff- und Schrottpreise', 'why' => 'Keine freie Quelle.', 'next' => 'Nur bei Lizenz.'],
        ['radar' => 'commodity', 'status' => 'wir', 'title' => 'Herkunft der Importe für die Schweiz', 'why' => 'Die Schweizer Zollstatistik ist für diese Warengruppen noch nicht angebunden.', 'next' => 'BAZG-Daten (Kapitel 25 bis 80) anbinden – aufwendiger als Obst und Gemüse.'],
        ['radar' => 'commodity', 'status' => 'nicht_machbar', 'title' => 'Ursprungsland statt Versandland', 'why' => 'Die EU-Zollstatistik nennt bei EU-Käufen nur das Versandland.', 'next' => 'Wird in der Anzeige erklärt; „nicht aussagekräftig“ statt Entwarnung.'],
        ['radar' => 'logistics', 'status' => 'nicht_machbar', 'title' => 'Schiene: Störungen und Streckensperren (DB, ÖBB, SBB)', 'why' => 'Keine offene Schnittstelle gefunden (DB-Marktplatz: nur Bahnhofsdaten; RNE TCR/TIS nur für Mitglieder).', 'next' => 'Nur Nachrichten mit Beleg; sonst Datenlücke.'],
        ['radar' => 'logistics', 'status' => 'nicht_machbar', 'title' => 'Luft: Flugverkehr, Kapazität und Frachtraten', 'why' => 'Die Lage der Luft beruht nur auf dem Flughafenwetter. Eurostat nur monatlich; Live-Flugdaten (OpenSky) nur nicht-kommerziell frei; Luftfrachtraten kostenpflichtig.', 'next' => 'Eurostat als Kontext in Schritt 4; Rest nur mit Lizenz.'],
        ['radar' => 'logistics', 'status' => 'nicht_machbar', 'title' => 'Frachtraten (Straße, Container, Luft)', 'why' => 'Nicht frei bzw. nur mit Lizenz (z. B. FBX, Drewry, Upply).', 'next' => 'Entscheidung des Auftraggebers: Lizenz ja/nein.'],
        ['radar' => 'logistics', 'status' => 'auftraggeber', 'title' => 'ASFINAG (Österreich) – Verkehrsdaten', 'why' => 'Straße Österreich: DATEX-II-Abo über content.asfinag.at.', 'next' => 'Kostenlos registrieren und den Zugang unter Datenquellen eintragen.', 'source' => 'asfinag'],
        ['radar' => 'logistics', 'status' => 'auftraggeber', 'title' => 'opentransportdata.swiss (Schweiz)', 'why' => 'Straße und Bahn Schweiz.', 'next' => 'Kostenlosen API-Schlüssel beantragen.'],
        ['radar' => 'logistics', 'status' => 'wir', 'title' => 'Alpenübergänge: Blockabfertigung Brenner (redaktioneller Kalender)', 'why' => 'Keine Schnittstelle; das Land Tirol veröffentlicht Termine.', 'next' => 'Als redaktionelle Stammdaten mit Quelle und Stand (Schritt 3).'],
        ['radar' => 'logistics', 'status' => 'wir', 'title' => 'Meine Routen, Maßnahmen, Alarme, Export, KI, Englisch für Logistik', 'why' => 'Schritt 2 des Konzepts.', 'next' => 'Nach Freigabe von Schritt 1.'],
    ],
];
