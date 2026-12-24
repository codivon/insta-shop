{{-- ═══════════════════ HOW (v0.51.0 — dark brand band, 4 steps) ═══════════════════
     Mockup-driven: full-bleed «مشکی بنفش» band with purple glows, numbered
     gradient steps connected by chevrons (RTL) and the «ساده، سریع و بدون
     دردسر!» accent note. Text colors are FIXED light — the band never flips. --}}
@php($faDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'])
<section id="how" class="relative scroll-mt-20 overflow-hidden bg-[var(--ip-brand-dark,#10091C)] text-white">
    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="absolute -top-32 left-[10%] size-[24rem] rounded-full bg-[#6D28D9]/40 blur-3xl"></div>
        <div class="absolute -bottom-36 right-[8%] size-[24rem] rounded-full bg-[#E83EAA]/20 blur-3xl"></div>
    </div>

    <div class="relative mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-24">
        <div class="ip-reveal mx-auto max-w-2xl text-center">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-4 py-1.5 text-xs font-black tracking-widest text-purple-100">
                <x-icon name="zap" class="size-3.5 text-[#FF873D]" />
                {{ $c['eyebrow'] }}
            </span>
            <h2 class="mt-4 text-2xl font-black sm:text-4xl">{{ $c['title'] }}</h2>
            <p class="mt-3 inline-flex items-center gap-1.5 text-sm font-bold text-[var(--ip-brand-orange,#FF873D)]">
                <span class="inline-block h-0.5 w-8 rounded-full bg-[var(--ip-brand-orange,#FF873D)]" aria-hidden="true"></span>
                {{ $c['lead'] }}
                <span class="inline-block h-0.5 w-8 rounded-full bg-[var(--ip-brand-orange,#FF873D)]" aria-hidden="true"></span>
            </p>
        </div>

        <ol class="relative mt-14 grid gap-10 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6">
            @foreach ($c['steps'] as $si => $step)
                <li class="ip-reveal relative text-center lg:text-right" style="transition-delay: {{ $loop->index * 90 }}ms">
                    <div class="flex items-center gap-4 lg:flex-col lg:items-start lg:gap-0">
                        <div class="relative grid size-16 shrink-0 place-items-center rounded-2xl text-white shadow-xl shadow-purple-900/40"
                             style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#C026D3,#E83EAA,#FF873D));">
                            <x-icon name="{{ $step['icon'] }}" class="size-7" />
                            <span class="absolute -left-2.5 -top-2.5 grid size-7 place-items-center rounded-full border-[3px] border-[var(--ip-brand-dark,#10091C)] bg-white text-[11px] font-black text-slate-900">{{ implode('', array_map(fn ($ch) => $faDigits[(int) $ch] ?? $ch, str_split((string) ($si + 1)))) }}</span>
                        </div>
                        <div class="hidden grow items-center lg:flex" aria-hidden="true">
                            @if (! $loop->last)
                                <span class="h-px grow rounded-full bg-gradient-to-l from-white/25 to-transparent"></span>
                                <x-icon name="chevron-left" class="size-5 shrink-0 text-white/40" />
                            @endif
                        </div>
                    </div>
                    <h3 class="mt-4 text-base font-extrabold">{{ $step['title'] }}</h3>
                    <p class="mx-auto mt-1.5 max-w-[15rem] text-[13px] leading-7 text-purple-100/70 lg:mx-0">{{ $step['desc'] }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
