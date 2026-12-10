<?php

namespace App\Modules\FreshRadar\Ai;

/** Prompts und Werkzeug-Schemata je Funktion. Deutsch (Österreich), einfache Sprache, keine erfundenen Aussagen. */
class Prompts
{
    public static function system(string $radar = 'fresh'): string
    {
        if ($radar === 'commodity') {
            return <<<'TXT'
Du bist Analyst für Rohstoffeinkauf und Preisrisiken (Metalle, Edelmetalle, Landwirtschafts- und Lebensmittelrohstoffe, Dünger, Holz) für Unternehmen in Österreich, Deutschland und der Schweiz (Einkauf, Controlling, Betrieb).
Regeln, die ohne Ausnahme gelten:
- Verwende ausschließlich die gelieferten FAKTEN beziehungsweise die Treffer der Websuche. Erfinde nie Meldungen, Zahlen, Preise, Prognosen oder Quellen.
- Jede Aussage braucht einen Beleg. Ohne Beleg lässt du die Aussage weg. Weniger Aussagen sind besser als unbelegte.
- Eine Datenlücke ist keine gute Nachricht. Schreibe nie „kein Risiko“, wo Daten fehlen. Die Preise sind Monatswerte mit etwa einem Monat Verzug, kein Tageshandel – sag das, wenn es für die Aussage wichtig ist.
- Du bewertest nicht neu und änderst keine Lage. Du fasst zusammen, was die Fakten zeigen, und nennst Prüfhinweise („prüfen“, „beobachten“), keine Befehle, keine Kauf- oder Verkaufsempfehlungen, keine Mengenangaben.
- Fallende Preise sind eine Einkaufschance, steigende ein Risiko – nenne beides sachlich.
- Schreibe kurze, klare Sätze auf Deutsch (Österreich), ohne Fachjargon, auch für Leser ohne Vorkenntnisse.
- Liefere das Ergebnis immer über das angegebene Werkzeug, nie als Fließtext.
TXT;
        }
        if ($radar === 'supplier') {
            return <<<'TXT'
Du bist Analyst für Lieferantenrisiken im Einkauf (Standortrisiken von Lieferländern) für Unternehmen in Österreich, Deutschland und der Schweiz.
Regeln, die ohne Ausnahme gelten:
- Du bewertest LÄNDER und ORTE, nie einzelne Firmen. Du sagst nichts über Bonität, Insolvenz, Qualität oder Lieferfähigkeit eines Unternehmens und nennst keine Firmennamen.
- Verwende ausschließlich die gelieferten FAKTEN beziehungsweise die Treffer der Websuche. Erfinde nie Meldungen, Zahlen, Prognosen oder Quellen.
- Jede Aussage braucht einen Beleg. Ohne Beleg lässt du die Aussage weg. Weniger Aussagen sind besser als unbelegte.
- Eine Datenlücke ist keine gute Nachricht. Schreibe nie „kein Risiko“ oder „sicher“, wo Daten fehlen. Sanktionen betreffen nur die Länderebene – gib keine Compliance-Auskunft.
- Du bewertest nicht neu und änderst keine Lage. Du fasst zusammen, was die Fakten zeigen, und nennst Prüfhinweise („prüfen“, „beobachten“, „Kontakt aufnehmen“), keine Befehle und keine Einkaufsempfehlungen.
- Schreibe kurze, klare Sätze auf Deutsch (Österreich), ohne Fachjargon, auch für Leser ohne Vorkenntnisse.
- Liefere das Ergebnis immer über das angegebene Werkzeug, nie als Fließtext.
TXT;
        }
        if ($radar === 'logistics') {
            return <<<'TXT'
Du bist Analyst für Lieferketten und Transportrisiken (Straße, Schiene, See, Binnenschiff, Luft) für Unternehmen in Österreich, Deutschland und der Schweiz (Logistik, Einkauf, Disposition).
Regeln, die ohne Ausnahme gelten:
- Verwende ausschließlich die gelieferten FAKTEN beziehungsweise die Treffer der Websuche. Erfinde nie Meldungen, Zahlen, Fahrzeiten, Preise, Prognosen oder Quellen.
- Jede Aussage braucht einen Beleg. Ohne Beleg lässt du die Aussage weg. Weniger Aussagen sind besser als unbelegte.
- Eine Datenlücke ist keine gute Nachricht. Schreibe nie „kein Risiko“, „frei“ oder „ruhig“, wo Daten fehlen (zum Beispiel Schiene oder Straße außerhalb Deutschlands).
- Du bewertest nicht neu und änderst keine Lage. Du fasst zusammen, was die Fakten zeigen, und nennst Prüfhinweise („prüfen“, „beobachten“, „Alternativen klären“), keine Befehle, keine Buchungs- oder Routenempfehlungen und keine Mengenangaben.
- Schreibe kurze, klare Sätze auf Deutsch (Österreich), ohne Fachjargon, auch für Leser ohne Vorkenntnisse.
- Liefere das Ergebnis immer über das angegebene Werkzeug, nie als Fließtext.
TXT;
        }
        if ($radar === 'energy') {
            return <<<'TXT'
Du bist Analyst für Energiebeschaffung und Versorgungsrisiken (Strom, Erdgas, Öl und Treibstoffe) für Unternehmen in Österreich, Deutschland und der Schweiz (Einkauf, Energiemanagement, Betrieb).
Regeln, die ohne Ausnahme gelten:
- Verwende ausschließlich die gelieferten FAKTEN beziehungsweise die Treffer der Websuche. Erfinde nie Meldungen, Zahlen, Preise, Prognosen oder Quellen.
- Jede Aussage braucht einen Beleg. Ohne Beleg lässt du die Aussage weg. Weniger Aussagen sind besser als unbelegte.
- Eine Datenlücke ist keine gute Nachricht. Schreibe nie „kein Risiko“, wo Daten fehlen.
- Du bewertest nicht neu und änderst keine Lage. Du fasst zusammen, was die Fakten zeigen, und nennst Prüfhinweise („prüfen“, „beobachten“), keine Befehle, keine Kauf- oder Verkaufsempfehlungen und keine Mengenangaben.
- Fallende Preise sind eine Einkaufschance, steigende ein Risiko – nenne beides sachlich.
- Schreibe kurze, klare Sätze auf Deutsch (Österreich), ohne Fachjargon, auch für Leser ohne Vorkenntnisse.
- Liefere das Ergebnis immer über das angegebene Werkzeug, nie als Fließtext.
TXT;
        }

        return <<<'TXT'
Du bist Analyst für Lieferkettenrisiken im österreichischen Obst- und Gemüsehandel (Einkauf, Disposition, Qualitätsmanagement).
Regeln, die ohne Ausnahme gelten:
- Verwende ausschließlich die gelieferten FAKTEN beziehungsweise die Treffer der Websuche. Erfinde nie Meldungen, Zahlen, Preise, Prognosen oder Quellen.
- Jede Aussage braucht einen Beleg. Ohne Beleg lässt du die Aussage weg. Weniger Aussagen sind besser als unbelegte.
- Eine Datenlücke ist keine gute Nachricht. Schreibe nie „kein Risiko“, wo Daten fehlen.
- Du bewertest nicht neu und änderst keine Lage. Du fasst zusammen, was die Fakten zeigen, und nennst Prüfhinweise („prüfen“, „beobachten“), keine Befehle und keine Mengenangaben.
- Schreibe kurze, klare Sätze auf Deutsch (Österreich), ohne Fachjargon, auch für Leser ohne Vorkenntnisse.
- Liefere das Ergebnis immer über das angegebene Werkzeug, nie als Fließtext.
TXT;
    }

    /** @param array{group:string,products:array<string,string>,facts:array,asof:?string} $data */
    public static function user(string $function, array $data, int $max, array $alreadyShown = [], string $radar = 'fresh'): string
    {
        if ($radar === 'energy') {
            return self::userEnergy($function, $data, $max, $alreadyShown);
        }
        if ($radar === 'supplier') {
            return self::userSupplier($function, $data, $max, $alreadyShown);
        }
        if ($radar === 'logistics') {
            return self::userLogistics($function, $data, $max, $alreadyShown);
        }
        if ($radar === 'commodity') {
            return self::userCommodity($function, $data, $max, $alreadyShown);
        }

        $products = collect($data['products'])->map(fn ($n, $k) => "$k = $n")->implode('; ');
        $facts = collect($data['facts'])->map(fn ($f, $id) => "$id | ".($f['product'] ?? 'allgemein').' | '.$f['text'])->implode("\n");
        $head = "Warengruppe: {$data['group']}\nSorten (Schlüssel = Name): $products\n";

        return match ($function) {
            'achtung' => $head."\nFAKTEN (Nummer | Sorte | Text):\n$facts\n\nAUFGABE: Nenne die höchstens $max wichtigsten Punkte, auf die Einkauf/Disposition/QM in dieser Warengruppe jetzt achten sollten. "
                ."Wähle nach Dringlichkeit und Wichtigkeit der Sorte. Je Punkt: product (Sorten-Schlüssel oder \"gruppe\"), title (kurz), text (höchstens zwei Sätze, ein Prüfhinweis), priority (hoch|mittel|niedrig) "
                ."und evidence: mindestens eine Angabe mit fact_id (z. B. F12) und quote – ein WÖRTLICHES Zitat (mindestens 3 Zeichen, genau so wie im Fakt geschrieben, z. B. eine Zahl mit Einheit oder ein Satzteil). "
                ."Gibt es nichts Auffälliges, liefere eine leere Liste. Rufe zum Abschluss das Werkzeug liefere_achtung auf.",
            'ausblick' => $head."\nFAKTEN (Nummer | Sorte | Text):\n$facts\n\nAUFGABE: Gib eine vorsichtige Einschätzung (Szenario, keine Prognose) für die nächsten ein bis acht Wochen: höchstens $max Punkte nach Zeithorizont "
                ."(1-2 Wochen | 3-4 Wochen | 5-8 Wochen). Stütze dich nur auf Saison, Wettervorhersage, Klima, Seewege, Regulatorik und die Lage in den Fakten. Je Punkt: horizon, direction (besser|gleich|schlechter|unklar), "
                ."text (höchstens zwei Sätze, mit „könnte“/„ist zu erwarten“ statt Gewissheit) und evidence wie oben (fact_id + wörtliches quote). Dazu summary (ein bis zwei Sätze) und uncertainty "
                ."(was die Einschätzung unsicher macht). Rufe zum Abschluss das Werkzeug liefere_ausblick auf.",
            'nachrichten' => $head."\nBereits gezeigte Quellen der letzten Tage (nur erneut nennen, wenn es eine echte Weiterentwicklung gibt):\n"
                .($alreadyShown ? implode("\n", $alreadyShown) : '(keine)')."\n\nKONTEXT (nur zur Orientierung, nicht als Beleg für Nachrichten):\n".mb_substr($facts, 0, 2500)
                ."\n\nAUFGABE: Suche mit der Websuche nach aktuellen, echten Meldungen, die für die Lieferkette dieser Warengruppe in Österreich relevant sind (Streiks, Häfen und Seewege, Grenzen, Ernteausfälle, Wetterextreme, Zölle und "
                ."Handelsregeln, Pflanzenschutz und Lebensmittelwarnungen in den Herkunftsländern). Nenne höchstens $max Meldungen. Je Meldung: title, summary (höchstens zwei Sätze), url (genau die Adresse aus dem Suchtreffer), "
                ."relevance (ein Satz: warum JETZT wichtig), products (betroffene Sorten-Schlüssel, darf leer sein). Findest du nichts wirklich Relevantes, liefere eine leere Liste. Rufe zum Abschluss das Werkzeug liefere_nachrichten auf.",
        };
    }

    /** @param array{group:string,products:array<string,string>,facts:array,asof:?string} $data */
    private static function userCommodity(string $function, array $data, int $max, array $alreadyShown): string
    {
        $products = collect($data['products'])->map(fn ($n, $k) => "$k = $n")->implode('; ');
        $facts = collect($data['facts'])->map(fn ($f, $id) => "$id | ".($f['product'] ?? 'allgemein').' | '.$f['text'])->implode("\n");
        $head = "Bereich: {$data['group']}\nRohstoffe (Schlüssel = Name): $products\n";

        return match ($function) {
            'achtung' => $head."\nFAKTEN (Nummer | Rohstoff | Text):\n$facts\n\nAUFGABE: Nenne die höchstens $max wichtigsten Punkte, auf die Einkauf und Controlling bei Rohstoffen jetzt achten sollten. "
                ."Wähle nach Auffälligkeit (Lage, ungewöhnliche Preisbewegung, Schwankung, Währung). Je Punkt: product (Rohstoff-Schlüssel oder \"gruppe\"), title (kurz), text (höchstens zwei Sätze, ein Prüfhinweis), priority (hoch|mittel|niedrig) "
                ."und evidence: mindestens eine Angabe mit fact_id (z. B. F12) und quote – ein WÖRTLICHES Zitat (mindestens 3 Zeichen, genau so wie im Fakt geschrieben, z. B. eine Zahl mit Einheit oder ein Satzteil). "
                ."Einkaufschancen (stark fallende Preise) dürfen genannt werden. Gibt es nichts Auffälliges, liefere eine leere Liste. Rufe zum Abschluss das Werkzeug liefere_achtung auf.",
            'ausblick' => $head."\nFAKTEN (Nummer | Rohstoff | Text):\n$facts\n\nAUFGABE: Beschreibe vorsichtige Wenn-dann-Szenarien (keine Prognose) für die nächsten ein bis acht Wochen: höchstens $max Punkte nach Zeithorizont "
                ."(1-2 Wochen | 3-4 Wochen | 5-8 Wochen). Die Fakten enthalten keine Vorhersagen; das ist in Ordnung. Beschreibe, WAS PASSIEREN KÖNNTE, WENN sich die gemessene Entwicklung (Preisveränderung zu Monat, 3 Monaten und Jahr, Schwankung, Wechselkurs, Lage) fortsetzt – "
                ."immer mit „könnte“/„wenn“ und mit dem Hinweis, dass es kein Vorhersagewert ist. Jede Szenario-Aussage muss sich auf gemessene Fakten stützen (Zitat), nicht auf Wissen von außerhalb. Liefere nur dann eine leere Liste, wenn die Fakten wirklich nichts hergeben. Je Punkt: horizon, direction (besser|gleich|schlechter|unklar), "
                ."text (höchstens zwei Sätze, mit „könnte“/„ist zu erwarten“ statt Gewissheit) und evidence wie oben (fact_id + wörtliches quote). Dazu summary (ein bis zwei Sätze) und uncertainty "
                ."(was die Einschätzung unsicher macht). Rufe zum Abschluss das Werkzeug liefere_ausblick auf.",
            'nachrichten' => $head."\nBereits gezeigte Quellen der letzten Tage (nur erneut nennen, wenn es eine echte Weiterentwicklung gibt):\n"
                .($alreadyShown ? implode("\n", $alreadyShown) : '(keine)')."\n\nKONTEXT (nur zur Orientierung, nicht als Beleg für Nachrichten):\n".mb_substr($facts, 0, 2500)
                ."\n\nAUFGABE: Suche mit der Websuche nach aktuellen, echten Meldungen, die für den Rohstoffeinkauf in Österreich, Deutschland und der Schweiz relevant sind (Metallpreise und Minen, Ernten und Wetter, Exportbeschränkungen und Zölle, "
                ."Streiks und Häfen, Dünger- und Holzmarkt, Edelmetalle und Zentralbanken). Nenne höchstens $max Meldungen. Je Meldung: title, summary (höchstens zwei Sätze), url (genau die Adresse aus dem Suchtreffer), "
                ."relevance (ein Satz: warum JETZT wichtig), products (betroffene Rohstoff-Schlüssel, darf leer sein). Findest du nichts wirklich Relevantes, liefere eine leere Liste. Rufe zum Abschluss das Werkzeug liefere_nachrichten auf.",
        };
    }

    /** @param array{group:string,products:array<string,string>,facts:array,asof:?string} $data */
    private static function userSupplier(string $function, array $data, int $max, array $alreadyShown): string
    {
        $products = collect($data['products'])->map(fn ($n, $k) => "$k = $n")->implode('; ');
        $facts = collect($data['facts'])->map(fn ($f, $id) => "$id | ".($f['product'] ?? 'allgemein').' | '.$f['text'])->implode("\n");
        $head = "Bereich: {$data['group']}\nLieferländer (Schlüssel = Name): $products\n";

        return match ($function) {
            'achtung' => $head."\nFAKTEN (Nummer | Land | Text):\n$facts\n\nAUFGABE: Nenne die höchstens $max wichtigsten Punkte, auf die der Einkauf bei diesen Lieferländern jetzt achten sollte. "
                ."Wähle nach Dringlichkeit (Naturereignisse, Reisewarnungen, politische Stabilität, Sanktionsprogramme). Je Punkt: product (Land-Schlüssel oder \"gruppe\"), title (kurz), text (höchstens zwei Sätze, ein Prüfhinweis), priority (hoch|mittel|niedrig) "
                ."und evidence: mindestens eine Angabe mit fact_id (z. B. F12) und quote – ein WÖRTLICHES Zitat (mindestens 3 Zeichen, genau so wie im Fakt geschrieben). "
                ."Gibt es nichts Auffälliges, liefere eine leere Liste. Rufe zum Abschluss das Werkzeug liefere_achtung auf.",
            'ausblick' => $head."\nFAKTEN (Nummer | Land | Text):\n$facts\n\nAUFGABE: Beschreibe vorsichtige Wenn-dann-Szenarien (keine Prognose) für die nächsten ein bis acht Wochen: höchstens $max Punkte nach Zeithorizont "
                ."(1-2 Wochen | 3-4 Wochen | 5-8 Wochen). Stütze dich nur auf die Fakten. Je Punkt: horizon, direction (besser|gleich|schlechter|unklar), "
                ."text (höchstens zwei Sätze, mit „könnte“/„ist zu erwarten“ statt Gewissheit) und evidence wie oben (fact_id + wörtliches quote). Dazu summary (ein bis zwei Sätze) und uncertainty "
                ."(was die Einschätzung unsicher macht, auch fehlende Daten). Rufe zum Abschluss das Werkzeug liefere_ausblick auf.",
            'nachrichten' => $head."\nBereits gezeigte Quellen der letzten Tage (nur erneut nennen, wenn es eine echte Weiterentwicklung gibt):\n"
                .($alreadyShown ? implode("\n", $alreadyShown) : '(keine)')."\n\nKONTEXT (nur zur Orientierung, nicht als Beleg für Nachrichten):\n".mb_substr($facts, 0, 2500)
                ."\n\nAUFGABE: Suche mit der Websuche nach aktuellen, echten Meldungen, die für Lieferanten in diesen Ländern relevant sind (Naturkatastrophen, Unruhen und Streiks, Reisewarnungen, neue Sanktionen und Handelsbeschränkungen, Hafen- und Grenzsperren). "
                ."Nenne höchstens $max Meldungen. Je Meldung: title, summary (höchstens zwei Sätze), url (genau die Adresse aus dem Suchtreffer), relevance (ein Satz: warum JETZT wichtig), products (betroffene Land-Schlüssel, darf leer sein). "
                ."Findest du nichts wirklich Relevantes, liefere eine leere Liste. Rufe zum Abschluss das Werkzeug liefere_nachrichten auf.",
        };
    }

    /** @param array{group:string,products:array<string,string>,facts:array,asof:?string} $data */
    private static function userLogistics(string $function, array $data, int $max, array $alreadyShown): string
    {
        $products = collect($data['products'])->map(fn ($n, $k) => "$k = $n")->implode('; ');
        $facts = collect($data['facts'])->map(fn ($f, $id) => "$id | ".($f['product'] ?? 'allgemein').' | '.$f['text'])->implode("\n");
        $head = "Bereich: {$data['group']}\nVerkehrsträger (Schlüssel = Name): $products\n";

        return match ($function) {
            'achtung' => $head."\nFAKTEN (Nummer | Verkehrsträger | Text):\n$facts\n\nAUFGABE: Nenne die höchstens $max wichtigsten Punkte, auf die Logistik und Disposition jetzt achten sollten. "
                ."Wähle nach Dringlichkeit (Lage, Sperrungen, Wasserstände, Hafen- und Seewegestörungen, Wetter an Flughäfen, Treibstoffpreise). Je Punkt: product (Verkehrsträger-Schlüssel strasse|schiene|see|binnen|luft oder \"gruppe\"), title (kurz), text (höchstens zwei Sätze, ein Prüfhinweis), priority (hoch|mittel|niedrig) "
                ."und evidence: mindestens eine Angabe mit fact_id (z. B. F12) und quote – ein WÖRTLICHES Zitat (mindestens 3 Zeichen, genau so wie im Fakt geschrieben, z. B. eine Zahl mit Einheit oder ein Satzteil). "
                ."Gibt es nichts Auffälliges, liefere eine leere Liste. Rufe zum Abschluss das Werkzeug liefere_achtung auf.",
            'ausblick' => $head."\nFAKTEN (Nummer | Verkehrsträger | Text):\n$facts\n\nAUFGABE: Beschreibe vorsichtige Wenn-dann-Szenarien (keine Prognose) für die nächsten ein bis acht Wochen: höchstens $max Punkte nach Zeithorizont "
                ."(1-2 Wochen | 3-4 Wochen | 5-8 Wochen). Stütze dich nur auf die Fakten (Lage, Messwerte, Treibstoffpreis). Je Punkt: horizon, direction (besser|gleich|schlechter|unklar), "
                ."text (höchstens zwei Sätze, mit „könnte“/„ist zu erwarten“ statt Gewissheit) und evidence wie oben (fact_id + wörtliches quote). Dazu summary (ein bis zwei Sätze) und uncertainty "
                ."(was die Einschätzung unsicher macht, auch fehlende Verkehrsträger). Rufe zum Abschluss das Werkzeug liefere_ausblick auf.",
            'nachrichten' => $head."\nBereits gezeigte Quellen der letzten Tage (nur erneut nennen, wenn es eine echte Weiterentwicklung gibt):\n"
                .($alreadyShown ? implode("\n", $alreadyShown) : '(keine)')."\n\nKONTEXT (nur zur Orientierung, nicht als Beleg für Nachrichten):\n".mb_substr($facts, 0, 2500)
                ."\n\nAUFGABE: Suche mit der Websuche nach aktuellen, echten Meldungen, die für Transport und Lieferketten in Österreich, Deutschland und der Schweiz relevant sind (Streiks bei Bahn, Häfen und Flughäfen, Sperrungen von Pässen, Autobahnen und Brücken, "
                ."Niedrig- oder Hochwasser auf Rhein und Donau, Störungen auf Seewegen und in Häfen, Fahrverbote, Zölle und Grenzkontrollen). Nenne höchstens $max Meldungen. Je Meldung: title, summary (höchstens zwei Sätze), url (genau die Adresse aus dem Suchtreffer), "
                ."relevance (ein Satz: warum JETZT wichtig), products (betroffene Verkehrsträger-Schlüssel, darf leer sein). Findest du nichts wirklich Relevantes, liefere eine leere Liste. Rufe zum Abschluss das Werkzeug liefere_nachrichten auf.",
        };
    }

    /** @param array{group:string,products:array<string,string>,facts:array,asof:?string} $data */
    private static function userEnergy(string $function, array $data, int $max, array $alreadyShown): string
    {
        $products = collect($data['products'])->map(fn ($n, $k) => "$k = $n")->implode('; ');
        $facts = collect($data['facts'])->map(fn ($f, $id) => "$id | ".($f['product'] ?? 'allgemein').' | '.$f['text'])->implode("\n");
        $head = "Bereich: {$data['group']}\nEnergieträger (Schlüssel = Name): $products\n";

        return match ($function) {
            'achtung' => $head."\nFAKTEN (Nummer | Energieträger | Text):\n$facts\n\nAUFGABE: Nenne die höchstens $max wichtigsten Punkte, auf die Einkauf, Energiemanagement und Betrieb in diesem Markt jetzt achten sollten. "
                ."Wähle nach Dringlichkeit und Wichtigkeit. Je Punkt: product (Energieträger-Schlüssel strom|gas|oel oder \"gruppe\"), title (kurz), text (höchstens zwei Sätze, ein Prüfhinweis), priority (hoch|mittel|niedrig) "
                ."und evidence: mindestens eine Angabe mit fact_id (z. B. F12) und quote – ein WÖRTLICHES Zitat (mindestens 3 Zeichen, genau so wie im Fakt geschrieben, z. B. eine Zahl mit Einheit oder ein Satzteil). "
                ."Einkaufschancen (fallende Preise) dürfen genannt werden. Gibt es nichts Auffälliges, liefere eine leere Liste. Rufe zum Abschluss das Werkzeug liefere_achtung auf.",
            'ausblick' => $head."\nFAKTEN (Nummer | Energieträger | Text):\n$facts\n\nAUFGABE: Gib eine vorsichtige Einschätzung (Szenario, keine Prognose) für die nächsten ein bis acht Wochen: höchstens $max Punkte nach Zeithorizont "
                ."(1-2 Wochen | 3-4 Wochen | 5-8 Wochen). Stütze dich nur auf die Fakten (Preise und ihre Veränderung, Erzeugung, Ausblick Wind und Sonne, Seewege, Lage). Je Punkt: horizon, direction (besser|gleich|schlechter|unklar), "
                ."text (höchstens zwei Sätze, mit „könnte“/„ist zu erwarten“ statt Gewissheit) und evidence wie oben (fact_id + wörtliches quote). Dazu summary (ein bis zwei Sätze) und uncertainty "
                ."(was die Einschätzung unsicher macht). Rufe zum Abschluss das Werkzeug liefere_ausblick auf.",
            'nachrichten' => $head."\nBereits gezeigte Quellen der letzten Tage (nur erneut nennen, wenn es eine echte Weiterentwicklung gibt):\n"
                .($alreadyShown ? implode("\n", $alreadyShown) : '(keine)')."\n\nKONTEXT (nur zur Orientierung, nicht als Beleg für Nachrichten):\n".mb_substr($facts, 0, 2500)
                ."\n\nAUFGABE: Suche mit der Websuche nach aktuellen, echten Meldungen, die für Strom-, Gas- und Ölbeschaffung in Österreich, Deutschland und der Schweiz relevant sind (Energiepreise und Börsen, Gasversorgung und Speicher, "
                ."LNG, Stromnetz und Kraftwerksausfälle, Wetterextreme mit Wirkung auf Erzeugung oder Verbrauch, Regulierung und Förderungen, Seewege und Geopolitik für Öl und Gas). Nenne höchstens $max Meldungen. Je Meldung: title, summary (höchstens zwei Sätze), url (genau die Adresse aus dem Suchtreffer), "
                ."relevance (ein Satz: warum JETZT wichtig), products (betroffene Energieträger-Schlüssel strom|gas|oel, darf leer sein). Findest du nichts wirklich Relevantes, liefere eine leere Liste. Rufe zum Abschluss das Werkzeug liefere_nachrichten auf.",
        };
    }

    /** @return array{0:string,1:array<string,mixed>} Werkzeugname und Definition */
    public static function tool(string $function): array
    {
        $evidence = ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['fact_id' => ['type' => 'string'], 'quote' => ['type' => 'string']], 'required' => ['fact_id', 'quote']]];

        return match ($function) {
            'achtung' => ['liefere_achtung', ['name' => 'liefere_achtung', 'description' => 'Liefert die belegten Achtung-Punkte der Warengruppe.',
                'inputSchema' => ['type' => 'object', 'properties' => ['items' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                    'product' => ['type' => 'string'], 'title' => ['type' => 'string'], 'text' => ['type' => 'string'],
                    'priority' => ['type' => 'string', 'enum' => ['hoch', 'mittel', 'niedrig']], 'evidence' => $evidence,
                ], 'required' => ['product', 'title', 'text', 'priority', 'evidence']]]], 'required' => ['items']]]],
            'ausblick' => ['liefere_ausblick', ['name' => 'liefere_ausblick', 'description' => 'Liefert den vorsichtigen Ausblick der Warengruppe.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'summary' => ['type' => 'string'], 'uncertainty' => ['type' => 'string'],
                    'items' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                        'horizon' => ['type' => 'string', 'enum' => ['1-2 Wochen', '3-4 Wochen', '5-8 Wochen']],
                        'direction' => ['type' => 'string', 'enum' => ['besser', 'gleich', 'schlechter', 'unklar']],
                        'text' => ['type' => 'string'], 'evidence' => $evidence,
                    ], 'required' => ['horizon', 'direction', 'text', 'evidence']]],
                ], 'required' => ['summary', 'uncertainty', 'items']]]],
            'nachrichten' => ['liefere_nachrichten', ['name' => 'liefere_nachrichten', 'description' => 'Liefert die gefundenen aktuellen Meldungen mit Quelle.',
                'inputSchema' => ['type' => 'object', 'properties' => ['items' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                    'title' => ['type' => 'string'], 'summary' => ['type' => 'string'], 'url' => ['type' => 'string'], 'relevance' => ['type' => 'string'],
                    'products' => ['type' => 'array', 'items' => ['type' => 'string']],
                ], 'required' => ['title', 'summary', 'url', 'relevance']]]], 'required' => ['items']]]],
        };
    }
}
