# Methodik-Seite des Altsystems (Volltext, Abschnitte 1–23)

Aus der gerenderten Seite des Testsystems extrahiert (Stand v3.11.0, 22.11.2026). Die Tabelle „Quellenregister“ am Ende der Seite wird im Live-Betrieb per Skript gefüllt und fehlt hier; sie steht in `02_Datenquellen.md`.

{white-space:normal;word-break:break-word;}
.frr-app .quellen-table td:first-child {font-weight:600;white-space:normal;}

 🌱

## FrischeRadar Methodik & Glossar

 Wie der Risiko-Score entsteht – transparent, nachvollziehbar, ohne erfundene Werte

 Live-Dashboard
 Morgenlage
 Entscheidungen
 Regionen
 Markt & Relevanz
 Wochenbriefing
 Methodik 

## ⚠️ Keine Bewertung ohne belastbare Datenbasis

 Das ist die zentrale Regel hinter FrischeRadar: Wir zeigen nur Werte, die aus echten,
 nachvollziehbaren Quellen stammen. Wo Daten fehlen, steht ehrlich „Datenlücke“ – niemals ein
 geschätzter oder erfundener Ersatzwert. Diese Seite erklärt transparent, wie jede Zahl auf der
 Seite entsteht.

## 1. Was misst FrischeRadar?

 FrischeRadar berechnet für jede der 60 Sorten (Top-30 Obst, Top-30 Gemüse) einen
 Gesamtrisiko-Wert von 0 (kein Risiko) bis 10 (sehr hohes Risiko) entlang der gesamten
 Lieferkette „Feld → Transport → Lager → Transport → Filiale“ für den österreichischen Markt
 inkl. Importe und Saisonalität.

## 2. Welche Datenquellen werden verwendet?

 Aktuell rund 12 Live-Quellen (Wetter, amtliche Warnungen, Handelsstatistik, Preise,
 Wechselkurse, Energiepreise, Pflanzenschutz) plus mehrere kuratierte Referenzquellen, wo kein
 automatischer Live-Zugriff möglich ist. Die vollständige, laufend aktualisierte Liste mit
 Status, URL und Verwendung jeder einzelnen Quelle steht direkt unten auf dieser Seite.

 Quellen werden geprüft…

 Keine Bewertung ohne belastbare Daten – bei Abrufstatus „nicht verbunden“/„fehlgeschlagen“ fließt die Quelle nicht in den Score ein.

## 3. Wie entsteht der Risiko-Score?

 Der Wert ist die gewichtete Summe von acht Einzeldimensionen, normiert auf Basis der
 tatsächlich verfügbaren Dimensionen und auf maximal 10 begrenzt. Eine Dimension ohne belastbare
 Live-Daten erhält keinen Wert und fließt weder in die Summe noch in den Normierungsnenner
 ein – ein Datenausfall darf den Score nicht künstlich senken, nur weil weniger Dimensionen
 einfließen.

| Dimension | Skala | Grundlage | Live-Quelle |
 
| 🌩️ Wetterwarnungen | 0–4 | Amtliche Warnungen für die aktuell aktive Region (Anbau AT oder Import-Herkunft) | GeoSphere Austria, MeteoAlarm |
 
| 🌍 Globale Ereignisse | 0–4 (abgeschwächt ×0,5) | Orange/rote Katastrophenereignisse im Herkunftsland – ohne Regionsbestätigung nur zur Hälfte gewertet | GDACS |
 
| 🌾 Agrardürre | – | Datenlücke: Copernicus-Kartenebene ist technisch nicht punktabfragbar | Copernicus EDO (nicht bewertbar) |
 
| 📦 Importabhängigkeit & Verfügbarkeit | 0–5 | Herkunftskonzentration als echter HHI (Summe der quadrierten Anteile über alle gemeldeten Handelspartner, nicht nur des größten) bzw. Saison-Status, wenn keine Handelsdaten vorliegen – dieselbe HHI-Formel wie auf „Markt & Relevanz“ | Eurostat Comext |
 
| 💶 Preise & Kosten | 0–4 | Kategorie-Preisindex + Wechselkursrisiko + anteiliges Energiepreisrisiko (stärker bei Lagerware) | Eurostat HICP, Frankfurter.app, aWATTar |
 
| 🚚 Logistik & Transit | 0–4 | Distanz + EU/Nicht-EU-Grenze, +1 bei Italien-Route (Brenner-Engstelle) | berechnet (Geometrie) + ASFINAG-Referenz |
 
| 🛡️ Qualität & Lebensmittelsicherheit | 0–3 | Haltbarkeitskategorie + aktueller Hitzestress am Referenzpunkt Wien + begrenzter EPPO-Zuschlag (max. +1,0) + begrenzter RASFF-Zuschlag (max. +0,5; +0,1 je Meldung für das aktuelle Herkunftsland in den letzten 30 Tagen) | Open-Meteo; EPPO Global Database × EU-Quarantäneliste (Verordnung (EU) 2019/2072) – nur mit eigenem, kostenlosem API-Key aktiv, sonst Referenz ohne Score-Wirkung; RASFF-Window-Notifikationsliste (öffentlich, ohne Konto) |
 
| 🔮 KI-Wetterforecast | informativ, kein Score | 7/14-Tage-KI-Modell + 30/42-Tage-Ensemble-Trend, getrennt vom Live-Risiko dargestellt | ECMWF AIFS, ECMWF EC46 |

 Methodik v2.0 (ab August 2026): Preisgewicht gesenkt (6→4), Importabhängigkeit/
 Herkunftskonzentration angehoben (3→5) und auf echten HHI statt Top-1-Land-Schwellenwert
 umgestellt; Normierung auf verfügbare Gewichte statt fixer Konstante. Die Gesamtsumme der
 Gewichte blieb bei 24, die Ampel-Schwellen (Abschnitt 5) sind dadurch für den Regelfall
 (alle Dimensionen vorhanden) unverändert gültig geblieben.

## 4. Wie werden Daten gewichtet?

 Jede Dimension hat ein eigenes maximales Punktebudget, das ihre reale Bedeutung für die
 Lieferkette widerspiegelt – keine gleichmäßige Gewichtung. Importabhängigkeit/
 Herkunftskonzentration hat mit 5 Punkten das größte Budget (strukturelle Abhängigkeit von
 wenigen Quellen), Wetterwarnungen, Preise/Kosten und Logistik/Transit je 4, Qualität/
 Lebensmittelsicherheit 3. Zusätzlich kann jede Sorte manuell mit einem
 Geschäftsgewicht (1–5) versehen werden, das in die Priorität
 (Gesamtrisiko × Gewicht) einfließt – das steuert nur die Sortierung, nicht den Risiko-Score
 selbst.

 Zusätzlich wird pro Sorte eine Confidence ausgewiesen: der Anteil der sechs
 bewertbaren Dimensionen, für die im aktuellen Zyklus tatsächlich belastbare Live-Daten
 vorlagen. Niedrige Confidence bedeutet nicht automatisch niedriges Risiko – sie zeigt an, wie
 breit der Score in diesem Zyklus abgestützt ist.

## 5. Wie entstehen Ampelwerte?

 Empirisch kalibriert anhand von 3.920 tatsächlich gemessenen Snapshots über 98
 Aktualisierungszyklen (nicht geschätzt). Der reale Wertebereich lag durchgehend zwischen 0,7
 und 5,4 (Median 3,2). Die Schwellen 2,7 / 4,4 markieren die empirisch ruhigsten ~28% als
 „niedrig“ und die schlechtesten ~6% aller je gemessenen Zustände als „hoch“ – bewusst als
 feste Schwellen statt als Prozentrang pro Zyklus, damit die Ampel bei einer echten,
 marktweiten Krise nicht künstlich „normal“ erscheint. Dieselben festen Schwellen werden auch
 für die Gesamtlage im Wochenbriefing und die Regions-Risikoampel verwendet.

## 6. Wie werden fehlende Daten behandelt?

 Wenn eine Quelle nicht erreichbar ist oder für eine Sorte/Region keine Daten liefert, erhält
 die betroffene Dimension keinen Wert statt eines geschätzten Ersatzwerts – sichtbar als
 „Datenlücke“ (z. B. bei Agrardürre: die Copernicus-Kartenebene ist technisch nicht
 punktabfragbar). Die „Datenabdeckung“ je Sorte zeigt, wie viele der sechs bewertbaren
 Dimensionen tatsächlich mit echten Daten belegt sind – niedrigere Abdeckung bedeutet nicht
 „kein Risiko“, sondern weniger belastbare Aussage.

## 7. Welche Einschränkungen gibt es?

- Keine sortenscharfe Zahl, wo nur eine amtliche Sammelposition existiert – wird explizit gekennzeichnet.
 
- Kein pauschaler Artikelsperr-Vorschlag ohne bestätigte Charge/Herkunft/Lieferant (RASFF-Grundsatz).
 
- Keine Länderrisiko-Zahl aus einem lizenzierten Index (Coface/Fitch) – nur redaktionelle, klar gekennzeichnete Einschätzung.
 
- Der Zeithorizont je Risiko ist eine grobe, dokumentierte Kategorisierung (Jetzt/Kurzfristig/Ausblick) aus der Art des Haupttreibers – keine exakte Tagesangabe.
 
- Empfehlungen sind unterstützend formuliert („prüfen“, „beobachten“) – keine automatischen, definitiven Handlungsanweisungen.

## 8. Wie aktuell sind die Daten?

 Unterschiedliche Quellen haben unterschiedliche Aktualisierungsfrequenzen – „Live“ bedeutet
 nicht überall dasselbe Zeitfenster:

| Takt | Betrifft |
 
| Alle 15 Minuten | Wetter, amtliche Warnungen, Katastrophenereignisse, Wechselkurse, Energiepreise – der reguläre Berechnungszyklus |
 
| Täglich | Eurostat Comext/HICP, DG-AGRI-Marktpreise (ändern sich nicht stündlich) |
 
| Wöchentlich | EPPO-Pflanzenschutzabgleich (EU-Quarantäneliste) |
 
| Amtlicher Datenstand (kein Automatismus) | Regulatorik-Termine, Transit-Referenz, Lieferanten/Speditionen – manuell gepflegte Referenzinhalte |
 
 Den genauen Stand jeder einzelnen Quelle zeigt das Quellenregister in Abschnitt 2 oben in Echtzeit.

## 9. KI-Herleitung (optional, nur wenn aktiviert)

 Auf Dashboard und Wochenbriefing kann zusätzlich eine mit „🤖 KI-Herleitung“ gekennzeichnete
 Karte erscheinen. Sie ist keine weitere Datenquelle, sondern eine automatisch
 erzeugte Verknüpfung von drei bereits an anderer Stelle dieser Seite beschriebenen, echten
 Datensätzen für 8 Sorten – eine Mischung aus den 5 Sorten mit der höchsten Priorität und den
 3 Sorten mit der größten tatsächlichen Veränderung der letzten 24 Stunden, damit die
 Herleitung nicht Tag für Tag dieselben Sorten mit denselben Aussagen zeigt, nur weil das
 Geschäftsgewicht sich kaum ändert:

- 14-Tage-Risikoverlauf – Tages-Mittelwerte aus der Snapshot-Historie (Abschnitt 3).
 
- Herkunftskonzentration (HHI) – aus der Seite „Markt & Relevanz“, berechnet aus Eurostat-Comext-Herkunftsanteilen.
 
- Wetter-Ausblick (AIFS/EC46) – derselbe informative, vom Score getrennte Forecast, der auch im Sorten-Detail unter „Ausblick 7/14/30/42 Tage“ steht, inklusive dessen Unsicherheits-Hinweis.

 Wie Erfindungen technisch verhindert werden: Die KI antwortet nicht in freiem
 Text, sondern über ein festes Datenformat, in dem jede einzelne Aussage ein konkretes Datenfeld
 (z. B. trend.delta) und den dort tatsächlich stehenden Wert als Beleg angeben muss.
 Nach jedem Lauf prüft das Plugin automatisch, ob dieser Beleg wortwörtlich in den an die KI
 gesendeten Daten vorkommt – Aussagen ohne nachweisbaren Beleg werden verworfen und nicht
 angezeigt, unabhängig davon, wie plausibel sie klingen.

 Läuft standardmäßig 1×/Tag, nur wenn im Plugin ein eigener Anthropic-API-Key hinterlegt und
 aktiviert wurde. Modellversion und Zeitpunkt stehen auf der Karte selbst. Keine amtliche
 Prognose, kann trotz Belegpflicht Fehlinterpretationen enthalten – im Zweifel gelten die
 Rohdaten aus den Abschnitten 1–8.

## 10. 8-Wochen-Ausblick (optional, nur wenn aktiviert)

 Im Wochenbriefing unter „8-Wochen-Ausblick“ kann zusätzlich eine mit „🔭 8-Wochen-Ausblick“
 gekennzeichnete Karte erscheinen – eine bewusst vorausschauende, dadurch grundsätzlich
 unsichere Einschätzung für Dispo, Einkauf und Qualitätssicherung, kein Live-Score wie der
 Rest der Seite. Sie nutzt einen eigenen, separaten API-Key (kostenpflichtig, optional).

 Grundlage sind vier bereits an anderer Stelle beschriebene, echte Datensätze – der
 8-Wochen-Saisonkalender je Familie (oben auf dieser Seite), der 30/42-Tage-Wetter-Ensemble-
 Ausblick (AIFS/EC46, Abschnitt 9), Länderrisiko-Referenzen und aktive GDACS-Katastrophen-
 Ereignisse (Abschnitt 6) sowie der bekannte Regulatorik-/Handelskalender (Abschnitt 8) –
 plus eine echte, serverseitige Web-Suche zur aktuellen geopolitischen/
 handelspolitischen Lage der tatsächlich relevanten Herkunftsländer. Der Grund für die
 Websuche: anders als bei der KI-Herleitung in Abschnitt 9 gibt es für eine Aussage zur
 aktuellen Weltlage keine mitgelieferten Daten, gegen die man sie prüfen könnte – ohne echte
 Suche würde die KI aus ihrem (mit der Zeit veraltenden) Trainingswissen schöpfen.

 Wie Erfindungen verhindert werden: Jede Einschätzung muss einen von zwei
 Belegtypen angeben. Bei internen Daten (Saisonkalender, Wetter, Länderrisiko) muss – wie bei
 der KI-Herleitung – ein exaktes Feld und der dort stehende Wert angegeben werden, automatisch
 gegen die gesendeten Daten geprüft. Bei geopolitischen/handelspolitischen Aussagen muss eine
 URL angegeben werden, die tatsächlich unter den in diesem Lauf ausgeführten Web-Suchergebnissen
 war – das Plugin gleicht das programmatisch mit den von der Anthropic-API tatsächlich
 zurückgegebenen Suchtreffern ab, nicht nur mit einer plausibel klingenden Modell-Angabe.
 Einschätzungen ohne nachweisbaren Beleg werden verworfen und nicht angezeigt.

 Läuft standardmäßig 1×/Tag um 06:15 (15 Minuten nach der KI-Herleitung), nur wenn ein eigener
 Anthropic-API-Key hinterlegt und aktiviert wurde. Explizit als Einschätzung/Szenario
 gekennzeichnet, nie als feststehende Prognose – bei 8 Wochen Vorlauf ist Unsicherheit real.
 Im Zweifel gelten die Rohdaten aus den Abschnitten 1–8.

## 11. Aktuelle Meldungen (optional, nur wenn aktiviert)

 Auf dem Dashboard kann zusätzlich eine mit „📰 Aktuelle Meldungen“ gekennzeichnete Karte unter
 „Was braucht heute Aufmerksamkeit?“ erscheinen – bis zu 10 aktuelle, echte Nachrichten mit
 Relevanz für die Lieferkette, über eine echte Web-Suche gefunden. Eigener, separater API-Key.

 Ergänzt die strukturierten Datenquellen (Wetter-APIs, Handelsstatistik, GDACS) um genau die
 Signale, die dort noch nicht auftauchen, ein SCRM-Analyst beim morgendlichen Nachrichtenscan
 aber zusätzlich finden würde – z. B. Streiks im Speditionsgewerbe, Hafenstau, Grenzschließungen,
 Ernteausfälle, oder neue Handelsbeschränkungen, bevor sie sich in den Live-Daten niederschlagen.

 Wie Erfindungen verhindert werden: Jede Meldung muss eine URL angeben, die
 tatsächlich unter den in diesem Lauf ausgeführten Web-Suchergebnissen war – das Plugin gleicht
 das programmatisch mit den von der Anthropic-API tatsächlich zurückgegebenen Suchtreffern ab.
 Findet die KI zu wenig wirklich relevante Meldungen, liefert sie bewusst weniger als 10, statt
 Lücken mit weniger relevanten Meldungen aufzufüllen – auch 0 ist zulässig.

 Zeitliche Relevanz statt starrem Datumsfenster: eine Meldung muss nicht aus
 den letzten Tagen stammen. Ältere Ereignisse mit echter, andauernder oder wieder aufflammender
 Wirkung (z. B. dauerhafte Zollregeln nach dem Brexit, Nachwirkungen einer Suezkanal-Blockade,
 ein seit Wochen andauernder Streik) sind zulässig – aber nur, wenn die KI im Feld
 „zeitliche Relevanz“ konkret begründet, warum das JETZT noch/wieder wichtig ist. Ohne plausible
 Begründung wird die Meldung weggelassen, statt sie trotzdem zu zeigen. Im Produkt-/Dashboard
 erscheint diese Begründung als eigene, hervorgehobene Zeile (⏳) direkt bei der Meldung.

 7-Tage-Archiv gegen Doppelungen: bereits gezeigte Quellen (URL) werden
 rollierend 7 Tage vorgehalten. Die KI bekommt diese Liste bei jedem Lauf mitgeteilt und soll
 neue, noch nicht genannte Quellen bevorzugen – eine bereits bekannte Quelle darf nur erneut
 auftauchen, wenn es eine echte Weiterentwicklung gibt (die dann explizit benannt wird). Meldungen,
 die aus der aktuellen Tagesliste herausgefallen sind, aber noch innerhalb der 7 Tage liegen,
 bleiben über „Vergangene Meldungen“ aufklappbar einsehbar, statt zu verschwinden.

 Läuft standardmäßig 1×/Tag um 06:30 (nach KI-Herleitung und 8-Wochen-Ausblick), nur wenn ein
 eigener Anthropic-API-Key hinterlegt und aktiviert wurde. Kein Ersatz für die strukturierten
 Datenquellen, sondern eine Ergänzung – im Zweifel gelten die Rohdaten aus den Abschnitten 1–8.

## 12. Business Impact Score (0–100)

 Beantwortet eine andere Frage als der Risk Score: nicht „wie stark/wahrscheinlich ist das
 externe Risiko“, sondern „wie relevant wäre dieses Risiko für das Geschäft“.
 Die beiden Werte werden bewusst nicht vermischt – ein Risiko kann hoch sein, aber geschäftlich
 wenig relevant (Nischensorte), oder umgekehrt.

 Setzt sich aus vier bereits an anderer Stelle dieser Seite beschriebenen, echten Signalen
 zusammen, gewichtet gemittelt (Gewichte zentral hinterlegt, nicht mehrfach im Code verstreut):

| Faktor | Gewicht | Quelle |
 
| Marktgröße | 40 % | Geschäftsgewicht (1–5), selbst aus AT-Importwert (Comext) und AT-Erntemenge (Eurostat) hergeleitet – Abschnitt „Weitere Kennzahlen“ unten. |
 
| Herkunftskonzentration | 25 % | HHI, dieselbe Berechnung wie bei Importabhängigkeit (Abschnitt 3) und Markt & Relevanz. |
 
| Saisonrelevanz | 15 % | Aktueller Saisonstatus der Sorte (Ernte/Saison/Lager/Zwischensaison/Import) – redaktionelle, offengelegte Abstufung. |
 
| Substituierbarkeit | 20 % | Anzahl live bewerteter Alternativherkünfte (Abschnitt „Alternative Herkünfte“ im Sorten-Detail) – weniger Alternativen = höherer Impact. |

 Wichtige Einschränkung: ohne interne Unternehmensdaten (Absatzmenge,
 Umsatzanteil, Werbeplanung) ist dies bewusst ein außen-/proxy-basierter
 Näherungswert – keine Umsatzmessung. Aktualisiert bei jedem Berechnungslauf (alle
 15 Minuten), da alle vier Eingangsgrößen bereits live berechnet werden. Datenqualität hängt an
 der Verfügbarkeit von HHI/Comext-Daten je Sorte – fehlt HHI, wird der Faktor neutral (0,5)
 statt erfunden gewertet, sichtbar in der Begründung je Sorte.

## 13. Decision Priority Score (0–100)

 Die Priorisierungslogik für das Entscheidungs-Cockpit: Decision Priority = (Risk Score
 ÷ 10) × (Business Impact ÷ 100) × 100 – beide Eingangswerte vorher auf 0–1 normiert,
 danach wieder auf 0–100 skaliert. Weiterentwicklung der bestehenden „Priorität“
 (Risiko × Geschäftsgewicht), jetzt auf Basis des reichhaltigeren Business Impact Scores.

| Bereich | Einstufung |
 
| 70–100 | 🔴 Sofort prüfen |
 
| 50–69 | 🟠 Hohe Aufmerksamkeit |
 
| 30–49 | 🟡 Beobachten |
 
| 0–29 | 🟢 Normal |

 Schwellenwerte zentral in der Konfiguration hinterlegt (nicht mehrfach im Code verstreut) und
 später anpassbar. Da beide Eingangswerte bereits live berechnet werden, aktualisiert sich auch
 die Decision Priority bei jedem Berechnungslauf. Datenqualität = Datenqualität von Risk Score
 und Business Impact Score gemeinsam – ist einer der beiden Werte mit Einschränkungen behaftet
 (z. B. fehlende HHI-Daten), gilt das auch für die daraus abgeleitete Priorität.

## 14. Quality Risk Score (0–100)

 Beantwortet die Frage „wie stark ist bei dieser Sorte gerade mit Qualitäts-/
 Lebensmittelsicherheitsproblemen zu rechnen“ – für das Qualitätsmanagement im
 Produkt-Detail (Tab „Qualitätsmanagement“). Keine neue Messung, sondern dieselbe
 Dimension „Qualität & Lebensmittelsicherheit“ (Abschnitt 3), nur auf 0–100 statt 0–3
 umskaliert.

| Eingangsgröße | Quelle |
 
| Filial-/Haltbarkeitsrisiko (Basis, immer vorhanden) | Produktstammdaten (Haltbarkeit kurz/mittel/lang) + aktuelle Wiener Filial-Temperatur. |
 
| Hitzestress | Live-Wettertemperatur Wien (Open-Meteo) – optionale Anreicherung, sofern Wetterdaten aktuell abrufbar sind. |
 
| Pflanzenschutz/Schädlinge (EPPO) | EPPO-Datenbank – optionale Anreicherung, nur wenn ein EPPO-API-Key hinterlegt ist. |

 Erwartete Qualitätsauswirkungen (z. B. „↑ Fäulnisrisiko“, „↓ Shelf-Life“)
 werden nur angezeigt, wenn ein konkretes reales Signal dafürspricht (Hitzestress ≥ 30 °C,
 kurze Haltbarkeit, Transportstrecke ≥ 5.000 km, neu regulierte EPPO-Meldung) – keine
 generische Liste für jede Sorte. Ebenso die empfohlenen Prüfparameter:
 produktfamilienspezifisch (z. B. Kernobst → Festigkeit/Brix/Druckstellen, Blattgemüse →
 Welkegrad/Schädlingsbefall), „Temperatur“ ist bei Frischware durchgehend enthalten.
 Datenqualität: die Basis ist immer vorhanden (100 % Abdeckung); die Confidence-Kennzeichnung
 auf der Produktseite bezieht sich auf die beiden optionalen Anreicherungen (Live-Hitzestress,
 EPPO) – fehlen beide, gilt „Eingeschränkt“, der Score selbst bleibt aber auf echten
 Basisdaten.

## 15. Rollen-Tabs im Produkt-Detail (Einkauf / Disposition / QM)

 Keine neue, parallele Berechnung – ausschließlich Rückrechnung bereits vorhandener,
 real berechneter Dimensions-Scores auf 0–100, aufbereitet je nach operativer Rolle. Die
 Rolle einer Sorte ergibt sich aus ihrem Haupttreiber (Abschnitt „Warum?“ im Sorten-Detail):

| Haupttreiber-Dimension | Zugeordnete Rolle |
 
| Importabhängigkeit, Preise & Kosten | Einkauf |
 
| Logistik/Transit, Wetterwarnungen, globale Ereignisse | Disposition |
 
| Qualität & Lebensmittelsicherheit | Qualitätsmanagement |

| Feld | Herleitung |
 
| Beschaffungsrisiko / Preisrisiko | Dimension „Importabhängigkeit“ bzw. „Preise & Kosten“ (Abschnitt 3), auf 0–100 skaliert. |
 
| Verfügbarkeitsrisiko | Mittelwert aus Importabhängigkeit, Logistik/Transit und Wetterwarnungen (0–100) – dieselbe fachliche Gruppierung wie bei den Richtungsindikatoren. |
 
| Herkunftskonzentration (Einkauf-Tab) | HHI derselben Sorte (siehe Business Impact Score, Abschnitt 12). |
 
| Beste bewertete Alternative | Aus „Alternative Herkünfte“ (live bewertet) – wird nur angezeigt, wenn für Produkt/Saison tatsächlich eine bewertete Alternative vorliegt, es werden keine Länder erfunden. |
 
| Dispositionsempfehlung / QM-Empfehlung | Textbaustein je nach stärkster Risikodimension – ohne interne Bestandsdaten bewusst als Prüfhinweis („Bestandsreichweite und offene Bestellungen prüfen“), nicht als konkrete Mengenangabe formuliert. |

 RASFF-Lebensmittelsicherheitsmeldungen: über die öffentliche, unauthentifizierte
 RASFF-Window-Notifikationsliste angebunden (Kategorien „fruits and vegetables“ und „nuts, nut
 products and seeds“, letzte 30 Tage, täglicher Abruf um 07:00). Zuordnung ausschließlich über
 das aktuelle Herkunftsland der Sorte – RASFF kennt keine feineren Produktfamilien. Eine Meldung
 bedeutet daher NICHT automatisch, dass diese konkrete Sorte/Charge betroffen ist; entsprechend
 vorsichtig ist der Hinweistext im Produkt-Detail formuliert. Seit Stufe 4 fließt zusätzlich ein
 kleiner, gedeckelter Zuschlag (max. +0,5) in die Dimension „Qualität & Lebensmittelsicherheit“
 ein – siehe Abschnitt 3.

## 16. JRC-MARS-Bestätigung & AMA-Preisvolatilität (Stufe 4)

 Zwei zusätzliche Anzeigen im Produkt-Detail, die bewusst KEINEN Score verändern:

| Anzeige | Berechnung | Warum keine Score-Wirkung |
 
| 
 🇪🇺 JRC-MARS-Bestätigung |
 Prüft, ob das aktuelle Herkunftsland der Sorte in der laufenden JRC-MARS-Ausgabe unter „Severe/Moderate impacts“/„Alerts“ genannt wird (Textabgleich über die englische Länderbezeichnung). |
 Reine Cross-Validierung eines bereits anderweitig erkannten Wettersignals durch eine zweite, unabhängige EU-Quelle – keine neue Information, nur eine Vertrauensbestätigung. |

| 
 Kurzfristige Preisvolatilität (AMA) |
 Prozentuale Veränderung des Wochenmittelwerts (Durchschnitt aus „von“/„bis“) zwischen den beiden zuletzt gemeldeten AMA-Wochen für Sorte + Herkunftsland. |
 Der AMA-Bericht liefert wöchentliche Rohpreise, die bestehende Preis-Kosten-Dimension ist aber auf geglättete Jahresvergleichswerte (Eurostat) kalibriert – eine Vermischung würde diese Kalibrierung verfälschen (dieselbe Begründung wie beim Ausschluss von DG AGRI, Abschnitt 3). |

## 17. Datenqualität je Score (Confidence-Indikator)

 Business Impact Score, Decision Priority Score und Quality Risk Score zeigen im
 Produkt-Detail zusätzlich eine Datenbasis-Kennzeichnung: Hoch (alle
 Eingangssignale real vorhanden), Mittel (ein Teil der optionalen Signale
 fehlt) oder Eingeschränkt (die meisten optionalen Signale fehlen). Der Score
 selbst wird dabei nie durch einen erfundenen Wert ersetzt – fehlende Signale werden entweder
 neutral gewertet (z. B. HHI unbekannt → 0,5 statt 0 oder 1) oder führen zu einem sichtbar
 niedrigeren Confidence-Label, nie zu einem stillschweigend „geschönten“ Score.

| Score | Geprüfte Signale |
 
| Business Impact | Geschäftsgewicht-Herleitung vorhanden? · HHI (Comext) vorhanden? |
 
| Decision Priority | Datenabdeckung des Risk Score (6 Dimensionen) UND Business-Impact-Confidence gemeinsam – es gilt jeweils der schwächere der beiden Werte. |
 
| Quality Risk | Live-Hitzestress (Wetter) vorhanden? · EPPO-Pflanzenschutzdaten vorhanden? |

 Bei „Eingeschränkt“ erscheint zusätzlich der Hinweis „Begrenzte Datenbasis – Empfehlung mit
 Vorsicht interpretieren“ direkt im Produkt-Detail, damit die Einschränkung dort sichtbar ist,
 wo die Empfehlung gelesen wird – nicht nur hier in der Methodik.

## 18. Auswahl „Was braucht heute Aufmerksamkeit?“

 Die Liste besteht aus bis zu 5 Sorten mit der höchsten geschäftlichen Priorität
 (Risiko × Geschäftsgewicht) und bis zu 3 Sorten mit starker Veränderung:
 Sorten, deren Gesamtrisiko sich seit gestern um mindestens 0,5 Punkte verändert hat.
 Hintergrund: Das Geschäftsgewicht ändert sich praktisch nie – allein nach Priorität wäre die Liste jeden Tag fast gleich.
 Jede Karte nennt ihren Aufnahmegrund. Gibt es keine ausreichend bewegte Sorte, bleibt die Liste kürzer, statt sie aufzufüllen.
 Es entsteht kein neuer Score, es ändert sich nur die Auswahl.

## 19. Inlandsanteil am Verbrauch („Selbstversorgungsgrad“)

 Auf der Seite „Markt & Relevanz“ wird je Sorte ein Indikator ausgewiesen:
 AT-Ernte ÷ (AT-Ernte + Import − Export), jeweils in Tonnen und für dasselbe Jahr
 (Eurostat Agrarproduktion apro_cpsh1 und Eurostat Comext, Gesamtmengen). Er zeigt, welcher Teil des
 rechnerischen Inlandsverbrauchs aus heimischer Ernte stammt und wie groß der Zukaufbedarf ist.

 Es ist ein Indikator auf Jahresbasis, kein Marktabsatz: Lagerbestände, Verarbeitung und
 Wiederausfuhr sind nicht enthalten. Er wird nur gezeigt, wenn er belastbar ist – sonst steht der Grund:
 Warenposition umfasst mehrere Sorten (Sammelposition), keine Ernte- oder Außenhandelsmenge für das Jahr, oder
 Exporte übersteigen Ernte plus Import. Übersteigt die Ernte den rechnerischen Verbrauch, wird das als
 Nettoexport ausgewiesen. Der Indikator fließt in keinen Risikoscore ein.

## 20. Anomalie-Scan

 Der Scan prüft alle Sorten nach festen Regeln auf Auffälligkeiten – ausschließlich aus bereits erhobenen,
 echten Daten, ohne Schätzung oder Prognose, und ohne Einfluss auf Scores:

| Regel | Auslöser |
 
| Risiko-Sprung | Gesamtrisiko weicht um mindestens 1,5 Punkte vom eigenen Tagesmittel der Vortage ab (mindestens 5 volle Tage Historie nötig) |
 
| Preissprung | AMA-Großhandelspreis ändert sich zwischen den zwei letzten Meldewochen um mindestens 25 % und stärker als 90 % aller aktuell gemeldeten Wochenänderungen (Großhandelspreise schwanken von Natur aus – die Schwelle passt sich dem Marktgeschehen an) |
 
| Regionales Cluster | Mindestens 3 Sorten derselben Herkunftsregion haben gleichzeitig einen Risiko-Sprung |

 Fehlt die nötige Historie, wird das auf dem Dashboard als Hinweis ausgewiesen, statt die Regel stillschweigend zu überspringen.

## 21. Herkunftsanzeige, Datenlücken und Aktualität

 Flagge und Region: Vor der Region steht die Flagge des Landes, in dem diese Region liegt. Dahinter steht getrennt der größte Importpartner laut
 Außenhandelsstatistik (Eurostat Comext) mit seinem Wertanteil. Er ist häufig ein Verteilzentrum (z. B. Belgien oder die Niederlande) und nicht das Anbauland.

 Österreichischer Anbau: Eine österreichische Region wird nur verwendet, wenn die amtliche Agrarstatistik (Eurostat) eine Ernte dieser Kultur kennt.
 Meldet sie 0 t, wird nach der Importherkunft bewertet, mit Hinweis.

 Datenlücken statt Nullwerte: Wetterwarnungen stehen als Datenlücke, wenn es keine amtliche Warnquelle gibt (Herkunftsländer außerhalb der
 MeteoAlarm-Abdeckung), die Abfrage fehlschlägt oder keine Region hinterlegt ist. Die Dimension fließt dann nicht in den Gesamtscore ein, die Datenbasis der Sorte sinkt.

 Aktualität: Der Preisindex stammt aus dem laufenden Eurostat-Datensatz; ist seine Periode älter als 5 Monate, zählt er als Datenlücke. AMA-Preise nennen die
 Ausgabe (Monat), da die Berichte mit Verzögerung erscheinen. Die Außenhandelsdaten (Comext) nutzen je Sorte den jüngsten Monat mit ausreichend Partnerländern.

 Wetter je Region (Open-Meteo): Frost, Hitze, Dürre und Sturm werden je Region berechnet und in der Lieferkettenansicht angezeigt, fließen aber nicht in den
 Gesamtscore ein; dort zählen die amtlichen Warnungen.

 Wetter ohne amtliche Warnquelle: Für Herkunftsländer ohne MeteoAlarm-Abdeckung zählt ersatzweise das beobachtete Wetter der Region (Open-Meteo): Frost (Tiefsttemperatur unter 0 °C),
 Hitze (ab 35 °C) und Sturmböen (ab 50 km/h). Der Niederschlagsanteil bleibt bewusst außen vor (14 Tage sind kein belastbarer Dürreindikator). Die Stufen entsprechen der Skala der amtlichen
 Warnungen (0 bis 2, bei 2 gedeckelt) und sind im Produkt-Detail als „Beobachtung“ gekennzeichnet. Absolute Schwellen berücksichtigen kein regionales Klima: Heiße Regionen
 (z. B. Nordosten Brasiliens) erreichen die Hitzestufe daher regelmäßig.

 Preisindizes: Im Score zählt der Eurostat-Index als „Mixindex“ (ein Wert für alle Sorten der Kategorie). Die Gruppenindizes der Statistik Austria sind eine Referenz und fließen
 bewusst nicht ein: Der Score wertet jede Preisänderung als Risiko, auch einen Preisrückgang, und Gruppenindizes schwanken stärker (z. B. Beeren +23 % zum Vorjahr, Kartoffeln −6,1 %).
 Das würde viele Sorten allein wegen sinkender Preise höher bewerten. Eine Verwendung bräuchte zuerst eine richtungsabhängige Preisbewertung.

 Klima-Treiber (NOAA ENSO): Der Oceanic Niño Index (3-Monats-Mittel) zeigt El Niño (ab +0,5) und La Niña (ab −0,5); Stufen schwach, moderat, stark und sehr stark ab 0,5 / 1,0 / 1,5 / 2,0.
 Bei einem El Niño ab „moderat“ erscheint für typischerweise betroffene Herkunftsländer ein Hinweis. Das ist eine klimatologische Einschätzung, keine Ernteprognose, und fließt nicht in den Score ein.

 Seewege (IMF PortWatch): Tägliche Schiffsdurchfahrten an Engstellen, aus Satelliten-AIS geschätzt und wöchentlich aktualisiert (etwa eine Woche Verzug). Verglichen werden der 7-Tage-Schnitt mit den
 28 Tagen davor und mit dem Vorjahreszeitraum. Die Werte sind Schätzungen, keine Zolldaten. Referenz, nicht im Score.

 Importmengen (Eurostat Comext): Österreichische Importmenge der letzten drei Monate gegenüber demselben Zeitraum des Vorjahres. Die letzten Monate können nachträglich korrigiert werden, Österreich ist
 zugleich Umschlagplatz (Wiederausfuhr). Referenz, nicht im Score.

 Risk Score: Skala 0 bis 10; gelb ab 2,7, rot ab 4,4.
 Der Höchstwert würde verlangen, dass alle Dimensionen gleichzeitig am Maximum stehen; in der Praxis liegen die Werte deutlich darunter.

## 22. Statistik Austria, MeteoAlarm und AMA im Detail

 Statistik Austria (Open Data): Der Verbraucherpreisindex (Obst und Gemüse nach COICOP-2018-Gruppen) und der Großhandelspreisindex (Obst, Gemüse und Kartoffeln)
 werden täglich als CSV geladen. Sie erscheinen als Referenz im Produkt-Detail, fließen aber nicht in den Gesamtscore ein. Die Zuordnung einer Sorte zu einer Produktgruppe ist eine
 fachliche Zuordnung und wird mit dem Gruppennamen angezeigt; Sorten ohne eindeutige Gruppe zeigen den Obst- bzw. Gemüse-Gesamtindex. Perioden, die älter als 4 Monate sind, werden nicht angezeigt.
 Landwirtschaftliche Daten (Ernte, Versorgungsbilanz) bietet der Katalog nicht; die Außenhandelsdaten nach Warenposition liegen nur als Jahreswerte bis 2024 vor, deshalb bleibt
 Eurostat Comext (monatlich) die Quelle für Importanteile.

 MeteoAlarm: Es zählen nur aktuell gültige Warnungen der Stufe gelb oder höher; abgelaufene Meldungen werden ausgefiltert. Eine Warnung zählt einmal, nicht je Sprachfassung.
 Ein Land ohne MeteoAlarm-Feed (z. B. Albanien, Türkei, Marokko) gilt als nicht abgedeckt, nicht als „keine Warnung“.

 AMA-Marktbericht: Die Ausgabe erscheint monatlich mit Verzögerung; Ausgabedatum und Kalenderwochen stehen im Bericht und werden bei den Preisen genannt.
 Der Wochenvergleich bezieht sich auf die letzten beiden gemeldeten Wochen dieser Ausgabe.

## 23. Wetteraussichten für drei Wochen

 Am Ende der Morgenlage zeigt eine Karte mit 36 Rasterpunkten in den Anbau- und Herkunftsregionen, wie sich Temperatur und Niederschlag in den nächsten drei Kalenderwochen
 gegenüber dem Üblichen entwickeln. Die Daten kommen von Open-Meteo (ohne Key): Woche 1 und 2 aus dem ECMWF-Modell AIFS (täglicher Verlauf, Verlässlichkeit nimmt ab),
 Woche 3 aus dem ECMWF-Ensemble EC46 als Mittel aller Ensemble-Mitglieder; diese Woche gilt nur als Trend (wärmer/kälter, nasser/trockener), nicht als Einzelereignis.

 Das „Übliche“ ist das Mittel derselben Kalenderwoche der Jahre 2016 bis 2025 am selben Punkt (Open-Meteo-Archiv). Niederschlag wird nur in Prozent des Üblichen angegeben, wenn der
 Normalwert mindestens 5 mm beträgt; sonst gilt der Punkt als normal. Frostnächte und Hitzetage (ab 32 °C) zählen nur in Woche 1 und 2. Es sind Vorhersagen, keine Messungen, und sie
 fließen nicht in den Risiko-Score ein. Fehlen Daten für einen Punkt, wird er nicht gezeichnet; bei weniger als 80 % Abdeckung bleibt der letzte vollständige Abruf stehen.

## Weitere Kennzahlen & Glossar (Detailansicht)

| Begriff | Bedeutung |
 
| Priorität | Gesamtrisiko × Geschäftsgewicht (1–5). Sortiert danach, was wirklich zuerst Aufmerksamkeit braucht – eine risikoreiche Nischensorte mit Gewicht 1 kann hinter einer mittelriskanten Hauptsorte mit Gewicht 5 zurückfallen. Das Geschäftsgewicht wird für jede Sorte, die noch keinen manuell gesetzten Wert hat, automatisch aus zwei echten Kennzahlen hergeleitet – AT-Importwert (Comext, €/Jahr) und AT-Erntemenge (Eurostat apro_cpsh1, t/Jahr), je Sorte als Perzentil innerhalb des aktuellen Katalogs eingeordnet und in fünf Stufen gebündelt. Es handelt sich um einen Startwert, keine Umsatzmessung – der Wert lässt sich in der Sortendetailansicht jederzeit manuell überschreiben; ein einmal manuell gesetzter Wert wird nie wieder automatisch verändert. |
 
| Trend | Vergleich des aktuellen Scores mit dem Stand vor 24 Stunden (▲ steigend, ▼ fallend, ▬ stabil), aus der laufend gesammelten Verlaufs-Historie. |
 
| Geografisches Klumpenrisiko (Exposure) | Wie stark eine Anbau-/Importregion Österreichs Versorgung wirklich exponiert – nicht die reine Sortenzahl, sondern ein gewichteter Ø-Risiko-Score je Region: exposure = Σ(Risiko × Geschäftsgewicht × (0,5 + 0,5 × HHI)) / Σ(Geschäftsgewicht × (0,5 + 0,5 × HHI)). Geschäftsgewicht (1–5) macht wichtige Sorten schwerer, die reale Herkunftskonzentration (HHI, siehe Abschnitt 5 „Markt & Relevanz“) macht stark konzentriert bezogene Sorten schwerer. Fehlt die HHI (keine Comext-Daten), zählt die Sorte neutral mit Faktor 1,0. Der ungewichtete Ø-Risiko-Score bleibt überall als Detailwert sichtbar. |
 
| Lieferkonzentration | Redaktionelle Einschätzung (niedrig/mittel/hoch), wie sehr eine Sorte strukturell von einer einzelnen Region/einem engen Zeitfenster abhängt. |
 
| Sammelposition (HS-Code) | Die amtliche Zollnomenklatur fasst manche Sorten zusammen (z.B. Blumenkohl+Brokkoli). Importwerte sind dann nur für die Gruppe, nicht sortenrein verfügbar – wird im Detail klar ausgewiesen. |

| Kürzel | Bedeutung |
 
| HS-Code | Harmonisiertes System – internationale Zollnomenklatur für Warenklassifizierung, Basis der Comext-Handelsdaten. |
 
| Comext | Eurostats Datenbank für EU-Außenhandelsstatistik (Importe/Exporte je Warenposition und Partnerland). |
 
| AIFS | ECMWF Artificial Intelligence Forecasting System – KI-basiertes Wettermodell für 7–14 Tage. |
 
| EC46 | ECMWF Extended-Range-Ensemble für 30–46 Tage Vorlaufzeit, viele Modell-Durchläufe statt einer Einzelvorhersage. |
 
| CDI | Combined Drought Indicator – der amtliche Agrardürre-Indikator des Copernicus European Drought Observatory. |
 
| GDACS | Global Disaster Alert and Coordination System – gemeinsames Frühwarnsystem von EU-Kommission und UN für Naturkatastrophen. |
 
| CAP | Common Alerting Protocol – Standardformat amtlicher Wetterwarnungen, u.a. von MeteoAlarm verwendet. |
 
| RASFF | Rapid Alert System for Food and Feed – EU-Schnellwarnsystem für Lebensmittel-/Futtermittelsicherheit. |
 
| SRTI | Safety Related Traffic Information – amtlicher Verkehrsdatenstandard, u.a. von ASFINAG genutzt. |
 
| JRC MARS | Joint Research Centre – Monitoring Agricultural Resources: monatliches Bulletin der EU-Kommission zu Ernteertragsaussichten und Witterungsrisiken je Land (siehe Wochenbriefing, Abschnitt „Agrarmeteorologie Europa“). |
 
| AMA | AgrarMarkt Austria – veröffentlicht monatlich amtliche Großhandels-Abgabepreise vom Wiener Großgrünmarkt Inzersdorf je Sorte und Ursprungsland (siehe Produkt-Detail, Abschnitt „AMA Marktbericht“). Deckt vor allem Importware ab, daher nicht für jede Sorte/Herkunft eine Meldung. |

 FrischeRadar Supply Chain Risk Intelligence for Fresh Produce
 Live-Dashboard · Morgenlage · Entscheidungen · Regionen · Markt & Relevanz · Wochenbriefing · Methodik · Impressum

## FrischeRadar SCRM

- Blog
- Impressum
- FAQs
- Autoren

- Veranstaltungen
- Shop
- Vorlagen
- Themes

 Twenty Twenty-Five

 Gestaltet mit WordPress