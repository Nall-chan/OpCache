<?php

declare(strict_types=1);
/**
 * @addtogroup opcache
 * @{
 *
 * @file          module.php
 *
 * @author        Michael Tröger <micha@nall-chan.net>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.10
 */
require_once __DIR__ . '/../libs/OpCacheTraits.php';  // Konstanten und Helper

use OpCacheModule\Hook;
use OpCacheModule\Property;

/**
 * OpCacheInfoSite stellt eine externe Statusseite des PHP OPcache als WebHook bereit.
 * Erweitert IPSModuleStrict.
 *
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 */
class OpCacheInfoSite extends IPSModuleStrict
{
    use \OpCacheModule\DebugHelper;
    use \OpCacheModule\OpCacheFormHelper;

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyString(Property::SubmodulePath, Hook::DefaultSubModule);
        // Der WebHook ist flüchtig und wird bei jedem Start von Symcon im Create neu registriert.
        $this->RegisterHook($this->GetHookName());
    }

    /**
     * Interne Funktion des SDK.
     * Fügt den Button zum Öffnen des WebHook bzw. Hinweise ein, wenn der OPcache nicht nutzbar ist.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $Elements = $this->GetOpCacheSupportElements();
        if (!count($Elements)) {
            $Elements = [
                [
                    'type'    => 'Button',
                    'caption' => 'Open Webhook',
                    'onClick' => 'echo ' . var_export('/hook/' . $this->GetHookName(), true) . ';',
                    'link'    => true
                ]
            ];
        }
        array_splice($Form['actions'], 0, 0, $Elements);
        return json_encode($Form);
    }

    /**
     * Interne Funktion des SDK.
     * Führt das gewählte Ausgabemodul aus.
     */
    protected function ProcessHookData(): void
    {
        $Path = $this->ReadPropertyString(Property::SubmodulePath);
        // Nur die mitgelieferten Ausgabemodule einbinden.
        if (!in_array($Path, Hook::SubModules, true)) {
            $this->SendDebug('ProcessHookData', 'Invalid SubmodulePath: ' . $Path, 0);
            $Path = Hook::DefaultSubModule;
        }
        try {
            include __DIR__ . '/../libs/' . $Path;
        } catch (\Throwable $e) {
            // Fehler der externen Library (z.B. DivisionByZeroError in opcache-gui, wenn PHP opcache.memory_consumption = 0 meldet)
            // lesbar ausgeben, statt des Stacktrace mit Pfaden.
            $this->SendDebug('ProcessHookData', get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine(), 0);
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/html; charset=UTF-8');
            }
            echo '<p>' . htmlspecialchars(sprintf($this->Translate('The display module %s could not be executed: %s'), $Path, $e->getMessage())) . '</p>';
        }
    }

    /**
     * Liefert die Adresse des WebHook ohne '/hook/'.
     *
     * @return string Adresse des WebHook
     */
    private function GetHookName(): string
    {
        return Hook::Prefix . $this->InstanceID;
    }
}

/* @} */
