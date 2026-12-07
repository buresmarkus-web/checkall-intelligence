<?php

namespace App\Modules\FreshRadar\Collectors;

use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * EU Weekly Oil Bulletin: wöchentlicher Dieselpreis Österreich (mit Steuern, €/1.000 l) aus der Verlaufs-Excel der EU-Kommission.
 * Die Datei ist ca. 4,5 MB (entpackt ein Vielfaches): Das Tabellenblatt wird deshalb als Datenstrom gelesen und nach den
 * jüngsten Wochen abgebrochen. Neueste Woche steht oben. Referenz (Transportkosten), nicht im Score.
 */
class OilBulletinCollector implements Collector
{
    private const WEEKS = 12;

    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    public function collect(): array
    {
        $cfg = config('freshradar.sources.oil_bulletin');
        $page = Http::timeout(40)->retry(2, 2000, throw: false)->get($cfg['url']);
        if (! $page->successful()) {
            throw new RuntimeException('Oil Bulletin: Seite nicht erreichbar (HTTP '.$page->status().')');
        }
        if (! preg_match('#href="(/document/download/[^"]*Prices_History[^"]*\.xlsx)"#i', $page->body(), $m)) {
            throw new RuntimeException('Oil Bulletin: kein Link zur Verlaufsdatei gefunden (Seitenaufbau geändert?)');
        }
        $file = Http::timeout(120)->retry(2, 3000, throw: false)->get($cfg['base_url'].html_entity_decode($m[1]));
        if (! $file->successful()) {
            throw new RuntimeException('Oil Bulletin: Datei nicht abrufbar (HTTP '.$file->status().')');
        }

        $dir = storage_path('app/tmp');
        File::ensureDirectoryExists($dir, 0750);
        $path = $dir.'/oil-'.uniqid().'.xlsx';
        file_put_contents($path, $file->body());
        try {
            return $this->parse($path);
        } finally {
            @unlink($path);
        }
    }

    /** @return list<array<string,mixed>> */
    public function parse(string $xlsxPath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($xlsxPath) !== true) {
            throw new RuntimeException('Oil Bulletin: Datei ist keine gültige Excel-Datei');
        }
        $strings = $this->sharedStrings($zip->getFromName('xl/sharedStrings.xml') ?: '');
        $zip->close();

        $header = null;
        $data = [];
        foreach ($this->rows('zip://'.$xlsxPath.'#xl/worksheets/sheet1.xml', $strings) as $n => $row) {
            if ($n === 1) {
                $header = $row;

                continue;
            }
            if (isset($row['A']) && is_numeric($row['A']) && (float) $row['A'] > 40000) {
                $data[] = $row;
                if (count($data) >= self::WEEKS) {
                    break;
                }
            }
        }
        $col = $header ? array_search('AT_price_with_tax_diesel', $header, true) : false;
        if ($col === false) {
            throw new RuntimeException('Oil Bulletin: Spalte „AT_price_with_tax_diesel“ nicht gefunden (Dateiaufbau geändert?)');
        }

        $rows = [];
        foreach ($data as $r) {
            if (! isset($r[$col]) || ! is_numeric($r[$col])) {
                continue;   // fehlende Woche = Lücke, nie 0
            }
            $rows[] = [
                'subject_type' => 'market', 'subject_key' => 'AT', 'metric' => 'diesel_eur_per_1000l',
                'period' => Carbon::create(1899, 12, 30)->addDays((int) $r['A'])->format('Y-m-d'), 'value' => (float) $r[$col],
            ];
        }
        if (count($rows) < 2) {
            throw new RuntimeException('Oil Bulletin: weniger als 2 Wochen Dieselpreis lesbar');
        }

        return $rows;
    }

    /** @return list<string> */
    private function sharedStrings(string $xml): array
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

    /** @return \Generator<int,array<string,string>> Zeilennummer => Spalte => Wert, als Datenstrom */
    private function rows(string $uri, array $strings): \Generator
    {
        $x = new XMLReader;
        if (! @$x->open($uri)) {
            throw new RuntimeException('Oil Bulletin: Tabellenblatt nicht lesbar');
        }
        try {
            while ($x->read()) {
                if ($x->nodeType !== XMLReader::ELEMENT || $x->localName !== 'row') {
                    continue;
                }
                $n = (int) $x->getAttribute('r');
                $row = [];
                $node = new \SimpleXMLElement($x->readOuterXml());
                foreach ($node->c as $c) {
                    if (! isset($c->v)) {
                        continue;
                    }
                    $colName = preg_replace('/\d+/', '', (string) $c['r']);
                    $row[$colName] = ((string) $c['t']) === 's' ? ($strings[(int) $c->v] ?? '') : (string) $c->v;
                }
                yield $n => $row;
            }
        } finally {
            $x->close();
        }
    }
}
