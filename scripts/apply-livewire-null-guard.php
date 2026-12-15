#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * scripts/apply-livewire-null-guard.php
 * ------------------------------------------------------------------
 * Vendor patch guard (insta-shop v0.46.0).
 *
 * Root-fix for the "Cannot assign null to property ...::$txFrom of type
 * string" 500-class: the patch adds null→zero-value coercion for
 * non-nullable builtin typed reactive props inside Livewire's
 * SupportReactiveProps hook (getPassedInProp + coerceNullToDeclaredType
 * with a `static $declaredTypeCache`).
 *
 * The patch is applied to a GIT-TRACKED vendor file, so any future
 * `composer install` / `composer update` re-vendors the package and
 * SILENTLY DROPS the patch. This script is hooked into composer's
 * post-autoload-dump (see composer.json) to detect that and re-apply.
 *
 * Standalone CLI — plain file ops, NO Laravel bootstrap needed.
 * Runs after every composer install/update/dump-autoload.
 *
 * Exit codes: 0 = OK (applied / already applied / package not installed)
 *             1 = ERROR (anchor mismatch — upstream version changed)
 */
const TARGET_REL = 'vendor/livewire/livewire/src/Features/SupportReactiveProps/SupportReactiveProps.php';

/**
 * Unambiguous marker of the applied patch (unique to the patch — a full
 * `rg` over vendor/ matches only this file when the patch is present).
 */
const MARKER_CACHE_PROP = 'public static array $declaredTypeCache = [];';
const MARKER_COERCE_FN = 'coerceNullToDeclaredType';

/**
 * Versioned pristine→patched transformation: [search => replace] pairs.
 * The search strings are copied EXACTLY from the pristine upstream
 * file (livewire/livewire, tracked vendor commit 2df28b24). Each anchor
 * must exist exactly once, or we abort — a missing anchor means the
 * upstream file changed and a human must review.
 */
$patches = [
    [
        'search' => <<<'ANCHOR'
    static function getPassedInProp($id, $name) {
        $params = static::$pendingChildParams[$id] ?? [];

        return $params[$name] ?? null;
    }
ANCHOR,
        'replace' => <<<'PATCH'
    static function getPassedInProp($id, $name, $component = null) {
        $params = static::$pendingChildParams[$id] ?? [];

        $value = $params[$name] ?? null;

        return static::coerceNullToDeclaredType($component, $name, $value);
    }

    /**
     * ROOT HARDENING (insta-shop v0.46.0) — the "Cannot assign null to
     * property App\Livewire\..." 500-class.
     *
     * Reactive re-hydration resolves a missing parent param to NULL
     * (`$params[$name] ?? null`). Assigning that NULL to a property declared
     * as a NON-NULLABLE builtin type (`string`/`int`/`float`/`bool`) throws
     * a TypeError → HTTP 500, reported from seller/customer panels
     * («واریز به کیف پول» / «درخواست برداشت» modal re-hydration; v0.45.0
     * patched the 5 reported components to ?string — this makes the whole
     * BUG CLASS impossible at the source).
     *
     * When the incoming value is null and the target property declares a
     * non-nullable builtin type, coerce null to that type's zero-value
     * ('' / 0 / 0.0 / false). Nullable, object-typed and unknown props are
     * returned UNCHANGED — null is legal there, never coerced. Reflections
     * are cached per class@property in a static array (hydration is hot).
     */
    public static array $declaredTypeCache = [];

    protected static function coerceNullToDeclaredType($component, string $name, $value)
    {
        if ($value !== null || $component === null) {
            return $value;
        }

        $cacheKey = $component::class.'@'.$name;

        if (! array_key_exists($cacheKey, static::$declaredTypeCache)) {
            $type = null;

            try {
                $type = (new \ReflectionProperty($component, $name))->getType();
            } catch (\Throwable) {
                $type = null; // dynamic/virtual property — nothing to reflect
            }

            static::$declaredTypeCache[$cacheKey] = $type;
        }

        $type = static::$declaredTypeCache[$cacheKey];

        if ($type === null || $type->allowsNull()) {
            return $value; // no declared type, or null is legal — untouched
        }

        if ($type instanceof \ReflectionNamedType) {
            if (! $type->isBuiltin()) {
                return $value; // class-typed — no zero-value to coerce to
            }

            return match ($type->getName()) {
                'string' => '',
                'int' => 0,
                'float' => 0.0,
                'bool' => false,
                default => $value,
            };
        }

        if ($type instanceof \ReflectionUnionType) {
            $types = $type->getTypes();

            // coerce only all-builtin unions (string|int …) — pick the first
            // declared builtin's zero-value; anything object-typed bails out
            foreach ($types as $inner) {
                if (! $inner instanceof \ReflectionNamedType || ! $inner->isBuiltin()) {
                    return $value;
                }
            }

            return match ($types[0]->getName()) {
                'string' => '',
                'int' => 0,
                'float' => 0.0,
                'bool' => false,
                default => $value,
            };
        }

        return $value; // intersection types etc. — untouched
    }
PATCH,
    ],
];

/* ------------------------------------------------------------------ */

function status(string $en, string $fa): void
{
    echo "[livewire-null-guard] {$en}\n";
    echo "[livewire-null-guard] {$fa}\n";
}

function fail(string $en, string $fa): never
{
    status('ERROR: '.$en, 'خطا: '.$fa);
    exit(1);
}

$root = dirname(__DIR__);
$target = $root.'/'.TARGET_REL;

// 1) Package not installed → nothing to guard, succeed quietly.
if (! is_file($target)) {
    status(
        'Vendor file not found (livewire/livewire not installed) — nothing to do.',
        'فایل وندور یافت نشد (livewire/livewire نصب نیست) — کاری لازم نیست.'
    );
    exit(0);
}

$src = file_get_contents($target);

if ($src === false) {
    fail('Cannot read vendor file.', 'خواندن فایل وندور ممکن نشد.');
}

// 2) Idempotency: patch marker already present → done.
if (str_contains($src, MARKER_CACHE_PROP) && str_contains($src, MARKER_COERCE_FN)) {
    status(
        'Patch already applied ('.TARGET_REL.') — skipping.',
        'پچ قبلاً اعمال شده است — از عبور می‌کنیم.'
    );
    exit(0);
}

// 3) Re-apply: verify each pristine anchor exists EXACTLY once, then replace.
foreach ($patches as $i => $pair) {
    $count = substr_count($src, $pair['search']);

    if ($count !== 1) {
        echo '[livewire-null-guard] anchor #'.($i + 1)." found {$count}x (expected exactly 1).\n";
        fail(
            'Upstream anchor mismatch in '.TARGET_REL.' — the vendored Livewire version likely changed. DO NOT ship: review the upstream file and update $patches in scripts/apply-livewire-null-guard.php.',
            'نسخهٔ upstream لایووایر تغییر کرده و لنگرِ پچ پیدا نشد. بسته را منتشر نکنید: فایل upstream را بازبینی و $patches را در scripts/apply-livewire-null-guard.php به‌روزرسانی کنید.'
        );
    }
}

$patched = $src;

foreach ($patches as $pair) {
    $patched = str_replace($pair['search'], $pair['replace'], $patched);
}

// 4) Safety: lint the transformed file BEFORE replacing the vendor file.
$tmp = $target.'.guard-tmp';
$linted = false;

if (file_put_contents($tmp, $patched) !== false) {
    $cmd = escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($tmp).' 2>&1';
    exec($cmd, $out, $code);
    $linted = ($code === 0);
}

if (! $linted) {
    @unlink($tmp);
    fail(
        'Lint of patched file failed — vendor file left untouched.',
        'بررسی نحویِ فایلِ پچ‌شده شکست خورد — فایل وندور دست‌نخورده ماند.'
    );
}

// Atomic swap on the same filesystem.
if (! rename($tmp, $target)) {
    @unlink($tmp);
    fail(
        'Could not write patched vendor file.',
        'نوشتن فایل وندورِ پچ‌شده ممکن نشد.'
    );
}

// 5) Post-verify marker really landed.
$check = file_get_contents($target);

if ($check === false || ! str_contains($check, MARKER_CACHE_PROP) || ! str_contains($check, MARKER_COERCE_FN)) {
    fail(
        'Post-write verification failed — marker missing after patch.',
        'راستی‌آزمایی پس از نوشتن شکست خورد — مارکرِ پچ در فایل نیست.'
    );
}

status(
    'Patch re-applied + linted ('.count($patches).' anchor pair, marker verified): '.TARGET_REL,
    'پچ دوباره اعمال و راستی‌آزمایی شد ('.count($patches).' جفت لنگر): '.TARGET_REL
);
exit(0);
