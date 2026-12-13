<?php

declare(strict_types=1);

include_once __DIR__ . '/../libs/OpCacheTileColor.php';

use OpCacheModule\TileColor;
use PHPUnit\Framework\TestCase;

/**
 * Prüft die Design-Regeln der Kachel (Farben nur aus der Visu bzw. Zustandsfarben im :root)
 * und die Farbe eines Wertes laut Darstellung.
 */
class TileDesignTest extends TestCase
{
    public function testColorFromOptions(): void
    {
        $Options = [
            ['Value' => false, 'ColorActive' => true, 'ColorValue' => 0x19D400],
            ['Value' => true, 'ColorActive' => true, 'ColorValue' => 0xF55343]
        ];
        $this->assertSame(0xF55343, TileColor::FromPresentation(['COLOR' => -1, 'OPTIONS' => json_encode($Options)], true));
        $this->assertSame(0x19D400, TileColor::FromPresentation(['COLOR' => -1, 'OPTIONS' => $Options], false));
        $Options[1]['ColorActive'] = false;
        $this->assertSame(-1, TileColor::FromPresentation(['COLOR' => -1, 'OPTIONS' => $Options], true));
    }

    public function testColorFromIntervals(): void
    {
        $Presentation = [
            'COLOR'            => 0x112233,
            'INTERVALS_ACTIVE' => true,
            'INTERVALS'        => json_encode([['IntervalMinValue' => 0, 'IntervalMaxValue' => 50, 'ColorActive' => true, 'ColorValue' => 0xFF0000]])
        ];
        $this->assertSame(0xFF0000, TileColor::FromPresentation($Presentation, 12.5));
        $this->assertSame(0x112233, TileColor::FromPresentation($Presentation, 80.0));
        $Presentation['INTERVALS_ACTIVE'] = false;
        $this->assertSame(0x112233, TileColor::FromPresentation($Presentation, 12.5));
    }

    public function testNoColor(): void
    {
        $this->assertSame(-1, TileColor::FromPresentation([], 1.0));
        $this->assertSame(-1, TileColor::FromPresentation(['OPTIONS' => 'invalid', 'INTERVALS_ACTIVE' => true, 'INTERVALS' => '[]'], 1.0));
    }

    /**
     * Die Stubs definieren alle Kernel-Konstanten, ein direkter Zugriff fällt sonst erst auf älteren Symcon-Versionen auf.
     */
    public function testVisualizationConstantsOnlyInDefined(): void
    {
        foreach (array_merge(glob(__DIR__ . '/../libs/*.php'), glob(__DIR__ . '/../*/module.php')) as $File) {
            $Code = '';
            foreach (token_get_all(file_get_contents($File)) as $Token) {
                if (is_array($Token) && in_array($Token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                    continue;
                }
                $Code .= is_array($Token) ? $Token[1] : $Token;
            }
            $Code = preg_replace("/\\\\?\\bdefined\\('INSTANCE_VISUALIZATION_TYPE_\\w+'\\)/", '', $Code);
            $this->assertStringNotContainsString('INSTANCE_VISUALIZATION_TYPE_', $Code, basename($File));
            $this->assertDoesNotMatchRegularExpression('/\\bdefine\\(/', $Code, basename($File));
        }
    }

    public function testFixedColorsOnlyInRoot(): void
    {
        $Css = preg_replace('/\/\*.*?\*\//s', '', file_get_contents(__DIR__ . '/../OpCacheModule/tile.css'));
        $Rules = preg_replace('/:root\s*\{.*?\}/s', '', $Css, 1, $Count);
        $this->assertSame(1, $Count);
        $this->assertDoesNotMatchRegularExpression('/#[0-9a-f]{3,8}\b|\brgba?\(/i', $Rules);
        // Akzentfarbe nur für Bedienung, die Kachel hat keine Bedienelemente
        $this->assertStringNotContainsString('var(--accent)', $Rules);
        // color-scheme am Dokument macht das iframe im dunklen Design deckend
        $this->assertStringNotContainsString('color-scheme', $Css);
    }
}
