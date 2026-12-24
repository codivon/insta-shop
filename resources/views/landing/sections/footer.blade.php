{{-- ═══════════════════ FOOTER (sticky via mt-auto) ═══════════════════
     MOBILE FIX (v0.18.0): the quick-access menu groups used to stack
     1-per-row on phones; they now live in their own 2-column grid →
     2 groups sit SIDE BY SIDE on mobile, a 3rd wraps BELOW the pair
     (2×2 for four). Desktop keeps the brand + menus split.

     LICENSES PLACEMENT (v0.37.0): with fewer than 3 menu groups the trust
     badges become a third grid column — visually LEFT of the menus in RTL
     (last child of the row); with 3+ groups they drop to a full-width row
     UNDER the columns. --}}
@php
    // Blade's raw-block matcher starts at the FIRST php-open directive in
    // the file, so a php one-liner directly above a php block here gets
    // swallowed and compiles to invalid PHP (landing page 500) — keep the
    // initialisation in ONE block.
    $footerGroups = array_values(array_filter($c['groups'], fn ($g) => trim((string) ($g['title'] ?? '')) !== '' || ! empty($g['links'])));
    // FIX A8: cached with the badges themselves (partials/trust-badges) —
    // one cache read instead of an exists() query per page render.
    $hasLicenses = \App\Support\TrustBadges::active() !== [];
    $licensesInline = $hasLicenses && count($footerGroups) < 3;
@endphp
<footer class="mt-auto border-t border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950">
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
        <div class="grid gap-10 {{ $licensesInline ? 'md:grid-cols-[1.3fr_1.7fr_auto]' : 'md:grid-cols-[1.4fr_1.6fr]' }} md:gap-14">
            <div>
                <div class="flex items-center gap-2.5">
                    @if (\App\Support\Branding::logoUrl())
                        <img src="{{ \App\Support\Branding::logoUrl() }}" alt="{{ $ipAppName }}" class="size-9 rounded-xl object-contain">
                    @else
                        {{-- v0.50.0 — default brand mark: Mallona logo (36px, max 40px) --}}
                        <img src="/images/logo.svg" alt="{{ $ipAppName }}" class="size-9" width="36" height="36">
                    @endif
                    <span class="text-lg font-extrabold">@if ($ipAppName === 'Mallona')Mall<span class="text-primary-600 dark:text-primary-400">o</span>na@else{{ $ipAppName }}@endif</span>
                </div>
                <p class="mt-4 max-w-sm text-sm leading-7 text-slate-500 dark:text-slate-400">
                    {{ $c['about'] }}
                </p>
            </div>

            @if (count($footerGroups) > 0)
                <div class="{{ count($footerGroups) > 1 ? 'grid grid-cols-2' : 'grid' }} content-start gap-x-6 gap-y-10">
                    @foreach ($footerGroups as $gi => $group)
                        <nav aria-label="{{ $group['title'] ?: 'پیوندها' }}" wire:key="footer-group-{{ $gi }}">
                            <h3 class="text-sm font-extrabold text-slate-700 dark:text-slate-200">{{ $group['title'] }}</h3>
                            @if (! empty($group['links']))
                                <ul class="mt-4 space-y-2.5 text-sm text-slate-500 dark:text-slate-400">
                                    @foreach ($group['links'] as $link)
                                        <li><a href="{{ $link['href'] }}" class="transition hover:text-primary-600">{{ $link['label'] }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </nav>
                    @endforeach
                </div>
            @endif

            @if ($licensesInline)
                {{-- مجوزها سمت چپ منوها — client: «قسمت مجوز هارو ببر سمت چپ منو های فوتر و اگر منو ها 3 تایی شد پایین نمایش بده» --}}
                <div class="flex flex-wrap items-center gap-3 content-center md:justify-self-end">
                    @include('partials.trust-badges')
                </div>
            @endif
        </div>

        @if (! $licensesInline && $hasLicenses)
            {{-- سه گروه منو یا بیشتر → مجوزها زیر ستون‌ها --}}
            <div class="mt-10 flex flex-wrap items-center justify-center gap-3 md:justify-start">
                @include('partials.trust-badges')
            </div>
        @endif
    </div>
    <div class="border-t border-slate-100 dark:border-slate-800/70">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 py-5 text-xs text-slate-400 sm:flex-row sm:px-6 dark:text-slate-500">
            <span>{{ str_replace(['{year}', '{app}'], [\App\Support\LandingContent::jYear(), $ipAppName], $c['copyright']) }}</span>
            <span class="flex items-center gap-1.5">{{ $c['credit'] }} <x-icon name="heart" class="size-3.5 text-pink-500" /></span>
        </div>
    </div>
</footer>
