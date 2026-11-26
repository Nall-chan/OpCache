<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use OpCacheModule\Hook;
use PHPUnit\Framework\TestCase;

/**
 * Instanz-Tests der OpCacheInfoSite mit den Symcon-Stubs.
 */
class OpCacheInfoSiteTest extends TestCase
{
    private const ModuleID = '{08F40577-65FA-4F52-8C04-1F4AFCBB1723}';

    public function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/stubs/CoreStubs/library.json');
        parent::setUp();
    }

    public function testCreate(): void
    {
        $Iid = IPS_CreateInstance(self::ModuleID);
        $this->assertSame(Hook::DefaultSubModule, IPS_GetProperty($Iid, 'SubmodulePath'));
        $this->assertSame(IS_ACTIVE, IPS_GetInstance($Iid)['InstanceStatus']);
    }

    public function testSubModulesExist(): void
    {
        $this->assertContains(Hook::DefaultSubModule, Hook::SubModules);
        foreach (Hook::SubModules as $Path) {
            $this->assertFileExists(__DIR__ . '/../libs/' . $Path, 'Submodule missing or renamed: ' . $Path);
        }
    }

    public function testFormOptionsMatchSubModules(): void
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/../OpCacheInfoSite/form.json'), true);
        $Options = [];
        foreach ($Form['elements'] as $Element) {
            if (($Element['name'] ?? '') === 'SubmodulePath') {
                $Options = array_column($Element['options'], 'value');
            }
        }
        $this->assertEqualsCanonicalizing(Hook::SubModules, $Options);
    }
}
