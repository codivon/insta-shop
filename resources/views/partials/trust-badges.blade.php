{{--
    trust-badges (v0.34.0) — the ONE dedicated spot of «مجوزها»: the public
    footer of the main pages (storefront + landing).

    Every active entry is rendered here, in its own way:
      - type=image → badge picture (linked to the certificate URL when set);
      - type=html  → raw HTML/script snippet printed verbatim (admin-only
        input) — e.g. the enamad script, third-party widgets.

    (v0.33.0 kept HTML snippets in <head> behind a «محل قرارگیری کد» select;
    v0.34.0 removed that select per client request — ALL licenses live in
    the footer now, no placement choice, no head injection.)

    FIX A8: rows come from App\Support\TrustBadges::active() — forever-
    cached plain-array snapshots (this app's cache refuses objects), with
    the image URL resolved once at cache-write time. Output identical.
--}}
@php($trustBadges = \App\Support\TrustBadges::active())
@if ($trustBadges !== [])
    <div class="flex flex-wrap items-center justify-center gap-3">
        @foreach ($trustBadges as $trustBadge)
            @if ($trustBadge['type'] === \App\Models\Verification::TYPE_IMAGE && $trustBadge['image'] !== '')
                <a href="{{ $trustBadge['link'] ?: '#' }}"
                   @if ($trustBadge['link']) target="_blank" rel="noopener noreferrer nofollow" @endif
                   class="block" title="{{ $trustBadge['title'] }}" aria-label="{{ $trustBadge['title'] }}">
                    <img src="{{ $trustBadge['image'] }}" alt="{{ $trustBadge['title'] }}"
                         class="h-14 max-w-[140px] rounded-xl border border-slate-200/80 bg-white object-contain p-1.5 shadow-sm dark:border-slate-800 dark:bg-white"
                         loading="lazy">
                </a>
            @elseif ($trustBadge['type'] === \App\Models\Verification::TYPE_HTML && trim($trustBadge['code']) !== '')
                {{-- raw snippet — written by an authenticated admin only --}}
                {{-- v0.48.0 — embed codes that draw their OWN logo (enamad,
                     samandehi, …) used to render bare and oversized next to
                     the image badges. Wrap them in the SAME frame as
                     type=image (h-14 outer / 140px / rounded-xl / border /
                     white bg / p-1.5 / shadow) and clamp any inner img/svg/
                     iframe/anchor to the frame so the visible size matches
                     the image badges exactly. --}}
                <span class="inline-flex h-14 min-w-[56px] max-w-[140px] shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200/80 bg-white p-1.5 shadow-sm dark:border-slate-800 dark:bg-white [&_a]:inline-flex [&_a]:h-full [&_a]:max-w-full [&_a]:items-center [&_iframe]:h-full! [&_iframe]:w-full! [&_img]:h-full! [&_img]:w-auto! [&_img]:max-w-full! [&_img]:object-contain [&_svg]:h-full! [&_svg]:w-auto! [&_svg]:max-w-full! [&_svg]:object-contain">
                    {!! $trustBadge['code'] !!}
                </span>
            @endif
        @endforeach
    </div>
@endif
