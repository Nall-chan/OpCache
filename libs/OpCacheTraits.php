<?php

declare(strict_types=1);
/**
 * @addtogroup opcache
 * @{
 *
 * @file          OpCacheTraits.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2019 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.12
 *
 * Lädt die Konstanten, die Speicherberechnung und die Helper-Klassen in den Namespace OpCacheModule.
 */

namespace OpCacheModule;

require_once __DIR__ . '/OpCacheConstants.php';
require_once __DIR__ . '/OpCacheMemory.php';
require_once __DIR__ . '/OpCacheFormHelper.php';
require_once __DIR__ . '/OpCacheTileColor.php';
require_once __DIR__ . '/OpCacheTile.php';

eval('declare(strict_types=1);namespace OpCacheModule {?>' . file_get_contents(__DIR__ . '/../libs/helper/VariableProfileHelper.php') . '}');
eval('declare(strict_types=1);namespace OpCacheModule {?>' . file_get_contents(__DIR__ . '/../libs/helper/DebugHelper.php') . '}');

/* @} */
