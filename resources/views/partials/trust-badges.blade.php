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
--}}
@php($trustBadges = \App\Models\Verification::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get())
@if ($trustBadges->isNotEmpty())
    <div class="flex flex-wrap items-center justify-center gap-3">
        @foreach ($trustBadges as $trustBadge)
            @if ($trustBadge->type === \App\Models\Verification::TYPE_IMAGE && $trustBadge->imageUrl())
                <a href="{{ $trustBadge->link ?: '#' }}"
                   @if ($trustBadge->link) target="_blank" rel="noopener noreferrer nofollow" @endif
                   class="block" title="{{ $trustBadge->title }}" aria-label="{{ $trustBadge->title }}">
                    <img src="{{ $trustBadge->imageUrl() }}" alt="{{ $trustBadge->title }}"
                         class="h-14 max-w-[140px] rounded-xl border border-slate-200/80 bg-white object-contain p-1.5 shadow-sm dark:border-slate-800 dark:bg-white"
                         loading="lazy">
                </a>
            @elseif ($trustBadge->isHtml() && trim((string) $trustBadge->code) !== '')
                {{-- raw snippet — written by an authenticated admin only --}}
                {!! $trustBadge->code !!}
            @endif
        @endforeach
    </div>
@endif
