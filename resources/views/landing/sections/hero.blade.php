{{-- ═══════════════════ HERO (v0.51.0 — always-dark brand band) ═══════════════════
     Mockup-driven: the hero sits on the «مشکی بنفش» (#10091C) brand dark with
     purple/pink glows and a dot grid, white text, gradient highlight on the
     headline key phrase (pink→orange), 3 glass trust chips, gradient CTA pill
     and the app mockup composition with floating glass chips.
     Text colors are FIXED light — this band never flips in dark mode. --}}
@php($ipAppName = $ipAppName ?? \App\Support\Theme::resolve()['app_name'])
<section class="relative overflow-hidden bg-[var(--ip-brand-dark,#10091C)] text-white">
    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_1px_1px,rgba(196,181,253,0.10)_1px,transparent_0)] [background-size:22px_22px] [mask-image:radial-gradient(ellipse_70%_60%_at_50%_40%,black,transparent)]"></div>
        <div class="absolute -top-40 right-[6%] size-[34rem] rounded-full bg-[#6D28D9]/45 blur-3xl"></div>
        <div class="absolute top-24 left-[2%] size-[22rem] rounded-full bg-[#C026D3]/30 blur-3xl"></div>
        <div class="absolute -bottom-52 right-[35%] size-[26rem] rounded-full bg-[#E83EAA]/20 blur-3xl"></div>
        <div class="absolute inset-x-0 bottom-0 h-32 bg-gradient-to-t from-[var(--ip-brand-dark,#10091C)] to-transparent"></div>
    </div>

    <div class="relative mx-auto grid max-w-6xl items-center gap-14 px-4 pb-20 pt-14 sm:px-6 md:pt-20 lg:grid-cols-2 lg:gap-8 lg:pb-28">
        <div class="ip-fade-up text-center lg:text-right">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3.5 py-1.5 text-xs font-bold text-purple-100 shadow-sm backdrop-blur">
                <x-icon name="heart" class="size-3.5 text-[#FF873D]" />
                {{ $c['badge'] }}
            </span>

            <h1 class="mt-6 text-4xl font-black leading-[1.3] tracking-tight sm:text-5xl lg:text-[3.4rem] lg:leading-[1.25]">
                {{ $c['title_pre'] }}
                <span class="relative inline-block bg-clip-text text-transparent" style="background-image: linear-gradient(90deg, var(--ip-brand-orange, #FF873D), var(--ip-brand-pink, #E83EAA) 55%, var(--ip-brand-fuchsia, #A21CAF));">
                    {{ $c['title_highlight'] }}
                </span>
                {{ $c['title_post'] }}
            </h1>

            <p class="mx-auto mt-6 max-w-xl text-base leading-8 text-purple-100/80 lg:mx-0 md:text-lg md:leading-9">
                {{ $c['lead'] }}
            </p>

            <div class="mt-8 flex flex-wrap items-center justify-center gap-3 lg:justify-start">
                <a href="{{ $c['cta1_href'] }}"
                   class="inline-flex items-center gap-2 rounded-2xl px-8 py-4 text-sm font-black text-white shadow-xl shadow-purple-900/50 transition hover:-translate-y-0.5 hover:shadow-2xl active:scale-[0.98]"
                   style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                    <x-icon name="arrow-left" class="size-5" />
                    {{ $c['cta1_label'] }}
                </a>
                <a href="{{ $c['cta2_href'] }}"
                   class="inline-flex items-center gap-2 rounded-2xl border border-white/20 bg-white/5 px-8 py-4 text-sm font-black text-white backdrop-blur transition hover:-translate-y-0.5 hover:border-white/40 hover:bg-white/10 active:scale-[0.98]">
                    <x-icon name="store" class="size-5" />
                    {{ $c['cta2_label'] }}
                </a>
            </div>

            <div class="mt-9 flex flex-wrap items-center justify-center gap-x-5 gap-y-3 lg:justify-start">
                @foreach (['shield-check', 'smartphone', 'zap'] as $tickIcon)
                    @if (! empty($c['ticks'][$loop->index] ?? null))
                        <span class="flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-[13px] font-bold text-purple-100/90 backdrop-blur">
                            <x-icon name="{{ $tickIcon }}" class="size-4 text-[#FF873D]" />
                            {{ $c['ticks'][$loop->index] }}
                        </span>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- app mockup composition (decorative) --}}
        <div class="relative mx-auto w-fit" aria-hidden="true">
            <div class="absolute -inset-10 -z-10 rounded-[3.5rem] bg-gradient-to-br from-[#6D28D9]/40 via-[#C026D3]/20 to-[#FF873D]/10 blur-2xl"></div>

            <div class="flex items-end justify-center gap-4 sm:gap-6">
                {{-- brand bag tile --}}
                <div class="hidden w-40 rotate-[6deg] rounded-[2rem] border border-white/15 bg-gradient-to-br from-[#6D28D9] via-[#A21CAF] to-[#E83EAA] p-6 shadow-2xl transition duration-500 hover:rotate-3 sm:block">
                    <span class="grid size-16 place-items-center rounded-2xl bg-white/15 backdrop-blur">
                        <x-icon name="bag" class="size-9 text-white" />
                    </span>
                    <div class="mt-5 space-y-2">
                        <div class="h-2 w-4/5 rounded-full bg-white/30"></div>
                        <div class="h-2 w-3/5 rounded-full bg-white/20"></div>
                        <div class="h-2 w-2/3 rounded-full bg-white/15"></div>
                    </div>
                </div>

                {{-- customer app phone (main) --}}
                <div class="w-48 rounded-[2.2rem] border-4 border-slate-800 bg-slate-900 p-2 shadow-2xl transition duration-500 hover:-rotate-1 sm:w-52">
                    <div class="overflow-hidden rounded-[1.8rem] bg-[var(--ip-brand-dark,#10091C)]">
                        <div class="px-3.5 pb-8 pt-3.5 text-white" style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                            <div class="flex items-center justify-between text-[8px] opacity-90" dir="ltr">
                                <span>۱۲:۳۰</span><span>{{ $ipAppName }}</span>
                            </div>
                            <div class="mt-2.5 flex items-center gap-2 rounded-xl bg-white/15 px-2.5 py-1.5 backdrop-blur">
                                <x-icon name="search" class="size-3 text-white/80" />
                                <span class="text-[8px] font-bold text-white/80">جستجو در فروشگاه…</span>
                            </div>
                            <div class="mt-3 text-[10px] font-extrabold">فروشگاه حرفه‌ای تو</div>
                            <div class="text-[7.5px] opacity-85" dir="ltr">@your_shop</div>
                        </div>
                        <div class="-mt-4 space-y-1.5 rounded-t-2xl bg-white p-2.5">
                            <div class="grid grid-cols-2 gap-1.5">
                                @foreach ([1, 2, 3, 4] as $i)
                                    <div class="rounded-lg border border-slate-100 p-1">
                                        <div class="h-10 rounded-md bg-slate-100"></div>
                                        <div class="mt-1 h-1 w-3/4 rounded-full bg-slate-200"></div>
                                        <div class="mt-1 flex items-center justify-between">
                                            <span class="h-1 w-1/2 rounded-full bg-[var(--ip-brand-pink,#E83EAA)]"></span>
                                            <span class="h-2.5 w-6 rounded-full" style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));"></span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="flex items-center justify-around rounded-xl bg-slate-50 py-1.5">
                                <x-icon name="home" class="size-3" style="color: var(--ip-primary-600);" />
                                <x-icon name="list" class="size-3 text-slate-300" />
                                <x-icon name="cart" class="size-3 text-slate-300" />
                                <x-icon name="user" class="size-3 text-slate-300" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- floating glass chips --}}
            <div class="ip-float absolute -top-4 right-0 flex items-center gap-2 rounded-2xl border border-white/15 bg-white/10 px-3 py-2 shadow-xl backdrop-blur sm:-right-6">
                <span class="grid size-7 place-items-center rounded-xl bg-emerald-400/20 text-emerald-300">
                    <x-icon name="circle-check" class="size-4" />
                </span>
                <div class="text-[11px] font-extrabold leading-4 text-white">{{ $c['chip1_title'] }}@if (($c['chip1_sub'] ?? '') !== '')<div class="text-[9px] font-medium text-purple-200/70">{{ $c['chip1_sub'] }}</div>@endif</div>
            </div>
            <div class="ip-float-slow absolute -bottom-4 left-0 flex items-center gap-2 rounded-2xl border border-white/15 bg-white/10 px-3 py-2 shadow-xl backdrop-blur sm:-left-4" style="animation-delay: 1.2s">
                <span class="grid size-7 place-items-center rounded-xl bg-purple-400/25 text-purple-200">
                    <x-icon name="bell" class="size-4" />
                </span>
                <div class="text-[11px] font-extrabold leading-4 text-white">{{ $c['chip2_title'] }}@if (($c['chip2_sub'] ?? '') !== '')<div class="text-[9px] font-medium text-purple-200/70">{{ $c['chip2_sub'] }}</div>@endif</div>
            </div>
            <div class="ip-float absolute bottom-16 right-2 hidden items-center gap-2 rounded-2xl border border-white/15 bg-white/10 px-3 py-2 shadow-xl backdrop-blur md:flex" style="animation-delay: 2.1s">
                <span class="grid size-7 place-items-center rounded-xl bg-[#E83EAA]/30 text-pink-300">
                    <x-icon name="heart" class="size-4" />
                </span>
                <div class="text-[11px] font-extrabold text-white">{{ $c['chip3_title'] }}</div>
            </div>

            {{-- discount % bubble --}}
            <div class="ip-float absolute -top-8 left-6 grid size-14 rotate-[-8deg] place-items-center rounded-2xl text-white shadow-xl" style="background-image: linear-gradient(135deg, var(--ip-brand-orange, #FF873D), var(--ip-brand-pink, #E83EAA)); animation-delay: .6s">
                <span class="text-lg font-black">%۲۵</span>
            </div>
        </div>
    </div>
</section>
