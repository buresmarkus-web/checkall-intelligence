<?php

namespace App\Modules\FreshRadar\Collectors;

use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * EU Weekly Oil Bulletin: wöchentlicher Dieselpreis Österreich (mit Steuern, €/1.000 l) aus der Verlaufs-Excel der EU-Kommission.
 * Die Datei ist ca. 4,5 MB (entpackt ein Vielfaches): Das Tabellenblatt wird deshalb als Datenstrom gelesen und nach den
 * jüngsten Wochen abgebrochen. Neueste Woche steht oben. Referenz (Transportkosten), nicht im Score.
 */
class OilBulletinCollector implements Collector
{
    private const WEEKS = 12;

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
        $header = null;
        $data = [];
        foreach (XlsxRows::read($xlsxPath, 'Oil Bulletin') as $n => $row) {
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
        $rows = [];
        foreach (config('markets.markets') as $market => $profile) {
            if (empty($profile['diesel_column'])) {
                continue;   // z. B. Schweiz: nicht im EU-Bulletin → Datenlücke mit Grund
            }
            $name = $profile['diesel_column'].'_price_with_tax_diesel';
            $col = $header ? array_search($name, $header, true) : false;
            if ($col === false) {
                if ($market === config('markets.default', 'AT')) {
                    throw new RuntimeException("Oil Bulletin: Spalte „{$name}“ nicht gefunden (Dateiaufbau geändert?)");
                }

                continue;
            }
            $part = [];
            foreach ($data as $r) {
                if (! isset($r[$col]) || ! is_numeric($r[$col])) {
                    continue;   // fehlende Woche = Lücke, nie 0
                }
                $part[] = [
                    'market' => $market, 'subject_type' => 'market', 'subject_key' => $profile['diesel_column'], 'metric' => 'diesel_eur_per_1000l',
                    'period' => Carbon::create(1899, 12, 30)->addDays((int) $r['A'])->format('Y-m-d'), 'value' => (float) $r[$col],
                ];
            }
            if (count($part) < 2) {
                if ($market === config('markets.default', 'AT')) {
                    throw new RuntimeException('Oil Bulletin: weniger als 2 Wochen Dieselpreis lesbar');
                }

                continue;
            }
            array_push($rows, ...$part);
        }

        return $rows;
    }
}
