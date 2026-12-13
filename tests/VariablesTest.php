<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/ConstantStubs.php';
include_once __DIR__ . '/../libs/OpCacheConstants.php';

use OpCacheModule\Variables;
use PHPUnit\Framework\TestCase;

/**
 * Prüft die Definitionen der Statusvariablen gegen die Parameter der Darstellungen
 * (tests/presentations.json, gelesen per IPS_GetPresentation aus Symcon 9.1) und die Übersetzungen.
 */
class VariablesTest extends TestCase
{
    public function testPresentationParameters(): void
    {
        $Presentations = json_decode(file_get_contents(__DIR__ . '/presentations.json'), true);
        foreach (Variables::List as $Ident => $Definition) {
            $Presentation = $Definition[Variables::Presentation];
            if (!is_array($Presentation)) {
                continue;
            }
            $Guid = $Presentation['PRESENTATION'];
            $this->assertArrayHasKey($Guid, $Presentations, $Ident . ': unknown presentation');
            $Allowed = $Presentations[$Guid]['common'];
            $AllowedOptions = [];
            foreach ($Presentations[$Guid]['groups'] as $Group) {
                if (in_array($Definition[Variables::Type], $Group['variableType'], true)) {
                    $Allowed = array_merge($Allowed, $Group['parameters']);
                    $AllowedOptions = $Group['optionParameters'] ?? [];
                    break;
                }
            }
            foreach (array_keys($Presentation) as $Parameter) {
                if ($Parameter === 'PRESENTATION') {
                    continue;
                }
                $this->assertContains($Parameter, $Allowed, $Ident . ': parameter ' . $Parameter . ' not valid');
            }
            // Parameter der Einträge in OPTIONS (Wertanzeige: ColorActive/ColorValue, nicht Color)
            foreach ($Presentation['OPTIONS'] ?? [] as $Option) {
                foreach (array_keys($Option) as $Parameter) {
                    $this->assertContains($Parameter, $AllowedOptions, $Ident . ': option parameter ' . $Parameter . ' not valid');
                }
                $this->assertSame(gettype($Option['Value']), $Definition[Variables::Type] === VARIABLETYPE_BOOLEAN ? 'boolean' : gettype($Option['Value']), $Ident);
            }
        }
    }

    public function testOptionCaptionsAreTranslated(): void
    {
        $Locale = json_decode(file_get_contents(__DIR__ . '/../OpCacheModule/locale.json'), true)['translations']['de'];
        foreach (Variables::List as $Ident => $Definition) {
            $Presentation = $Definition[Variables::Presentation];
            foreach (is_array($Presentation) ? ($Presentation['OPTIONS'] ?? []) : [] as $Option) {
                $this->assertArrayHasKey($Option['Caption'], $Locale, $Ident . ': caption not translated');
            }
        }
    }

    public function testEncodePresentationEncodesOptions(): void
    {
        $Result = Variables::EncodePresentation(Variables::PresentationWarning);
        $this->assertIsString($Result['OPTIONS']);
        $this->assertSame(Variables::PresentationWarning['OPTIONS'], json_decode($Result['OPTIONS'], true));
        $this->assertSame(Variables::PresentationMB, Variables::EncodePresentation(Variables::PresentationMB));
        $this->assertSame('~UnixTimestamp', Variables::EncodePresentation('~UnixTimestamp'));
    }

    public function testTileTextsAreTranslated(): void
    {
        $Locale = json_decode(file_get_contents(__DIR__ . '/../OpCacheModule/locale.json'), true)['translations']['de'];
        foreach (\OpCacheModule\Tile::TextKeys as $Text) {
            $this->assertArrayHasKey($Text, $Locale, 'Tile text not translated: ' . $Text);
        }
        // Jeder Text des Kachel-Skripts (T('…'), badge('…')) muss in Tile::TextKeys stehen
        preg_match_all("/(?:\\bT|\\bbadge)\\('([^']+)'[,)]/", file_get_contents(__DIR__ . '/../OpCacheModule/tile.js'), $Matches);
        foreach (array_unique($Matches[1]) as $Text) {
            $this->assertContains($Text, \OpCacheModule\Tile::TextKeys, 'Tile text missing in Tile::TextKeys: ' . $Text);
        }
    }

    public function testNamesAreTranslatedAndUnique(): void
    {
        $Locale = json_decode(file_get_contents(__DIR__ . '/../OpCacheModule/locale.json'), true)['translations']['de'];
        $Names = [];
        foreach (Variables::List as $Ident => $Definition) {
            $Name = $Definition[Variables::Name];
            $this->assertArrayHasKey($Name, $Locale, $Ident . ': name not translated');
            $Names[] = $Locale[$Name];
        }
        $this->assertSame(count($Names), count(array_unique($Names)), 'names are not unique');
    }
}
