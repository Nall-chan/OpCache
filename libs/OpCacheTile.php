<?php

declare(strict_types=1);
/**
 * @addtogroup opcache
 * @{
 *
 * @file          OpCacheTile.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.12
 */

namespace OpCacheModule;

/**
 * Instanz-Kachel für die Kachel-Visualisierung (HTML-SDK).
 *
 * Gerüst `tile.html`, Stil `tile.css` und Skript `tile.js` liegen im Ordner des Moduls.
 * Die Kachel erhält ihre Daten beim Aufbau eingebettet, zeichnet in der Visu aber erst nach der Antwort
 * auf ihre Anfrage `Tile::Reload` (PushTile), damit jede Anzeige auf demselben Weg entsteht.
 */
trait OpCacheTile
{
    /**
     * Flags für JSON, das in eine Script-Umgebung der Kachel eingebettet wird.
     */
    private static int $TileJsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    /**
     * Interne Funktion des SDK.
     * Liefert die Kachel mit den aktuellen Daten.
     */
    public function GetVisualizationTile(): string
    {
        $Config = [
            'instance' => $this->InstanceID,
            'texts'    => $this->GetTileTexts(),
            'data'     => $this->GetTileData()
        ];
        $Dir = dirname((new \ReflectionClass($this))->getFileName()) . '/';
        return strtr((string) file_get_contents($Dir . 'tile.html'), [
            '/*CONFIG*/null' => json_encode($Config, self::$TileJsonFlags),
            '/*STYLE*/'      => (string) file_get_contents($Dir . 'tile.css'),
            '/*SCRIPT*/'     => (string) file_get_contents($Dir . 'tile.js')
        ]);
    }

    /**
     * Daten des Moduls für die Kachel.
     *
     * @return array
     */
    abstract protected function GetTileData(): array;

    /**
     * Meldet die Instanz als Kachel an (normal und maximiert). Ob die Kachel oder die Liste der Variablen erscheint,
     * stellt der Nutzer in der Visualisierung ein.
     */
    protected function RegisterTile(): void
    {
        // Die maximierte HTML-Kachel gibt es erst ab Symcon 9.1, erkennbar an der Kernel-Konstante.
        $this->SetVisualizationType(defined('INSTANCE_VISUALIZATION_TYPE_HTML_FULLSCREEN') ? Tile::VisualizationTypeHTMLFullscreen : Tile::VisualizationTypeHTML);
    }

    /**
     * Sendet Daten an die Kachel.
     *
     * @param array|null $Data Daten der Kachel, null = per GetTileData() neu ermitteln.
     */
    protected function PushTile(?array $Data = null): void
    {
        $this->UpdateVisualizationValue(json_encode(['type' => 'state', 'data' => $Data ?? $this->GetTileData()], self::$TileJsonFlags));
    }

    /**
     * Farben der Werte laut Darstellung der Statusvariablen. Sie gehen in der Kachel vor den Zustandsfarben.
     *
     * @param array $Values Ident => angezeigter Wert
     *
     * @return array<string, int> Ident => Farbe (RGB), nur Werte mit Farbe.
     */
    private function GetTileColors(array $Values): array
    {
        $Colors = [];
        foreach (Tile::ColorIdents as $Ident) {
            $VariableID = @$this->GetIDForIdent($Ident);
            if (!$VariableID || !isset($Values[$Ident])) {
                continue;
            }
            $Color = TileColor::FromPresentation(IPS_GetVariablePresentation($VariableID), $Values[$Ident]);
            if ($Color >= 0) {
                $Colors[$Ident] = $Color;
            }
        }
        return $Colors;
    }

    /**
     * Übersetzte Texte der Kachel (Rückfall, wenn translate() der Visu fehlt).
     *
     * @return string[] Englischer Text => übersetzter Text.
     */
    private function GetTileTexts(): array
    {
        $Texts = [];
        foreach (Tile::TextKeys as $Text) {
            $Texts[$Text] = $this->Translate($Text);
        }
        return $Texts;
    }
}

/* @} */
