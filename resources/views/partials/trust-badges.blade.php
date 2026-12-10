{{--
    trust-badges (v0.33.0) — image-type «مجوزها» entries rendered in the
    public footer (storefront + landing). Each badge links to its
    certificate URL (target=_blank, rel=nofollow for a certificate page).
--}}
@php($trustBadges = \App\Models\Verification::query()->where('is_active', true)->where('type', 'image')->orderBy('sort')->orderBy('id')->get())
@if ($trustBadges->isNotEmpty())
    <div class="flex flex-wrap items-center justify-center gap-3">
        @foreach ($trustBadges as $trustBadge)
            @if ($trustBadge->imageUrl())
                <a href="{{ $trustBadge->link ?: '#' }}"
                   @if ($trustBadge->link) target="_blank" rel="noopener noreferrer nofollow" @endif
                   class="block" title="{{ $trustBadge->title }}" aria-label="{{ $trustBadge->title }}">
                    <img src="{{ $trustBadge->imageUrl() }}" alt="{{ $trustBadge->title }}"
                         class="h-14 max-w-[140px] rounded-xl border border-slate-200/80 bg-white object-contain p-1.5 shadow-sm dark:border-slate-800 dark:bg-white"
                         loading="lazy">
                </a>
            @endif
        @endforeach
    </div>
@endif
