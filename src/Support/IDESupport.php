<?php

namespace RequestAtlas\Support;

class IDESupport
{
    /**
     * Get all available IDE links for a path.
     */
    public static function getAvailableLinks(string $path, ?int $line = null): array
    {
        return [
            ['label' => 'VS Code', 'href' => "vscode://file/{$path}" . ($line ? ":{$line}" : '')],
            ['label' => 'Cursor', 'href' => "cursor://file/{$path}" . ($line ? ":{$line}" : '')],
            ['label' => 'Trae', 'href' => "trae://file/{$path}" . ($line ? ":{$line}" : '')],
            ['label' => 'PhpStorm', 'href' => "phpstorm://open?file={$path}" . ($line ? "&line={$line}" : '')],
            ['label' => 'Antigravity', 'href' => "antigravity://open?file={$path}" . ($line ? "&line={$line}" : '')],
        ];
    }
}