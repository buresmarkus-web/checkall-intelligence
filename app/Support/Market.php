<?php

namespace App\Support;

/**
 * Aktueller Markt (AT, DE, CH) der laufenden Anfrage bzw. des laufenden Befehls. Vorgabe: Österreich.
 * Der Wert liegt im Container der Anwendung, nicht in einer statischen Variable – so kann er nie zwischen Anfragen oder Tests „hängen bleiben“.
 */
class Market
{
    private const KEY = 'market.current';

    public static function keys(): array
    {
        return array_keys(config('markets.markets'));
    }

    public static function isValid(?string $key): bool
    {
        return $key !== null && isset(config('markets.markets')[$key]);
    }

    public static function current(): string
    {
        $c = app()->bound(self::KEY) ? app(self::KEY) : null;

        return self::isValid($c) ? $c : (string) config('markets.default', 'AT');
    }

    public static function set(string $key): void
    {
        if (self::isValid($key)) {
            app()->instance(self::KEY, $key);
        }
    }

    /** @return array<string,mixed> Profil des Marktes (Vorgabe: aktueller Markt) */
    public static function profile(?string $key = null): array
    {
        $key ??= self::current();

        return (config('markets.markets')[$key] ?? config('markets.markets')[config('markets.default', 'AT')]) + ['key' => $key];
    }

    /** Führt $fn mit einem anderen Markt aus und stellt danach den vorherigen wieder her. */
    public static function with(string $key, callable $fn): mixed
    {
        $before = self::current();
        self::set($key);
        try {
            return $fn();
        } finally {
            self::set($before);
        }
    }
}
