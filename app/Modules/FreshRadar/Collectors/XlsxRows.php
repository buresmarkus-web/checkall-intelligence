<?php

namespace App\Modules\FreshRadar\Collectors;

use RuntimeException;
use XMLReader;
use ZipArchive;

/** Liest das erste (oder das benannte) Tabellenblatt einer Excel-Datei zeilenweise als Datenstrom (speicherschonend, ohne Zusatzpaket). */
class XlsxRows
{
    /** @return \Generator<int,array<string,string>> Zeilennummer => Spaltenbuchstabe => Wert */
    public static function read(string $xlsxPath, string $label, ?string $sheetName = null): \Generator
    {
        $zip = new ZipArchive;
        if ($zip->open($xlsxPath) !== true) {
            throw new RuntimeException("$label: Datei ist keine gültige Excel-Datei");
        }
        $strings = self::sharedStrings($zip->getFromName('xl/sharedStrings.xml') ?: '');
        $sheetFile = $sheetName === null ? 'sheet1.xml' : self::sheetFile($zip, $sheetName, $label);
        $zip->close();

        $x = new XMLReader;
        if (! @$x->open('zip://'.$xlsxPath.'#xl/worksheets/'.$sheetFile)) {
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

    /** Dateiname des Tabellenblatts mit diesem Namen (über workbook.xml und deren Verweise, nicht über die Reihenfolge). */
    private static function sheetFile(ZipArchive $zip, string $name, string $label): string
    {
        $wb = new \SimpleXMLElement($zip->getFromName('xl/workbook.xml') ?: '<x/>');
        $rid = null;
        foreach ($wb->sheets->sheet ?? [] as $sh) {
            if (trim((string) $sh['name']) === $name) {
                $rid = (string) $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            }
        }
        if ($rid === null) {
            throw new RuntimeException("$label: Tabellenblatt „$name“ nicht gefunden (Dateiaufbau geändert?)");
        }
        $rels = new \SimpleXMLElement($zip->getFromName('xl/_rels/workbook.xml.rels') ?: '<x/>');
        foreach ($rels->Relationship ?? [] as $r) {
            if ((string) $r['Id'] === $rid) {
                return basename((string) $r['Target']);
            }
        }

        throw new RuntimeException("$label: Tabellenblatt „$name“ nicht auffindbar");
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
