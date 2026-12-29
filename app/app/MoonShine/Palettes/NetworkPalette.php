<?php

namespace App\MoonShine\Palettes;

use MoonShine\Contracts\ColorManager\PaletteContract;

/** Saytdagi yorug' va tungi ranglarga mos palitra (resources/css/app.css). */
final class NetworkPalette implements PaletteContract
{
    public function getDescription(): string
    {
        return 'AI Kurs';
    }

    public function getColors(): array
    {
        return [
            'body' => '0.976 0.011 270',
            'primary' => '0.507 0.231 265',
            'primary-text' => '1 0 0',
            'secondary' => '0.946 0.025 269',
            'secondary-text' => '0.227 0.065 265',
            'base' => [
                'text' => '0.227 0.065 265',
                'stroke' => '0.47 0.06 266 / 25%',
                'default' => '1 0 0',
                50 => '0.98 0.007 262',
                100 => '0.964 0.017 268',
                200 => '0.934 0.031 268',
                300 => '0.864 0.054 268',
                400 => '0.80 0.06 266',
                500 => '0.70 0.11 266',
                600 => '0.60 0.17 266',
                700 => '0.507 0.231 265',
                800 => '0.42 0.19 265',
                900 => '0.32 0.13 265',
            ],
            'success' => '0.55 0.12 165',
            'success-text' => '0.40 0.09 168',
            'warning' => '0.77 0.15 70',
            'warning-text' => '0.44 0.10 64',
            'error' => '0.56 0.20 10',
            'error-text' => '0.45 0.17 7',
            'info' => '0.507 0.231 265',
            'info-text' => '0.40 0.18 265',
        ];
    }

    public function getDarkColors(): array
    {
        return [
            'body' => '0.158 0.055 267',
            'primary' => '0.559 0.224 266',
            'primary-text' => '1 0 0',
            'secondary' => '0.297 0.125 266',
            'secondary-text' => '0.95 0.024 270',
            'base' => [
                'text' => '0.95 0.024 270',
                'stroke' => '0.618 0.151 266 / 35%',
                'default' => '0.225 0.090 266',
                50 => '0.246 0.101 266',
                100 => '0.270 0.112 266',
                200 => '0.297 0.125 266',
                300 => '0.339 0.143 266',
                400 => '0.42 0.10 268',
                500 => '0.50 0.15 267',
                600 => '0.56 0.20 266',
                700 => '0.62 0.19 266',
                800 => '0.70 0.15 266',
                900 => '0.78 0.11 266',
            ],
            'success' => '0.62 0.13 165',
            'success-text' => '0.85 0.12 167',
            'warning' => '0.80 0.14 74',
            'warning-text' => '0.88 0.11 78',
            'error' => '0.62 0.20 8',
            'error-text' => '0.82 0.12 2',
            'info' => '0.60 0.20 266',
            'info-text' => '0.82 0.09 266',
        ];
    }
}
