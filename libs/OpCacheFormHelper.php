<?php

declare(strict_types=1);
/**
 * @addtogroup opcache
 * @{
 *
 * @file          OpCacheFormHelper.php
 *
 * @author        Michael Tröger <micha@nall-chan.net>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.10
 */

namespace OpCacheModule;

/**
 * Gemeinsame Formular-Elemente beider Module für den Fall, dass der OPcache nicht nutzbar ist.
 */
trait OpCacheFormHelper
{
    /**
     * Liefert Hinweise und ggf. einen Button zum Aktivieren des OPcache.
     *
     * @return array Leer, wenn der OPcache aktiviert und geladen ist, sonst Formular-Elemente für 'actions'.
     */
    protected function GetOpCacheSupportElements(): array
    {
        if (!@IPS_GetOption(Option::OPcacheSupport)) {
            $Success = var_export($this->Translate('Please restart Symcon to activate OPcache!'), true);
            $Failed = var_export($this->Translate('This version of Symcon does not support OPcache.'), true);
            return [
                [
                    'type'    => 'Label',
                    'caption' => 'OPcache support is not enabled in Symcon!'
                ],
                [
                    'type'    => 'Button',
                    'caption' => 'Enable OPcache',
                    'onClick' => 'if (@IPS_SetOption(' . var_export(Option::OPcacheSupport, true) . ', 1)) {echo ' . $Success . ';} else {echo ' . $Failed . ';}'
                ]
            ];
        }
        if (!extension_loaded(Extension::OPcache)) {
            return [
                [
                    'type'    => 'Label',
                    'caption' => 'OPcache support is enabled, but not loaded!'
                ],
                [
                    'type'    => 'Label',
                    'caption' => 'Please restart Symcon to activate OPcache!'
                ]
            ];
        }
        return [];
    }
}

/* @} */
