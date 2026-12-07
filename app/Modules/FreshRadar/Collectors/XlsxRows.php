<?php

namespace App\Modules\FreshRadar\Collectors;

use RuntimeException;
use XMLReader;
use ZipArchive;

/** Liest das erste Tabellenblatt einer Excel-Datei zeilenweise als Datenstrom (speicherschonend, ohne Zusatzpaket). */
class XlsxRows
{
    /** @return \Generator<int,array<string,string>> Zeilennummer => Spaltenbuchstabe => Wert */
    public static function read(string $xlsxPath, string $label): \Generator
    {
        $zip = new ZipArchive;
        if ($zip->open($xlsxPath) !== true) {
            throw new RuntimeException("$label: Datei ist keine gültige Excel-Datei");
        }
        $strings = self::sharedStrings($zip->getFromName('xl/sharedStrings.xml') ?: '');
        $zip->close();

        $x = new XMLReader;
        if (! @$x->open('zip://'.$xlsxPath.'#xl/worksheets/sheet1.xml')) {
            throw new RuntimeException("$label: Tabellenblatt nicht lesbar");
        }
        try {
            while ($x->read()) {
                if ($x->nodeType !== XMLReader::ELEMENT || $x->localName !== 'row') {
                    continue;
                }
                $n = (int) $x->getAttribute('r');
                $row = [];
                foreach ((new \SimpleXMLElement($x->readOuterXml()))->c as $c) {
                    if (! isset($c->v)) {
                        continue;
                    }
                    $col = preg_replace('/\d+/', '', (string) $c['r']);
                    $row[$col] = ((string) $c['t']) === 's' ? ($strings[(int) $c->v] ?? '') : (string) $c->v;
                }
                yield $n => $row;
            }
        } finally {
            $x->close();
        }
    }

    /** @return list<string> */
    private static function sharedStrings(string $xml): array
    {
        if ($xml === '') {
            return [];
        }
        $out = [];
        foreach ((new \SimpleXMLElement($xml))->si as $si) {
            $out[] = (string) dom_import_simplexml($si)->textContent;
        }

        return $out;
    }
}
