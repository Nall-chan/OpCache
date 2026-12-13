<?php

declare(strict_types=1);
/**
 * @addtogroup opcache
 * @{
 *
 * @file          OpCacheTileColor.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.12
 */

namespace OpCacheModule;

/**
 * Ermittelt die Farbe eines Wertes aus der Darstellung seiner Variable (ohne Abhängigkeit zu Symcon).
 */
class TileColor
{
    /**
     * Farbe des Wertes laut Darstellung: Option bzw. Intervall des Wertes, sonst die Farbe der Darstellung.
     *
     * @param array $Presentation Wirksame Darstellung (IPS_GetVariablePresentation)
     * @param mixed $Value        Wert der Variable
     *
     * @return int Farbe (RGB), -1 = die Darstellung liefert keine Farbe.
     */
    public static function FromPresentation(array $Presentation, mixed $Value): int
    {
        foreach (self::DecodeList($Presentation['OPTIONS'] ?? []) as $Option) {
            if (array_key_exists('Value', $Option) && ($Option['Value'] == $Value) && !empty($Option['ColorActive'])) {
                return (int) ($Option['ColorValue'] ?? -1);
            }
        }
        if (!empty($Presentation['INTERVALS_ACTIVE']) && is_numeric($Value)) {
            foreach (self::DecodeList($Presentation['INTERVALS'] ?? []) as $Interval) {
                if (!isset($Interval['IntervalMinValue'], $Interval['IntervalMaxValue']) || empty($Interval['ColorActive'])) {
                    continue;
                }
                if (($Value >= $Interval['IntervalMinValue']) && ($Value <= $Interval['IntervalMaxValue'])) {
                    return (int) ($Interval['ColorValue'] ?? -1);
                }
            }
        }
        return (int) ($Presentation['COLOR'] ?? -1);
    }

    /**
     * OPTIONS und INTERVALS stehen in der Darstellung als JSON oder als Array.
     *
     * @param mixed $List
     *
     * @return array[]
     */
    private static function DecodeList(mixed $List): array
    {
        if (is_string($List)) {
            $List = json_decode($List, true);
        }
        return is_array($List) ? array_filter($List, 'is_array') : [];
    }
}

/* @} */
