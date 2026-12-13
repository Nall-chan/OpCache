<?php

declare(strict_types=1);
/**
 * @addtogroup opcache
 * @{
 *
 * @file          module.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.12
 */
require_once __DIR__ . '/../libs/OpCacheTraits.php';  // Konstanten, Berechnung und Helper

use OpCacheModule\Extension;
use OpCacheModule\OpCacheMemory;
use OpCacheModule\Property;
use OpCacheModule\Tile;
use OpCacheModule\Timer;
use OpCacheModule\Variables;

/**
 * OpCacheModule stellt den Status des PHP OPcache von Symcon als Statusvariablen und als Instanz-Kachel dar.
 * Erweitert IPSModuleStrict.
 *
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 * @method void UnregisterProfile(string $Name)
 */
class OpCacheModule extends IPSModuleStrict
{
    use \OpCacheModule\DebugHelper;
    use \OpCacheModule\VariableProfileHelper;
    use \OpCacheModule\OpCacheFormHelper;
    use \OpCacheModule\OpCacheTile;

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyInteger(Property::Interval, 0);
        $this->RegisterTimer(Timer::Update, 0, 'OPCACHE_Update(' . $this->InstanceID . ');');
        $this->RegisterTile();
    }

    /**
     * Interne Funktion des SDK.
     * Bedienaktionen der Kachel.
     *
     * @param string $Ident Aktion
     * @param mixed  $Value Wert
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        switch ($Ident) {
            case Tile::Reload:
                // Kachel wurde geladen: aktuelle Daten senden. Ohne OPcache zeigt die Kachel den Hinweis, kein Fehler.
                $this->PushTile();
                return;
        }
        echo $this->Translate('Invalid Ident') . PHP_EOL;
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        $this->RegisterMessage(0, IPS_KERNELSTARTED);

        parent::ApplyChanges();

        if (IPS_GetKernelRunlevel() == KR_READY) {
            $this->SetInterval($this->ReadPropertyInteger(Property::Interval));
        } else {
            $this->SetInterval(0);
        }
        if (!extension_loaded(Extension::OPcache)) {
            $this->SetStatus(IS_EBASE + 1);
            return;
        }
        foreach (array_keys(Variables::List) as $Ident) {
            $this->MaintainStatusVariable($Ident);
        }
        // Profile früherer Versionen entfernen, sofern sie nirgends mehr verwendet werden.
        foreach (Variables::LegacyProfiles as $Profile) {
            $this->UnregisterProfile($Profile);
        }
        // Ohne Status keine Ausgabe per Update(): Jede Ausgabe in ApplyChanges ließe das Anlegen der Instanz scheitern.
        if (!is_array(@opcache_get_status(false))) {
            $this->SetStatus(IS_EBASE + 2);
            return;
        }
        $this->SetStatus(IS_ACTIVE);
        $this->Update();
    }

    /**
     * Nachrichten aus der Nachrichtenschlange verarbeiten.
     *
     * @param int   $TimeStamp
     * @param int   $SenderID
     * @param int   $Message
     * @param array $Data
     */
    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        switch ($Message) {
            case IPS_KERNELSTARTED:
                $this->UnregisterMessage(0, IPS_KERNELSTARTED);
                $this->Update();
                $this->SetInterval($this->ReadPropertyInteger(Property::Interval));
                break;
        }
    }

    /**
     * Interne Funktion des SDK.
     * Ersetzt den Button 'Update' durch Hinweise, wenn der OPcache nicht nutzbar ist.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $Elements = $this->GetOpCacheSupportElements();
        if (count($Elements)) {
            // Erstes Element der Aktionen ist die Zeile mit den Buttons 'Update' und 'Reset OPcache'.
            array_splice($Form['actions'], 0, 1, $Elements);
        }
        return json_encode($Form);
    }

    //################# PUBLIC

    /**
     * IPS-Instanz Funktion OPCACHE_Update.
     * Liest den Status des OPcache und aktualisiert die Statusvariablen.
     *
     * @return bool True wenn Befehl erfolgreich ausgeführt wurde, sonst false.
     */
    public function Update(): bool
    {
        if (!extension_loaded(Extension::OPcache)) {
            $this->SetStatus(IS_EBASE + 1);
            $this->PushTile(['loaded' => false, 'available' => false]);
            echo $this->Translate('Zend OPCache is not loaded.') . PHP_EOL;
            return false;
        }
        $Status = @opcache_get_status(false);
        if (!is_array($Status)) {
            $this->PushTile(['loaded' => true, 'available' => false]);
            echo $this->Translate('Status from Zend OPCache is not available.') . PHP_EOL;
            return false;
        }
        $this->SetStatus(IS_ACTIVE);
        $Overview = $this->GetOverview($Status);
        $this->SendDebug('Overview', $Overview, 0);
        $this->PushTile($this->BuildTileData($Status, $Overview));
        if (!isset($Overview['total_memory'])) {
            $this->SendDebug('Update', 'Total memory of OpCache unknown, memory values not updated.', 0);
        }
        foreach ($Overview as $Ident => $Value) {
            if (!array_key_exists($Ident, Variables::List)) {
                continue;
            }
            $this->SetValue($Ident, $Value);
        }
        return true;
    }

    /**
     * IPS-Instanz Funktion OPCACHE_ResetCache.
     * Setzt den OPcache von Symcon zurück (opcache_reset): Alle Skripte werden beim nächsten Aufruf neu kompiliert.
     * Danach werden die Statusvariablen aktualisiert.
     *
     * Nicht 'Reset' nennen: OPCACHE_Reset wäre für PHP dieselbe Funktion wie opcache_reset (Groß-/Kleinschreibung
     * spielt keine Rolle). Die doppelte Deklaration ließ in Symcon 9.1 den PHP-Worker abstürzen, systemweit.
     *
     * @return bool True wenn der Reset ausgeführt wurde, sonst false.
     */
    public function ResetCache(): bool
    {
        if (!extension_loaded(Extension::OPcache)) {
            echo $this->Translate('Zend OPCache is not loaded.') . PHP_EOL;
            return false;
        }
        // opcache_reset liefert false, wenn der OPcache deaktiviert ist oder opcache.restrict_api den Aufruf verbietet.
        if (!@opcache_reset()) {
            echo $this->Translate('OPcache could not be reset.') . PHP_EOL;
            return false;
        }
        $this->SendDebug('Reset', 'OPcache reset', 0);
        return $this->Update();
    }

    /**
     * Daten der Kachel: aktueller Status des OPcache, ohne Fehlermeldung.
     *
     * @return array loaded/available sowie values (wie die Statusvariablen), details und now.
     */
    protected function GetTileData(): array
    {
        if (!extension_loaded(Extension::OPcache)) {
            return ['loaded' => false, 'available' => false];
        }
        $Status = @opcache_get_status(false);
        if (!is_array($Status)) {
            return ['loaded' => true, 'available' => false];
        }
        return $this->BuildTileData($Status, $this->GetOverview($Status));
    }

    /**
     * Setzt den Wert einer Statusvariable und legt sie bei Bedarf neu an (z.B. wenn sie vom Nutzer gelöscht wurde).
     *
     * @param string $Ident Ident der Statusvariable aus Variables::List
     * @param mixed  $Value Neuer Wert
     *
     * @return bool True bei Erfolg.
     */
    protected function SetValue(string $Ident, mixed $Value): bool
    {
        if (@$this->GetIDForIdent($Ident) === false) {
            $this->MaintainStatusVariable($Ident);
        }
        return parent::SetValue($Ident, $Value);
    }

    /**
     * Berechnet die Übersicht aus dem Status des OPcache (Speicherwerte korrigiert, siehe OpCacheMemory).
     *
     * @param array $Status Rückgabe von opcache_get_status(false)
     *
     * @return array Ident => Wert
     */
    private function GetOverview(array $Status): array
    {
        $Config = opcache_get_configuration();
        return OpCacheMemory::GetOverview(
            $Status,
            is_array($Config) ? $Config : [],
            ini_get('opcache.memory_consumption')
        );
    }

    /**
     * Stellt die Daten der Kachel zusammen.
     *
     * @param array $Status   Rückgabe von opcache_get_status(false)
     * @param array $Overview Ergebnis von GetOverview()
     *
     * @return array
     */
    private function BuildTileData(array $Status, array $Overview): array
    {
        return [
            'loaded'    => true,
            'available' => true,
            'now'       => time(),
            'values'    => $Overview,
            'details'   => OpCacheMemory::GetDetails($Status),
            'colors'    => $this->GetTileColors($Overview)
        ];
    }

    /**
     * Legt eine Statusvariable aus Variables::List an bzw. aktualisiert deren Darstellung.
     * Name und Position bestehender Variablen bleiben unverändert.
     *
     * @param string $Ident Ident der Statusvariable
     */
    private function MaintainStatusVariable(string $Ident): void
    {
        $Definition = Variables::List[$Ident];
        $Presentation = $Definition[Variables::Presentation];
        // Beschriftungen in OPTIONS direkt hier übersetzen (kein Closure, siehe Variables::EncodePresentation).
        if (is_array($Presentation) && isset($Presentation['OPTIONS']) && is_array($Presentation['OPTIONS'])) {
            foreach (array_keys($Presentation['OPTIONS']) as $Index) {
                $Presentation['OPTIONS'][$Index]['Caption'] = $this->Translate($Presentation['OPTIONS'][$Index]['Caption']);
            }
        }
        $this->MaintainVariable(
            $Ident,
            $this->Translate($Definition[Variables::Name]),
            $Definition[Variables::Type],
            Variables::EncodePresentation($Presentation),
            0,
            true
        );
    }

    /**
     * Setzt das Intervall des Timers.
     *
     * @param int $Seconds Intervall in Sekunden, Werte kleiner Timer::MinInterval deaktivieren den Timer.
     */
    private function SetInterval(int $Seconds): void
    {
        $msec = $Seconds < Timer::MinInterval ? 0 : $Seconds * 1000;
        $this->SetTimerInterval(Timer::Update, $msec);
    }
}

/* @} */
