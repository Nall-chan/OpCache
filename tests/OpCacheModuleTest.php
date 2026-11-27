<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use OpCacheModule\Variables;
use PHPUnit\Framework\TestCase;

/**
 * Instanz-Tests des OpCacheModule mit den Symcon-Stubs.
 *
 * Ob der OPcache in der CLI geladen ist und einen Status liefert, hängt von der PHP-Installation ab
 * (opcache.enable_cli). Die Tests prüfen daher das zur Umgebung passende Verhalten.
 */
class OpCacheModuleTest extends TestCase
{
    private const ModuleID = '{CA613F46-25AE-4670-9DE3-5F671A0FE0CB}';

    public function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/stubs/CoreStubs/library.json');
        parent::setUp();
    }

    public function testCreate(): void
    {
        $Iid = $this->CreateInstance();
        $this->assertSame(0, IPS_GetProperty($Iid, 'Interval'));
        $this->assertSame(0, $this->GetTimerInterval($Iid));
    }

    public function testApplyChangesCreatesVariables(): void
    {
        $Iid = $this->CreateAndApply();
        if (!extension_loaded('Zend OPcache')) {
            $this->assertSame(IS_EBASE + 1, IPS_GetInstance($Iid)['InstanceStatus']);
            $this->assertCount(0, IPS_GetChildrenIDs($Iid));
            return;
        }
        // Ohne Status (z.B. CLI mit opcache.enable_cli=0) bleibt die Instanz im Fehlerstatus, die Variablen existieren trotzdem.
        $Expected = is_array(@opcache_get_status(false)) ? IS_ACTIVE : IS_EBASE + 2;
        $this->assertSame($Expected, IPS_GetInstance($Iid)['InstanceStatus']);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        foreach (Variables::List as $Ident => $Definition) {
            $Vid = @IPS_GetObjectIDByIdent($Ident, $Iid);
            $this->assertIsInt($Vid, $Ident . ' missing');
            $Variable = IPS_GetVariable($Vid);
            $this->assertSame($Definition[Variables::Type], $Variable['VariableType'], $Ident);
            $this->assertSame($Intf->Translate($Definition[Variables::Name]), IPS_GetName($Vid), $Ident);
            if (is_array($Definition[Variables::Presentation])) {
                $Presentation = $Definition[Variables::Presentation];
                foreach (array_keys($Presentation['OPTIONS'] ?? []) as $Index) {
                    $Presentation['OPTIONS'][$Index]['Caption'] = $Intf->Translate($Presentation['OPTIONS'][$Index]['Caption']);
                }
                $Expected = Variables::EncodePresentation($Presentation);
                $this->assertSame($Expected, $Variable['VariablePresentation'], $Ident);
            } else {
                $this->assertSame($Definition[Variables::Presentation], $Variable['VariableProfile'], $Ident);
            }
        }
    }

    public function testExistingNamesAreKept(): void
    {
        if (!extension_loaded('Zend OPcache')) {
            $this->markTestSkipped('OPcache not loaded');
        }
        $Iid = $this->CreateAndApply();
        $Vid = IPS_GetObjectIDByIdent('free_memory_percentage', $Iid);
        IPS_SetName($Vid, 'Speicher frei');
        $this->ApplyChanges($Iid);
        $this->assertSame('Speicher frei', IPS_GetName($Vid));
    }

    public function testDeletedVariableIsRecreatedOnUpdate(): void
    {
        if (!extension_loaded('Zend OPcache') || (@opcache_get_status(false) === false)) {
            $this->markTestSkipped('OPcache status not available in CLI');
        }
        $Iid = $this->CreateAndApply();
        IPS_DeleteVariable(IPS_GetObjectIDByIdent('hits', $Iid));
        $this->assertTrue(IPS\InstanceManager::getInstanceInterface($Iid)->Update());
        $this->assertIsInt(@IPS_GetObjectIDByIdent('hits', $Iid));
    }

    /**
     * Jede Ausgabe in ApplyChanges lässt das Anlegen der Instanz in Symcon scheitern
     * ("Konnte Instanz nicht erstellen"). Ohne OPcache-Status darf ApplyChanges daher nichts ausgeben.
     */
    public function testApplyChangesWithoutStatusHasNoOutput(): void
    {
        if (!extension_loaded('Zend OPcache') || (@opcache_get_status(false) !== false)) {
            $this->markTestSkipped('Only without OPcache status (opcache.enable_cli=0)');
        }
        $this->expectOutputString('');
        $Iid = $this->CreateAndApply();
        $this->assertSame(IS_EBASE + 2, IPS_GetInstance($Iid)['InstanceStatus']);
    }

    public function testUpdateWithoutStatus(): void
    {
        if (!extension_loaded('Zend OPcache') || (@opcache_get_status(false) !== false)) {
            $this->markTestSkipped('Only without OPcache status (opcache.enable_cli=0)');
        }
        $Iid = $this->CreateAndApply();
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->expectOutputString($Intf->Translate('Status from Zend OPCache is not available.') . PHP_EOL);
        $this->assertFalse($Intf->Update());
    }

    public function testResetWithoutOpCacheStatus(): void
    {
        if (!extension_loaded('Zend OPcache') || (@opcache_get_status(false) !== false)) {
            $this->markTestSkipped('Only without OPcache status (opcache.enable_cli=0)');
        }
        $Iid = $this->CreateInstance();
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        // Ohne aktiven OPcache in der CLI liefert opcache_reset false.
        $this->expectOutputString($Intf->Translate('OPcache could not be reset.') . PHP_EOL);
        $this->assertFalse($Intf->ResetCache());
    }

    public function testResetWithOpCacheStatus(): void
    {
        if (!extension_loaded('Zend OPcache') || (@opcache_get_status(false) === false)) {
            $this->markTestSkipped('OPcache status not available in CLI');
        }
        $Iid = $this->CreateInstance();
        $this->assertTrue(IPS\InstanceManager::getInstanceInterface($Iid)->ResetCache());
    }

    /**
     * Symcon legt für jede öffentliche Methode die globale Funktion <Präfix>_<Methode> an.
     * PHP unterscheidet bei Funktionsnamen nicht zwischen Groß- und Kleinschreibung: OPCACHE_Reset wäre
     * opcache_reset und ließ den PHP-Worker von Symcon abstürzen. Kein Name darf mit einer PHP-Funktion kollidieren.
     */
    public function testInstanceFunctionsDoNotCollideWithPhpFunctions(): void
    {
        $Count = 0;
        foreach (glob(__DIR__ . '/../*/module.json') as $ModuleJson) {
            $Module = json_decode(file_get_contents($ModuleJson), true);
            $Class = new ReflectionClass($Module['name']);
            foreach ($Class->getMethods(ReflectionMethod::IS_PUBLIC) as $Method) {
                if ($Method->getDeclaringClass()->getName() !== $Class->getName()) {
                    continue;
                }
                $Function = $Module['prefix'] . '_' . $Method->getName();
                $this->assertFalse($this->IsInternalFunction($Function), $Function . ' collides with a PHP function');
                $Count++;
            }
        }
        $this->assertGreaterThan(0, $Count);
        // Gegenprobe: der frühere Name hätte kollidiert, sofern der OPcache geladen ist.
        if (extension_loaded('Zend OPcache')) {
            $this->assertTrue($this->IsInternalFunction('OPCACHE_Reset'));
        }
    }

    public function testVisualizationTile(): void
    {
        $Iid = $this->CreateInstance();
        $Html = IPS\InstanceManager::getInstanceInterface($Iid)->GetVisualizationTile();
        $this->assertStringNotContainsString('/*CONFIG*/', $Html);
        $this->assertStringNotContainsString('/*STYLE*/', $Html);
        $this->assertStringNotContainsString('/*SCRIPT*/', $Html);
        $this->assertMatchesRegularExpression('/window\.OPC_CONFIG = (\{.*\});/', $Html);
        preg_match('/window\.OPC_CONFIG = (\{.*\});/', $Html, $Match);
        $Config = json_decode($Match[1], true);
        $this->assertSame($Iid, $Config['instance']);
        $this->assertSame(extension_loaded('Zend OPcache'), $Config['data']['loaded']);
        $this->assertArrayHasKey('Hit rate', $Config['texts']);
    }

    public function testTileReloadWithoutError(): void
    {
        $Iid = $this->CreateInstance();
        $this->expectOutputString('');
        IPS\InstanceManager::getInstanceInterface($Iid)->RequestAction('TileReload', true);
    }

    public function testInvalidRequestAction(): void
    {
        $Iid = $this->CreateInstance();
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->expectOutputString($Intf->Translate('Invalid Ident') . PHP_EOL);
        $Intf->RequestAction('Unknown', true);
    }

    public function testLegacyProfilesAreRemoved(): void
    {
        if (!extension_loaded('Zend OPcache')) {
            $this->markTestSkipped('OPcache not loaded');
        }
        foreach (Variables::LegacyProfiles as $Profile) {
            IPS_CreateVariableProfile($Profile, VARIABLETYPE_FLOAT);
        }
        $this->CreateAndApply();
        foreach (Variables::LegacyProfiles as $Profile) {
            $this->assertFalse(IPS_VariableProfileExists($Profile), $Profile);
        }
    }

    public function testLegacyProfileUsedElsewhereIsKept(): void
    {
        if (!extension_loaded('Zend OPcache')) {
            $this->markTestSkipped('OPcache not loaded');
        }
        IPS_CreateVariableProfile('OpCache.MB', VARIABLETYPE_FLOAT);
        $Vid = IPS_CreateVariable(VARIABLETYPE_FLOAT);
        IPS_SetVariableCustomProfile($Vid, 'OpCache.MB');
        $this->CreateAndApply();
        $this->assertTrue(IPS_VariableProfileExists('OpCache.MB'));
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function IntervalProvider(): array
    {
        return [
            'off'         => [0, 0],
            'below min'   => [4, 0],
            'minimum'     => [5, 5000],
            'one minute'  => [60, 60000]
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('IntervalProvider')]
    public function testInterval(int $Seconds, int $Expected): void
    {
        $Iid = $this->CreateInstance();
        IPS_SetConfiguration($Iid, json_encode(['Interval' => $Seconds]));
        $this->ApplyChanges($Iid);
        $this->assertSame($Expected, $this->GetTimerInterval($Iid));
    }

    /**
     * Prüft, ob eine Funktion von PHP oder einer Erweiterung stammt (die Stubs legen die Instanz-Funktionen selbst an).
     */
    private function IsInternalFunction(string $Function): bool
    {
        return function_exists($Function) && (new ReflectionFunction($Function))->isInternal();
    }

    /**
     * Legt eine Instanz an. Die Stubs rufen dabei bereits ApplyChanges auf, dessen Ausgabe wird verworfen.
     */
    private function CreateInstance(): int
    {
        ob_start();
        $Iid = IPS_CreateInstance(self::ModuleID);
        ob_end_clean();
        return $Iid;
    }

    /**
     * Legt eine Instanz an und übernimmt die Einstellungen.
     */
    private function CreateAndApply(): int
    {
        $Iid = $this->CreateInstance();
        $this->ApplyChanges($Iid);
        return $Iid;
    }

    /**
     * ApplyChanges ruft Update() auf. Ohne OPcache-Status in der CLI erzeugt das eine Fehlermeldung,
     * die hier verworfen wird (wird in testUpdateWithoutStatus geprüft).
     */
    private function ApplyChanges(int $Iid): void
    {
        ob_start();
        IPS_ApplyChanges($Iid);
        ob_end_clean();
    }

    private function GetTimerInterval(int $Iid): int
    {
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $Method = new ReflectionMethod($Intf, 'GetTimerInterval');
        return $Method->invoke($Intf, 'Update');
    }
}
