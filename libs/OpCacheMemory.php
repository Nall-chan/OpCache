<?php

declare(strict_types=1);
/**
 * @addtogroup opcache
 * @{
 *
 * @file          OpCacheMemory.php
 *
 * @author        Michael Tröger <micha@nall-chan.net>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.10
 */

namespace OpCacheModule;

/**
 * Berechnet die Übersicht des OpCache aus opcache_get_status() und opcache_get_configuration().
 *
 * Ohne Symcon-Abhängigkeit, damit die Berechnung per Unit-Test geprüft werden kann.
 *
 * Hintergrund: Einige PHP-Builds (u.a. Symcon 9.1 mit PHP 8.5) liefern in
 * opcache_get_configuration() für 'opcache.memory_consumption' den Wert 0.
 * PHP berechnet daraus selbst 'used_memory' (negativ) und 'current_wasted_percentage' (INF).
 * Verlässlich sind nur 'free_memory' und 'wasted_memory'. Der Gesamtspeicher wird daher
 * bei Bedarf aus der INI-Einstellung (Angabe in MB) gelesen und alle abgeleiteten Werte
 * werden selbst berechnet.
 */
class OpCacheMemory
{
    /** Schlüssel, welche nur mit bekanntem Gesamtspeicher berechnet werden können. */
    public const TotalDependentKeys = [
        'total_memory',
        'used_memory',
        'used_memory_percentage',
        'free_memory_percentage',
        'current_wasted_percentage'
    ];

    /** Schlüssel aus opcache_statistics, welche nicht als Statusvariable abgebildet werden. */
    public const IgnoredStatisticKeys = [
        'blacklist_misses',
        'blacklist_miss_ratio'
    ];

    /**
     * Ermittelt den Gesamtspeicher des OpCache in Byte.
     *
     * @param array        $Config     Rückgabe von opcache_get_configuration()
     * @param string|false $IniSetting Rückgabe von ini_get('opcache.memory_consumption')
     *
     * @return int Gesamtspeicher in Byte, 0 wenn unbekannt.
     */
    public static function GetTotalMemory(array $Config, string|false $IniSetting): int
    {
        // Die Directive ist in Byte angegeben, aber nur verwendbar wenn > 0.
        $Directive = (int) ($Config['directives']['opcache.memory_consumption'] ?? 0);
        if ($Directive > 0) {
            return $Directive;
        }
        if (!is_string($IniSetting)) {
            return 0;
        }
        $IniSetting = trim($IniSetting);
        if (!preg_match('/^(\d+)\s*([KMG]?)$/i', $IniSetting, $Match)) {
            return 0;
        }
        $Value = (int) $Match[1];
        // Die INI-Einstellung ist ohne Einheit in MB angegeben.
        return match (strtoupper($Match[2])) {
            'K'     => $Value * 1024,
            'G'     => $Value * 1024 * 1024 * 1024,
            default => $Value * 1024 * 1024,
        };
    }

    /**
     * Berechnet die Übersicht für die Statusvariablen.
     *
     * Speicherwerte in MB, Anteile in Prozent.
     * Ist der Gesamtspeicher unbekannt, fehlen die davon abhängigen Schlüssel (TotalDependentKeys),
     * damit die Statusvariablen ihren letzten Wert behalten.
     *
     * @param array        $Status     Rückgabe von opcache_get_status(false)
     * @param array        $Config     Rückgabe von opcache_get_configuration()
     * @param string|false $IniSetting Rückgabe von ini_get('opcache.memory_consumption')
     *
     * @return array Ident => Wert
     */
    public static function GetOverview(array $Status, array $Config, string|false $IniSetting): array
    {
        $Overview = $Status['opcache_statistics'] ?? [];
        foreach (self::IgnoredStatisticKeys as $Key) {
            unset($Overview[$Key]);
        }
        $Free = (int) ($Status['memory_usage']['free_memory'] ?? 0);
        $Wasted = (int) ($Status['memory_usage']['wasted_memory'] ?? 0);
        $Overview['free_memory'] = $Free / 1024 / 1024;
        $Overview['wasted_memory'] = $Wasted / 1024 / 1024;
        $Overview['cache_full'] = (bool) ($Status['cache_full'] ?? false);
        $Overview['restart_pending'] = (bool) ($Status['restart_pending'] ?? false);
        // Auslastung der Hash-Tabelle; ist sie voll, startet der OPcache neu (hash_restarts).
        $MaxKeys = (int) ($Overview['max_cached_keys'] ?? 0);
        if ($MaxKeys > 0) {
            $Overview['keys_usage_percentage'] = 100 * (int) ($Overview['num_cached_keys'] ?? 0) / $MaxKeys;
        }
        // Auslastung des Puffers für Interned Strings; fehlt er, behält die Variable ihren letzten Wert.
        $InternedSize = (int) ($Status['interned_strings_usage']['buffer_size'] ?? 0);
        if ($InternedSize > 0) {
            $Overview['interned_strings_usage_percentage'] = 100 * (int) ($Status['interned_strings_usage']['used_memory'] ?? 0) / $InternedSize;
        }

        $Total = self::GetTotalMemory($Config, $IniSetting);
        if ($Total <= 0) {
            return $Overview;
        }
        // used_memory aus opcache_get_status() ist bei falscher Directive negativ, daher selbst berechnen.
        $Used = max(0, $Total - $Free - $Wasted);
        $Overview['total_memory'] = $Total / 1024 / 1024;
        $Overview['used_memory'] = $Used / 1024 / 1024;
        $Overview['used_memory_percentage'] = 100 * ($Used + $Wasted) / $Total;
        $Overview['free_memory_percentage'] = 100 * $Free / $Total;
        $Overview['current_wasted_percentage'] = 100 * $Wasted / $Total;
        return $Overview;
    }

    /**
     * Zusätzliche Werte für die Kachel, welche nicht als Statusvariable abgebildet werden.
     *
     * Speicherwerte in MB. Fehlt ein Bereich in opcache_get_status() (z.B. JIT nicht einkompiliert), ist er null.
     *
     * @param array $Status Rückgabe von opcache_get_status(false)
     *
     * @return array
     */
    public static function GetDetails(array $Status): array
    {
        $Statistics = $Status['opcache_statistics'] ?? [];
        $Details = [
            'cache_full'          => (bool) ($Status['cache_full'] ?? false),
            'restart_pending'     => (bool) ($Status['restart_pending'] ?? false),
            'restart_in_progress' => (bool) ($Status['restart_in_progress'] ?? false),
            'oom_restarts'        => (int) ($Statistics['oom_restarts'] ?? 0),
            'hash_restarts'       => (int) ($Statistics['hash_restarts'] ?? 0),
            'interned'            => null,
            'jit'                 => null
        ];
        $Interned = $Status['interned_strings_usage'] ?? null;
        if (is_array($Interned) && (($Interned['buffer_size'] ?? 0) > 0)) {
            $Details['interned'] = [
                'buffer_size'       => $Interned['buffer_size'] / 1024 / 1024,
                'used_memory'       => ($Interned['used_memory'] ?? 0) / 1024 / 1024,
                'free_memory'       => ($Interned['free_memory'] ?? 0) / 1024 / 1024,
                'number_of_strings' => (int) ($Interned['number_of_strings'] ?? 0)
            ];
        }
        $Jit = $Status['jit'] ?? null;
        if (is_array($Jit)) {
            $Size = (int) ($Jit['buffer_size'] ?? 0);
            $Free = (int) ($Jit['buffer_free'] ?? 0);
            $Details['jit'] = [
                'enabled'     => (bool) ($Jit['enabled'] ?? false),
                'on'          => (bool) ($Jit['on'] ?? false),
                'buffer_size' => $Size / 1024 / 1024,
                'buffer_used' => max(0, $Size - $Free) / 1024 / 1024
            ];
        }
        return $Details;
    }
}

/* @} */
