{{-- ═══════════════════ CATEGORIES (v0.51.0 — mockup strip) ═══════════════════
     «به ما اعتماد کردند فروشندگان» — 4 sample-shop photo cards with the
     round arrow button, exactly like the reference design. --}}
<section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
    <div class="ip-reveal flex items-center justify-center gap-4 sm:gap-6">
        <span class="h-px flex-1 max-w-28 rounded-full bg-gradient-to-l from-[var(--ip-brand-pink,#E83EAA)] to-transparent sm:max-w-40" aria-hidden="true"></span>
        <h2 class="text-center text-xl font-black sm:text-2xl">{{ $c['title'] }}</h2>
        <span class="h-px flex-1 max-w-28 rounded-full bg-gradient-to-r from-[var(--ip-brand-pink,#E83EAA)] to-transparent sm:max-w-40" aria-hidden="true"></span>
    </div>
    <p class="ip-reveal mx-auto mt-3 max-w-xl text-center text-sm leading-7 text-slate-500 dark:text-slate-400">
        {{ $c['lead'] }}
    </p>

    <div class="mt-10 grid grid-cols-2 gap-4 sm:gap-5 lg:grid-cols-4">
        @foreach ($c['items'] as $item)
            <a href="{{ $item['href'] }}"
               class="ip-reveal group relative block overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl dark:border-slate-800 dark:bg-slate-900"
               style="transition-delay: {{ $loop->index * 60 }}ms">
                <div class="aspect-[4/3] overflow-hidden">
                    <img src="{{ $item['img'] }}" alt="{{ $item['title'] }}" loading="lazy"
                         class="size-full object-cover transition duration-500 group-hover:scale-105">
                </div>
                <div class="absolute inset-x-2 bottom-2 flex items-center justify-between gap-2 rounded-xl bg-white/90 px-3 py-2 shadow-lg backdrop-blur dark:bg-slate-900/90">
                    <span class="truncate text-[13px] font-extrabold text-slate-800 dark:text-slate-100">{{ $item['title'] }}</span>
                    <span class="grid size-7 shrink-0 place-items-center rounded-full text-white shadow-md transition group-hover:-translate-x-0.5"
                          style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                        <x-icon name="chevron-left" class="size-3.5" />
                    </span>
                </div>
            </a>
        @endforeach
    </div>
</section>
