<?php

declare(strict_types=1);
/**
 * @addtogroup opcache
 * @{
 *
 * @file          OpCacheConstants.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.12
 */

namespace OpCacheModule;

/**
 * Namen der Eigenschaften (Properties).
 */
class Property
{
    /** OpCacheModule: Aktualisierungsintervall in Sekunden. */
    public const Interval = 'Interval';
    /** OpCacheInfoSite: Pfad des Ausgabemoduls unterhalb von /libs. */
    public const SubmodulePath = 'SubmodulePath';
}

/**
 * Namen der Timer.
 */
class Timer
{
    public const Update = 'Update';
    /** Kleinstes Intervall in Sekunden, kleinere Werte deaktivieren den Timer. */
    public const MinInterval = 5;
}

/**
 * WebHook der Info-Website.
 */
class Hook
{
    /** Adresse ohne '/hook/', wird um die InstanzID ergänzt. */
    public const Prefix = 'Opcache';
    /** Erlaubte Ausgabemodule (Pfad unterhalb von /libs). */
    public const SubModules = [
        'opcache-gui/index.php',
        'opcache-status/opcache.php'
    ];
    public const DefaultSubModule = 'opcache-status/opcache.php';
}

/**
 * Optionen der Symcon-Einstellungen.
 */
class Option
{
    public const OPcacheSupport = 'OPcacheSupport';
}

/**
 * Name der PHP-Erweiterung.
 */
class Extension
{
    public const OPcache = 'Zend OPcache';
}

/**
 * Instanz-Kachel des OpCacheModule (HTML-SDK).
 */
class Tile
{
    /**
     * Visualisierungstypen als eigene Werte: Die Kernel-Konstanten fehlen in älteren Symcon-Versionen
     * (HTML_FULLSCREEN vor 9.1), ein Zugriff darauf wäre dort ein Fatal Error.
     */
    public const VisualizationTypeHTML = 1;
    public const VisualizationTypeHTMLFullscreen = 2;

    /** Bedienaktion der Kachel: Daten anfordern (beim Laden der Kachel). */
    public const Reload = 'TileReload';

    /** Statusvariablen, deren Farbe laut Darstellung die Kachel übernimmt. */
    public const ColorIdents = [
        'cache_full', 'restart_pending', 'opcache_hit_rate', 'used_memory_percentage', 'current_wasted_percentage',
        'keys_usage_percentage', 'interned_strings_usage_percentage'
    ];

    /** Englische Texte der Kachel (Schlüssel für translate() der Visu und Rückfall ohne Visu). */
    public const TextKeys = [
        'Hit rate', 'Memory', 'Used', 'Wasted', 'Free', 'Total', 'Hits', 'Misses', 'Scripts', 'Keys',
        'Cache', 'Status', 'Uptime', 'Last reset', 'never', 'Resets', 'manual', 'out of memory', 'hash',
        'Interned strings', 'strings', 'JIT', 'off', 'active', 'inactive', 'Cache full', 'Restart pending', 'Restart in progress',
        'OPcache is not loaded.', 'OPcache status is not available.', 'Total memory unknown'
    ];
}

/**
 * Statusvariablen des OpCacheModule.
 *
 * Ident => [Typ, Name (Übersetzungsschlüssel), Darstellung]
 */
class Variables
{
    public const Type = 0;
    public const Name = 1;
    public const Presentation = 2;

    /** Darstellung für Speicherangaben in MB. */
    public const PresentationMB = [
        'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
        'SUFFIX'       => ' MB',
        'DIGITS'       => 3,
        'ICON'         => 'database'
    ];

    /** Darstellung für Anteile in Prozent. */
    public const PresentationPercent = [
        'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
        'SUFFIX'       => ' %',
        'DIGITS'       => 2,
        'MIN'          => 0,
        'MAX'          => 100,
        'ICON'         => 'percent'
    ];

    /** Systemprofil für Zeitstempel (0 wird als '-' dargestellt). */
    public const PresentationTimestamp = '~UnixTimestamp';

    /**
     * Darstellung für Warnungen (Boolean): false = Nein (grün), true = Ja (rot).
     * OPTIONS als Array mit englischen Beschriftungen, BuildPresentation() übersetzt und kodiert sie.
     */
    public const PresentationWarning = [
        'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
        'OPTIONS'      => [
            ['Value' => false, 'Caption' => 'No', 'IconActive' => true, 'IconValue' => 'circle-check', 'ColorActive' => true, 'ColorValue' => 0x19D400, 'ContentColorActive' => false, 'ContentColorValue' => -1],
            ['Value' => true, 'Caption' => 'Yes', 'IconActive' => true, 'IconValue' => 'circle-exclamation', 'ColorActive' => true, 'ColorValue' => 0xF55343, 'ContentColorActive' => false, 'ContentColorValue' => -1]
        ]
    ];

    /** Darstellung für Zähler von Neustarts. */
    public const PresentationRestarts = [
        'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
        'ICON'         => 'arrows-rotate'
    ];

    public const List = [
        'opcache_hit_rate'                  => [VARIABLETYPE_FLOAT, 'Hit rate', self::PresentationPercent],
        'hits'                              => [VARIABLETYPE_INTEGER, 'Hits', ''],
        'misses'                            => [VARIABLETYPE_INTEGER, 'Misses', ''],
        'num_cached_scripts'                => [VARIABLETYPE_INTEGER, 'Cached scripts', ''],
        'max_cached_keys'                   => [VARIABLETYPE_INTEGER, 'Maximum cached keys', ''],
        'num_cached_keys'                   => [VARIABLETYPE_INTEGER, 'Cached keys', ''],
        'start_time'                        => [VARIABLETYPE_INTEGER, 'Start time', self::PresentationTimestamp],
        'last_restart_time'                 => [VARIABLETYPE_INTEGER, 'Last reset', self::PresentationTimestamp],
        'manual_restarts'                   => [VARIABLETYPE_INTEGER, 'Manual resets', ''],
        'total_memory'                      => [VARIABLETYPE_FLOAT, 'Total memory', self::PresentationMB],
        'free_memory'                       => [VARIABLETYPE_FLOAT, 'Free memory', self::PresentationMB],
        'free_memory_percentage'            => [VARIABLETYPE_FLOAT, 'Free memory (share)', self::PresentationPercent],
        'used_memory'                       => [VARIABLETYPE_FLOAT, 'Used memory', self::PresentationMB],
        'used_memory_percentage'            => [VARIABLETYPE_FLOAT, 'Used memory (share)', self::PresentationPercent],
        'wasted_memory'                     => [VARIABLETYPE_FLOAT, 'Wasted memory', self::PresentationMB],
        'current_wasted_percentage'         => [VARIABLETYPE_FLOAT, 'Wasted memory (share)', self::PresentationPercent],
        'cache_full'                        => [VARIABLETYPE_BOOLEAN, 'Cache full', self::PresentationWarning],
        'restart_pending'                   => [VARIABLETYPE_BOOLEAN, 'Restart pending', self::PresentationWarning],
        'keys_usage_percentage'             => [VARIABLETYPE_FLOAT, 'Used keys (share)', self::PresentationPercent],
        'interned_strings_usage_percentage' => [VARIABLETYPE_FLOAT, 'Used interned strings memory (share)', self::PresentationPercent],
        'oom_restarts'                      => [VARIABLETYPE_INTEGER, 'Restarts due to out of memory', self::PresentationRestarts],
        'hash_restarts'                     => [VARIABLETYPE_INTEGER, 'Restarts due to full hash table', self::PresentationRestarts]
    ];

    /** Profile früherer Versionen, werden entfernt sobald sie nicht mehr verwendet werden. */
    public const LegacyProfiles = ['OpCache.MB', 'OpCache.Intensity'];

    /**
     * Liefert die Darstellung einer Variable, wie sie an MaintainVariable übergeben wird:
     * OPTIONS wird als JSON kodiert (Format der Wertanzeige).
     *
     * Die Beschriftungen übersetzt die Instanz vorher selbst. Kein Callback mit $this->Translate:
     * Ein Aufruf von Translate aus einem Closure heraus ließ in Symcon 9.1 (Thread-Safe PHP) den PHP-Prozess abstürzen.
     *
     * @param string|array $Presentation Darstellung aus List (Profilname oder Darstellung)
     *
     * @return string|array
     */
    public static function EncodePresentation(string|array $Presentation): string|array
    {
        if (is_array($Presentation) && isset($Presentation['OPTIONS']) && is_array($Presentation['OPTIONS'])) {
            $Presentation['OPTIONS'] = json_encode($Presentation['OPTIONS'], JSON_UNESCAPED_UNICODE);
        }
        return $Presentation;
    }
}

/* @} */
