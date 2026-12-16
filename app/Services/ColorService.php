<?php

namespace App\Services;

/**
 * Palet warna projek: semua hex datang dari config, bukan dari input pengguna.
 */
class ColorService
{
    public static function hex(array|string|null $color, string $fallback = '#c8102e'): string
    {
        $value = is_array($color) ? ($color['hex'] ?? $color['bg'] ?? null) : $color;
        $value = is_string($value) ? strtolower(trim($value)) : '';

        return self::isValidHex($value) ? $value : strtolower($fallback);
    }

    /**
     * Teks putih atau gelap mengikut kecerahan (luminance) hex latar.
     */
    public static function textHex(string $hex): string
    {
        $hex = ltrim(self::hex($hex, '#ffffff'), '#');
        if (strlen($hex) === 3) {
            $hex = implode('', array_map(fn (string $c): string => $c.$c, str_split($hex)));
        }
        if (! self::isValidHex('#'.$hex)) {
            return '#ffffff';
        }

        $channel = static function (int $value): float {
            $value /= 255;
            return $value <= 0.03928 ? $value / 12.92 : pow(($value + 0.055) / 1.055, 2.4);
        };

        $luminance = (0.2126 * $channel(hexdec(substr($hex, 0, 2))))
            + (0.7152 * $channel(hexdec(substr($hex, 2, 2))))
            + (0.0722 * $channel(hexdec(substr($hex, 4, 2))));

        return $luminance > 0.25 ? '#1f2937' : '#ffffff';
    }

    /**
     * Pastikan borang sentiasa ada kunci warna yang sah dalam config.
     */
    public static function selected(?string $selected, array $colors): string
    {
        if ($selected !== null && array_key_exists($selected, $colors)) {
            return $selected;
        }

        return (string) (array_key_first($colors) ?? '');
    }

    private static function isValidHex(string $value): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/i', $value);
    }
}
