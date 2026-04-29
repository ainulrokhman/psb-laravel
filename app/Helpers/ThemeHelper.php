<?php

namespace App\Helpers;

use App\Models\Settings;

class ThemeHelper
{
    /**
     * Get all theme settings
     */
    public static function getThemeSettings()
    {
        return [
            'sidebar_bg' => Settings::get('sidebar_bg', '#2C3E50'),
        ];
    }

    /**
     * Generate dynamic CSS for theme colors
     */
    public static function generateThemeCSS()
    {
        $themeSettings = self::getThemeSettings();

        $css = "
        :root {
            --app-sidebar-bg: {$themeSettings['sidebar_bg']};
        }
        
        .app-sidebar {
            background-color: var(--app-sidebar-bg) !important;
        }
        ";

        return $css;
    }

    /**
     * Darken a color by a percentage
     */
    public static function darkenColor($hex, $percent)
    {
        $hex = str_replace('#', '', $hex);
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        $r = max(0, min(255, $r - ($r * $percent / 100)));
        $g = max(0, min(255, $g - ($g * $percent / 100)));
        $b = max(0, min(255, $b - ($b * $percent / 100)));

        return '#' . str_pad(dechex($r), 2, '0', STR_PAD_LEFT) .
            str_pad(dechex($g), 2, '0', STR_PAD_LEFT) .
            str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Lighten a color by a percentage
     */
    public static function lightenColor($hex, $percent)
    {
        $hex = str_replace('#', '', $hex);
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        $r = min(255, $r + ((255 - $r) * $percent / 100));
        $g = min(255, $g + ((255 - $g) * $percent / 100));
        $b = min(255, $b + ((255 - $b) * $percent / 100));

        return '#' . str_pad(dechex($r), 2, '0', STR_PAD_LEFT) .
            str_pad(dechex($g), 2, '0', STR_PAD_LEFT) .
            str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Get sidebar background color
     */
    public static function getSidebarBackground()
    {
        return Settings::get('sidebar_bg', '#2C3E50');
    }

    /**
     * Validate color format
     */
    public static function isValidColor($color)
    {
        return preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $color);
    }

    /**
     * Get contrast color (black or white) for given background
     */
    public static function getContrastColor($hex)
    {
        $hex = str_replace('#', '', $hex);
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        $brightness = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;

        return $brightness > 128 ? '#000000' : '#FFFFFF';
    }
}
