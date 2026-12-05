<?php

namespace App\Filament;

class WorkspacePanelIcons
{
    public const MAP = [
        'admin' => 'heroicon-o-squares-2x2',
        'maintenance' => 'heroicon-o-wrench-screwdriver',
        'automation' => 'heroicon-o-envelope',
        'hr' => 'heroicon-o-user-group',
    ];

    public static function forPanel(string $panelId): string
    {
        return self::MAP[$panelId] ?? 'heroicon-o-square-2-stack';
    }
}
