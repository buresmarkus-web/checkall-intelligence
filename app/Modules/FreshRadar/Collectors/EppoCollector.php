<?php

namespace App\Modules\FreshRadar\Collectors;

use App\Modules\FreshRadar\Services\Credentials;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * EPPO Global Database: gleicht die je Leitpflanze bekannten Schädlinge mit der EU-Quarantäneliste (RPPO 9L) ab.
 * Je Pflanzenfamilie: Anzahl der in den letzten 2 Jahren neu regulierten Schädlinge (Wert), Namen im payload.
 * Der Key kommt aus dem Admin (verschlüsselt) und wird nur im Header gesendet. Ohne Key: Fehler, keine Daten.
 */
class EppoCollector implements Collector
{
    public function collect(): array
    {
        $key = Credentials::get('eppo');
        if ($key === null) {
            throw new RuntimeException('Kein EPPO-Zugang hinterlegt (Datenquellen → Zugang eintragen)');
        }
        $base = rtrim(config('freshradar.sources.eppo.url'), '/');
        $http = Http::withHeaders(['X-Api-Key' => $key])->timeout(40)->retry(2, 2000, throw: false);

        $eu = [];
        foreach ($this->list($http, "$base/rppo/9L/categorization", 'EU-Liste') as $e) {
            if (isset($e['eppocode'])) {
                $eu[$e['eppocode']] = $e;
            }
        }
        if ($eu === []) {
            throw new RuntimeException('EPPO: EU-Liste ist leer');
        }

        $hosts = $this->hosts();
        $since = (int) now()->year - 2;
        $rows = [];
        $ok = 0;
        foreach ($hosts as $family => $hostCode) {
            $row = ['subject_type' => 'family', 'subject_key' => $family, 'metric' => 'eppo_new_regulated'];
            try {
                $pests = $this->list($http, "$base/taxons/taxon/$hostCode/pests", "Schädlinge $hostCode");
                $new = [];
                $emergency = [];
                $regulated = 0;
                foreach ($pests as $p) {
                    $code = $p['eppocode'] ?? null;
                    if ($code === null || ! isset($eu[$code])) {
                        continue;
                    }
                    $regulated++;
                    $name = $p['prefname'] ?? $code;
                    if (($eu[$code]['qlist_label'] ?? '') === 'Emergency measures') {
                        $emergency[] = $name;
                    }
                    if ((int) ($eu[$code]['year_add'] ?? 0) >= $since) {
                        $new[] = $name;
                    }
                }
                $rows[] = $row + [
                    'period' => (string) now()->year, 'value' => count($new),
                    'payload' => ['new' => $new, 'emergency' => $emergency, 'regulated_total' => $regulated, 'pests_total' => count($pests), 'host' => $hostCode],
                ];
                $ok++;
            } catch (\Throwable $e) {
                $rows[] = $row + ['period' => 'none', 'value' => null, 'status' => 'gap', 'gap_reason' => 'Abruf fehlgeschlagen: '.$e->getMessage()];
            }
        }
        if ($ok === 0) {
            throw new RuntimeException('EPPO: keine Pflanzenfamilie abrufbar');
        }

        return $rows;
    }

    /** @return array<string,string> Familie => EPPO-Code der Leitpflanze */
    private function hosts(): array
    {
        $file = database_path('data/freshradar/eppo_hostcodes.json');
        $hosts = json_decode((string) @file_get_contents($file), true);
        if (! is_array($hosts) || $hosts === []) {
            throw new RuntimeException('EPPO: Leitpflanzen-Liste fehlt');
        }

        return $hosts;
    }

    private function list(PendingRequest $http, string $url, string $what): array
    {
        $r = $http->get($url);
        if ($r->status() === 401 || $r->status() === 403) {
            throw new RuntimeException("EPPO: Zugang abgelehnt (HTTP {$r->status()}) – Key prüfen");
        }
        if (! $r->successful()) {
            throw new RuntimeException("EPPO $what: HTTP ".$r->status());
        }
        $data = $r->json();
        if (! is_array($data) || ! array_is_list($data)) {
            throw new RuntimeException("EPPO $what: unerwartetes Format");
        }

        return $data;
    }
}
