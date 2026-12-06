<?php

namespace App\Modules\FreshRadar\Services;

/** Mercator-Projektion mit denselben Grenzen wie tools/build_maps.py (resources/maps/<name>.json). */
class MapProjection
{
    private float $y0;

    private float $y1;

    public function __construct(private array $m)
    {
        $this->y0 = $this->merc($m['lat0']);
        $this->y1 = $this->merc($m['lat1']);
    }

    public static function load(string $name): self
    {
        $path = resource_path("maps/$name.json");
        if (! preg_match('/^[a-z]+$/', $name) || ! is_file($path)) {
            throw new \InvalidArgumentException("Unbekannte Karte: $name");
        }

        return new self(json_decode(file_get_contents($path), true));
    }

    public function width(): float
    {
        return $this->m['width'];
    }

    public function height(): float
    {
        return $this->m['height'];
    }

    public function countries(): array
    {
        return $this->m['countries'];
    }

    /** @return array{0:float,1:float}|null null = außerhalb des Kartenausschnitts */
    public function point(float $lat, float $lon): ?array
    {
        if ($lon < $this->m['lon0'] || $lon > $this->m['lon1'] || $lat < $this->m['lat0'] || $lat > $this->m['lat1']) {
            return null;
        }

        return [
            round(($lon - $this->m['lon0']) / ($this->m['lon1'] - $this->m['lon0']) * $this->m['width'], 1),
            round(($this->y1 - $this->merc($lat)) / ($this->y1 - $this->y0) * $this->m['height'], 1),
        ];
    }

    private function merc(float $lat): float
    {
        return log(tan(M_PI / 4 + deg2rad($lat) / 2));
    }
}
