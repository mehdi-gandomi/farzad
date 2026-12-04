<?php

namespace App\Filament;

/**
 * Shared Farzad Tile brand palette, mirrored from farzad-omega.vercel.app.
 */
final class FarzadTheme
{
    /**
     * @return array<string, array<int, string>>
     */
    public static function colors(): array
    {
        return [
            'primary' => [
                50 => '#fff1f2',
                100 => '#ffe4e6',
                200 => '#fecdd3',
                300 => '#fda4af',
                400 => '#fb7185',
                500 => '#ec344e',
                600 => '#ec344e',
                700 => '#c9263d',
                800 => '#be123c',
                900 => '#9f1239',
                950 => '#881337',
            ],
            'danger' => [
                50 => '#fff1f2',
                100 => '#ffe4e6',
                200 => '#fecdd3',
                300 => '#fda4af',
                400 => '#fb7185',
                500 => '#f43f5e',
                600 => '#e11d48',
                700 => '#be123c',
                800 => '#9f1239',
                900 => '#881337',
                950 => '#4c0519',
            ],
            'success' => [
                50 => '#f0fdf4',
                100 => '#dcfce7',
                200 => '#bbf7d0',
                300 => '#86efac',
                400 => '#4ade80',
                500 => '#22c55e',
                600 => '#16a34a',
                700 => '#15803d',
                800 => '#166534',
                900 => '#14532d',
                950 => '#052e16',
            ],
            'warning' => [
                50 => '#fffbeb',
                100 => '#fef3c7',
                200 => '#fde68a',
                300 => '#fcd34d',
                400 => '#fbbf24',
                500 => '#f59e0b',
                600 => '#d97706',
                700 => '#b45309',
                800 => '#92400e',
                900 => '#78350f',
                950 => '#451a03',
            ],
            'info' => [
                50 => '#eff6ff',
                100 => '#dbeafe',
                200 => '#bfdbfe',
                300 => '#93c5fd',
                400 => '#60a5fa',
                500 => '#3b82f6',
                600 => '#1d4ed8',
                700 => '#1e40af',
                800 => '#1e3a8a',
                900 => '#172554',
                950 => '#0f172a',
            ],
            'gray' => [
                50 => '#faf8f5',
                100 => '#f7f5f1',
                200 => '#e5dfd5',
                300 => '#d1c6b5',
                400 => '#928b80',
                500 => '#68645f',
                600 => '#4a4742',
                700 => '#3a3733',
                800 => '#2a2a2a',
                900 => '#1c1c1c',
                950 => '#151515',
            ],
        ];
    }
}
