{{-- ═══════════════════ WHY (v0.51.0 — «چرا Mallona؟») ═══════════════════
     Mockup-driven: 5 feature cards, the CENTER one carries the brand
     gradient (رشد کسب‌وکار) exactly like the reference design. --}}
<section id="features" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-16 sm:px-6 lg:py-20">
    <div class="ip-reveal mx-auto max-w-2xl text-center">
        <span class="text-xs font-black tracking-widest" style="color: var(--ip-brand-pink, #E83EAA);">{{ $c['eyebrow'] }}</span>
        <h2 class="mt-2 text-2xl font-black sm:text-4xl">{{ $c['title'] }}</h2>
        <p class="mt-4 text-sm leading-7 text-slate-500 dark:text-slate-400">{{ $c['lead'] }}</p>
    </div>

    <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ($c['cards'] as $card)
            @php($featured = (bool) ($card['featured'] ?? false))
            <div class="ip-reveal group relative overflow-hidden rounded-3xl border p-6 text-center shadow-sm transition hover:-translate-y-1 hover:shadow-xl {{ $featured
                ? 'border-transparent text-white shadow-lg shadow-primary-700/25'
                : 'border-slate-200/80 bg-white dark:border-slate-800 dark:bg-slate-900' }}"
                style="transition-delay: {{ $loop->index * 60 }}ms; {{ $featured ? 'background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#C026D3,#E83EAA,#FF873D));' : '' }}"
                @if ($featured) data-featured @endif>
                @if ($featured)
                    <div class="pointer-events-none absolute inset-0 opacity-30" aria-hidden="true">
                        <div class="absolute -top-10 right-0 size-36 rounded-full bg-white/40 blur-2xl"></div>
                        <div class="absolute -bottom-12 left-0 size-40 rounded-full bg-white/25 blur-2xl"></div>
                    </div>
                @else
                    <div class="pointer-events-none absolute -left-12 -top-12 size-32 rounded-full bg-primary-500/5 blur-2xl transition group-hover:bg-primary-500/15" aria-hidden="true"></div>
                @endif
                <span class="relative mx-auto grid size-14 place-items-center rounded-2xl transition {{ $featured
                    ? 'bg-white/15 text-white backdrop-blur'
                    : 'bg-primary-600/10 text-primary-600 group-hover:scale-105 dark:bg-primary-500/15 dark:text-primary-400' }}">
                    <x-icon name="{{ $card['icon'] }}" class="size-7" />
                </span>
                <h3 class="relative mt-4 text-base font-extrabold {{ $featured ? 'text-white' : '' }}">{{ $card['title'] }}</h3>
                <p class="relative mt-2 text-[13px] leading-6 {{ $featured ? 'text-purple-50/90' : 'text-slate-500 dark:text-slate-400' }}">{{ $card['desc'] }}</p>
            </div>
        @endforeach
    </div>

    @if (! empty($c['small']))
        <div class="ip-reveal mt-12">
            <h3 class="text-center text-sm font-black tracking-widest text-slate-400 dark:text-slate-500">{{ $c['small_title'] }}</h3>
            <ul class="mt-7 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($c['small'] as $f)
                    <li class="flex items-center gap-2.5 rounded-2xl border border-slate-100 bg-white px-3.5 py-3 text-[13px] font-bold text-slate-600 transition hover:border-primary-200 hover:text-primary-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-primary-800 dark:hover:text-primary-300">
                        <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-primary-600/10 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                            <x-icon name="{{ $f['icon'] }}" class="size-4" />
                        </span>
                        {{ $f['t'] }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
