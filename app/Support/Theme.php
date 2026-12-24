<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Theme service — single source of truth for the app-wide palette.
 * Colors are stored in DB (settings group "theme") and editable from the
 * admin panel; every layout injects them as CSS variables.
 */
class Theme
{
    public const PRESETS = [
        // v0.51.0 — the Mallona brand preset is the default and now carries
        // the EXACT palette the owner approved (image message: «یک پالت رنگ
        // برات میفرستم و این هم جزو پالت های رنگی اضافه کن و پیشفرض قرار بده»)
        // — primary #6D28D9 with the 4-stop brand gradient
        // #6D28D9 → #C026D3 → #E83EAA → #FF873D (see GRADIENTS).
        'mallona' => ['label' => 'بنفش مالونا (پیش‌فرض)', 'hex' => '#6D28D9', 'hint' => 'پالت برند مالونا — بنفش، ارغوانی، صورتی و نارنجی', 'gradient' => 'from-violet-700 via-fuchsia-600 to-pink-500'],
        'instagram' => ['label' => 'گرادیان اینستاگرامی', 'hex' => '#D62976', 'hint' => 'فوشیا → صورتی → نارنجی', 'gradient' => 'from-fuchsia-600 via-pink-500 to-orange-500'],
        'sapphire' => ['label' => 'آبی سافایر', 'hex' => '#2563EB', 'hint' => 'رنگ کلاسیک سامانه — آبی سوهان‌مدن', 'gradient' => 'from-blue-500 to-blue-700'],
        'royal-purple' => ['label' => 'بنفش سلطنتی', 'hex' => '#7C3AED', 'hint' => 'نشیب مدرن و لاکچری', 'gradient' => 'from-purple-500 to-purple-800'],
        'emerald' => ['label' => 'زمرد', 'hex' => '#059669', 'hint' => 'سبز رشد و اعتماد', 'gradient' => 'from-emerald-500 to-emerald-700'],
        'pacific' => ['label' => 'اقیانوس آرام', 'hex' => '#0891B2', 'hint' => 'فیروزه‌ای عمیق و آرامش‌بخش', 'gradient' => 'from-cyan-500 to-teal-700'],
        'night-indigo' => ['label' => 'نیلی شب', 'hex' => '#4F46E5', 'hint' => 'نیلی عمیق و رسمی', 'gradient' => 'from-indigo-500 to-indigo-800'],
        'fiery-sunset' => ['label' => 'غروب آتشین', 'hex' => '#EA580C', 'hint' => 'نارنجی پویا و پرانرژی', 'gradient' => 'from-orange-500 to-red-600'],
        'warm-amber' => ['label' => 'کهربای گرم', 'hex' => '#D97706', 'hint' => 'طلوع گنگ کرم و صمیمی', 'gradient' => 'from-amber-500 to-amber-700'],
        'crimson' => ['label' => 'سرخ گنگون', 'hex' => '#DC2626', 'hint' => 'قرمز قدرتمند و برجسته', 'gradient' => 'from-red-500 to-rose-700'],
        'coral' => ['label' => 'مرجانی', 'hex' => '#F43F5E', 'hint' => 'سرخی ملایم و شاد', 'gradient' => 'from-rose-400 to-rose-600'],
        'magenta' => ['label' => 'ارغوانی تون', 'hex' => '#D946EF', 'hint' => 'سرخابی ماندگار و خلاق', 'gradient' => 'from-fuchsia-500 to-fuchsia-700'],
        'jasper-teal' => ['label' => 'فیروزه خیزر', 'hex' => '#0D9488', 'hint' => 'ترکیبی از سبز و آبی و شادی‌بخش', 'gradient' => 'from-teal-500 to-teal-700'],
    ];

    /**
     * Multi-stop brand gradients per preset (CSS color stops). Presets not
     * listed here fall back to a two-stop gradient built from their own
     * shade scale (500 → 700) so every preset still gets a lively brand
     * gradient on primary surfaces.
     */
    public const GRADIENTS = [
        // v0.51.0 — the owner-approved 4-stop brand gradient from the palette
        // sheet (بنش اصلی → صورتی برند → نارنجی): every solid primary surface
        // (buttons/chips/badges) sweeps violet → fuchsia → pink → orange.
        'mallona' => ['#6D28D9', '#C026D3', '#E83EAA', '#FF873D'],
        'instagram' => ['#C026D3', '#EC4899', '#F97316'], // fuchsia → pink → orange
    ];

    /**
     * v0.51.0 — fixed brand support colors of the approved Mallona palette
     * sheet (rendered as CSS variables for every layout/section to use).
     * These are FLAT brand constants — they do not shift with warmth so the
     * approved sheet stays pixel-true.
     */
    public const BRAND = [
        'primary' => '#6D28D9', // بنفش اصلی
        'fuchsia' => '#A21CAF', // ارغوانی
        'pink' => '#E83EAA',    // صورتی برند
        'orange' => '#FF873D',  // نارنجی
        'dark' => '#10091C',    // مشکی بنفش (پس‌زمینهٔ تیره)
        'light' => '#F8F6FC',   // سفید متمایل به یاسی (پس‌زمینهٔ روشن)
    ];

    public const DEFAULTS = [
        'theme.preset' => 'mallona',
        'theme.primary' => '#6D28D9',
        'theme.default_mode' => 'light',
        'theme.app_name' => 'Mallona',
    ];

    /**
     * Per-request memo of resolve(). The theme-vars partial (cssVariables +
     * modeScript) triggers several resolve() calls per page, each previously
     * re-reading settings; one resolved snapshot per process is enough —
     * theme changes take effect on the next request.
     */
    protected static ?array $resolved = null;

    /** Resolve effective theme values (DB overrides defaults). */
    public static function resolve(): array
    {
        if (self::$resolved !== null) {
            return self::$resolved;
        }

        $primary = Setting::get('theme.primary', self::DEFAULTS['theme.primary']);
        $preset = Setting::get('theme.preset', self::DEFAULTS['theme.preset']);
        $warmth = (int) Setting::get('theme.warmth', 0);

        // warmth only applies to named presets
        if ($preset === 'custom') {
            $warmth = 0;
        } elseif (($hex = self::PRESETS[$preset]['hex'] ?? null)) {
            // keep preset only while the stored primary still matches the
            // preset hex (warmth-shifted when warmth is active)
            $expected = $warmth !== 0 ? Color::shiftHue($hex, $warmth) : $hex;

            if (strcasecmp($expected, $primary) !== 0) {
                $preset = 'custom';
                $warmth = 0;
            }
        } else {
            $warmth = 0;
        }

        return self::$resolved = [
            'primary' => Color::normalize($primary ?: self::DEFAULTS['theme.primary']),
            'preset' => $preset,
            'warmth' => $warmth,
            'default_mode' => Setting::get('theme.default_mode', self::DEFAULTS['theme.default_mode']),
            'app_name' => Setting::get('theme.app_name', self::DEFAULTS['theme.app_name']),
        ];
    }

    public static function shades(): array
    {
        return Color::shades(self::resolve()['primary']);
    }

    /** Multi-stop brand gradient for the resolved preset (CSS linear-gradient). */
    public static function gradient(): string
    {
        $preset = self::resolve()['preset'];
        $stops = self::GRADIENTS[$preset] ?? null;

        if (! $stops) {
            $shades = self::shades();
            $stops = [$shades[500], $shades[700]];
        }

        return 'linear-gradient(135deg, '.implode(', ', $stops).')';
    }

    /** Build the ":root" CSS variable block content. */
    public static function cssVariables(): string
    {
        $shades = self::shades();
        $primary = self::resolve()['primary'];
        $lines = [];

        $lines[] = '--ip-primary: '.$primary.';';
        $lines[] = '--ip-on-primary: '.Color::onColor($primary).';';
        $lines[] = '--ip-gradient: '.self::gradient().';';

        // v0.51.0 — approved brand support colors (flat, warmth-independent)
        foreach (self::BRAND as $brandKey => $brandHex) {
            $lines[] = "--ip-brand-{$brandKey}: {$brandHex};";
        }

        foreach ($shades as $step => $hex) {
            $lines[] = "--ip-primary-{$step}: {$hex};";
        }

        return implode(' ', $lines);
    }

    /** Inline pre-paint script: applies dark class before first render (no flash). */
    public static function modeScript(): string
    {
        $default = self::resolve()['default_mode'] === 'dark' ? 'dark' : 'light';

        return "(function(){try{var m=localStorage.getItem('ip-mode')||'{$default}';if(m==='dark'){document.documentElement.classList.add('dark');}}catch(e){}})();";
    }
}
