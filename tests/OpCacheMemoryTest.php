<?php

declare(strict_types=1);

include_once __DIR__ . '/../libs/OpCacheMemory.php';

use OpCacheModule\OpCacheMemory;
use PHPUnit\Framework\TestCase;

/**
 * Prüft die Berechnung der OpCache-Übersicht.
 * Die Werte stammen aus Symcon 9.1 (PHP 8.5.12, Windows) vom 2026-11-25.
 */
class OpCacheMemoryTest extends TestCase
{
    public function testTotalMemoryFromDirective(): void
    {
        $Config = ['directives' => ['opcache.memory_consumption' => 134217728]];
        $this->assertSame(134217728, OpCacheMemory::GetTotalMemory($Config, '64'));
    }

    public function testTotalMemoryFromIniWhenDirectiveIsZero(): void
    {
        $Config = ['directives' => ['opcache.memory_consumption' => 0]];
        $this->assertSame(134217728, OpCacheMemory::GetTotalMemory($Config, '128'));
        $this->assertSame(134217728, OpCacheMemory::GetTotalMemory($Config, '128M'));
        $this->assertSame(1073741824, OpCacheMemory::GetTotalMemory($Config, '1G'));
    }

    public function testTotalMemoryUnknown(): void
    {
        $Config = ['directives' => ['opcache.memory_consumption' => 0]];
        $this->assertSame(0, OpCacheMemory::GetTotalMemory($Config, false));
        $this->assertSame(0, OpCacheMemory::GetTotalMemory($Config, ''));
        $this->assertSame(0, OpCacheMemory::GetTotalMemory([], 'abc'));
    }

    public function testOverviewWithLiveValues(): void
    {
        $Config = ['directives' => ['opcache.memory_consumption' => 0]];
        $Overview = OpCacheMemory::GetOverview($this->GetLiveStatus(), $Config, '128');

        $Total = 134217728;
        $Free = 109128752;
        $Wasted = 47208;
        $Used = $Total - $Free - $Wasted;

        $this->assertEqualsWithDelta(128.0, $Overview['total_memory'], 0.0001);
        $this->assertEqualsWithDelta($Used / 1048576, $Overview['used_memory'], 0.0001);
        $this->assertGreaterThan(0, $Overview['used_memory']);
        $this->assertEqualsWithDelta($Free / 1048576, $Overview['free_memory'], 0.0001);
        $this->assertEqualsWithDelta($Wasted / 1048576, $Overview['wasted_memory'], 0.0001);
        $this->assertEqualsWithDelta(100 * ($Used + $Wasted) / $Total, $Overview['used_memory_percentage'], 0.0001);
        $this->assertEqualsWithDelta(100 * $Free / $Total, $Overview['free_memory_percentage'], 0.0001);
        $this->assertEqualsWithDelta(100 * $Wasted / $Total, $Overview['current_wasted_percentage'], 0.0001);
        $this->assertTrue(is_finite($Overview['current_wasted_percentage']));
        $this->assertEqualsWithDelta(100.0, $Overview['used_memory_percentage'] + $Overview['free_memory_percentage'], 0.0001);

        foreach (OpCacheMemory::IgnoredStatisticKeys as $Key) {
            $this->assertArrayNotHasKey($Key, $Overview);
        }
        $this->assertSame(5821702, $Overview['hits']);
    }

    public function testOverviewWithoutTotalKeepsDependentValues(): void
    {
        $Config = ['directives' => ['opcache.memory_consumption' => 0]];
        $Overview = OpCacheMemory::GetOverview($this->GetLiveStatus(), $Config, false);
        foreach (OpCacheMemory::TotalDependentKeys as $Key) {
            $this->assertArrayNotHasKey($Key, $Overview);
        }
        $this->assertArrayHasKey('free_memory', $Overview);
        $this->assertArrayHasKey('wasted_memory', $Overview);
        $this->assertArrayHasKey('opcache_hit_rate', $Overview);
    }

    public function testOverviewWarningsAndUsage(): void
    {
        $Status = $this->GetLiveStatus();
        $Status['cache_full'] = true;
        $Status['restart_pending'] = false;
        $Status['opcache_statistics']['oom_restarts'] = 2;
        $Status['opcache_statistics']['hash_restarts'] = 1;
        $Status['interned_strings_usage'] = ['buffer_size' => 8388608, 'used_memory' => 4194304, 'free_memory' => 4194304, 'number_of_strings' => 100];
        $Overview = OpCacheMemory::GetOverview($Status, [], '128');
        $this->assertTrue($Overview['cache_full']);
        $this->assertFalse($Overview['restart_pending']);
        $this->assertSame(2, $Overview['oom_restarts']);
        $this->assertSame(1, $Overview['hash_restarts']);
        $this->assertEqualsWithDelta(100 * 672 / 16229, $Overview['keys_usage_percentage'], 0.0001);
        $this->assertEqualsWithDelta(50.0, $Overview['interned_strings_usage_percentage'], 0.0001);
    }

    public function testOverviewWithoutInternedStrings(): void
    {
        $Overview = OpCacheMemory::GetOverview($this->GetLiveStatus(), [], '128');
        $this->assertArrayNotHasKey('interned_strings_usage_percentage', $Overview);
        $this->assertFalse($Overview['cache_full']);
    }

    public function testDetailsWithLiveValues(): void
    {
        $Status = $this->GetLiveStatus();
        $Status['cache_full'] = false;
        $Status['restart_pending'] = true;
        $Status['interned_strings_usage'] = [
            'buffer_size'       => 8388608,
            'used_memory'       => 4346392,
            'free_memory'       => 4042216,
            'number_of_strings' => 40451
        ];
        $Status['jit'] = ['enabled' => false, 'on' => false, 'kind' => 0, 'opt_level' => 0, 'opt_flags' => 0, 'buffer_size' => 0, 'buffer_free' => 0];
        $Details = OpCacheMemory::GetDetails($Status);
        $this->assertFalse($Details['cache_full']);
        $this->assertTrue($Details['restart_pending']);
        $this->assertSame(0, $Details['oom_restarts']);
        $this->assertEqualsWithDelta(8.0, $Details['interned']['buffer_size'], 0.0001);
        $this->assertSame(40451, $Details['interned']['number_of_strings']);
        $this->assertFalse($Details['jit']['enabled']);
        $this->assertSame(0.0, (float) $Details['jit']['buffer_used']);
    }

    public function testDetailsWithoutOptionalSections(): void
    {
        $Details = OpCacheMemory::GetDetails(['opcache_statistics' => []]);
        $this->assertNull($Details['interned']);
        $this->assertNull($Details['jit']);
    }

    public function testUsedMemoryNeverNegative(): void
    {
        $Status = $this->GetLiveStatus();
        $Status['memory_usage']['free_memory'] = 200 * 1048576;
        $Overview = OpCacheMemory::GetOverview($Status, [], '128');
        $this->assertSame(0.0, (float) $Overview['used_memory']);
    }
    /** Live-Werte: Directive 0, daraus von PHP falsch berechnetes used_memory und INF. */
    private function GetLiveStatus(): array
    {
        return [
            'memory_usage' => [
                'used_memory'               => -109175960,
                'free_memory'               => 109128752,
                'wasted_memory'             => 47208,
                'current_wasted_percentage' => INF
            ],
            'opcache_statistics' => [
                'num_cached_scripts'   => 306,
                'num_cached_keys'      => 672,
                'max_cached_keys'      => 16229,
                'hits'                 => 5821702,
                'start_time'           => 1795531793,
                'last_restart_time'    => 0,
                'oom_restarts'         => 0,
                'hash_restarts'        => 0,
                'manual_restarts'      => 0,
                'misses'               => 638669,
                'blacklist_misses'     => 0,
                'blacklist_miss_ratio' => 0,
                'opcache_hit_rate'     => 90.11405072557
            ]
        ];
    }
}
