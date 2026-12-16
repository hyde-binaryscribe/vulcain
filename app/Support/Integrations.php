<?php

namespace App\Support;

/**
 * Interrupteurs des intégrations externes (config/integrations.php).
 * Point d'entrée unique pour savoir si un lien est actif sur la plateforme.
 */
final class Integrations
{
    public const NAMES = ['itineris', 'intra_chatel', 'telematics'];

    public static function enabled(string $name): bool
    {
        return (bool) config("integrations.{$name}", false);
    }

    public static function itineris(): bool
    {
        return self::enabled('itineris');
    }

    public static function intraChatel(): bool
    {
        return self::enabled('intra_chatel');
    }

    public static function telematics(): bool
    {
        return self::enabled('telematics');
    }

    /** L'API v1 et ses jetons servent à Itineris et à intra-Chatel. */
    public static function api(): bool
    {
        return self::itineris() || self::intraChatel();
    }

    /** État partagé au front (Inertia). */
    public static function toArray(): array
    {
        return [
            'itineris' => self::itineris(),
            'intra_chatel' => self::intraChatel(),
            'telematics' => self::telematics(),
            'api' => self::api(),
        ];
    }
}
