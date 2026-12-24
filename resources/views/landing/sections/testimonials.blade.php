{{-- ═══════════════════ TESTIMONIALS (v0.51.0 — social proof) ═══════════════════
     Mockup-driven: «نظرات فروشندگان» — real-seller cards with 5-star rows,
     quote and initial-letter avatar; a key conversion element (social proof)
     from the marketing checklist. --}}
<section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
    <div class="ip-reveal mx-auto max-w-2xl text-center">
        <span class="text-xs font-black tracking-widest" style="color: var(--ip-brand-pink, #E83EAA);">{{ $c['title'] }}</span>
        <h2 class="mt-2 text-2xl font-black sm:text-3xl">{{ $c['lead'] }}</h2>
    </div>

    <div class="mt-12 grid gap-5 md:grid-cols-3">
        @foreach ($c['items'] as $item)
            <figure class="ip-reveal relative flex flex-col rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-xl dark:border-slate-800 dark:bg-slate-900"
                    style="transition-delay: {{ $loop->index * 70 }}ms">
                <span class="pointer-events-none absolute left-6 top-4 select-none font-black text-6xl leading-none text-primary-600/10 dark:text-primary-400/10" aria-hidden="true">”</span>
                <div class="flex items-center gap-0.5 text-amber-400" aria-label="۵ ستاره از ۵">
                    @for ($i = 0; $i < 5; $i++)
                        <x-icon name="star" class="size-4 fill-amber-400" />
                    @endfor
                </div>
                <blockquote class="mt-4 grow text-sm leading-8 text-slate-600 dark:text-slate-300">
                    {{ $item['text'] }}
                </blockquote>
                <figcaption class="mt-5 flex items-center gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full text-sm font-black text-white"
                          style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));">
                        {{ mb_substr(trim($item['name']), 0, 1) }}
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-extrabold text-slate-800 dark:text-slate-100">{{ $item['name'] }}</span>
                        <span class="block truncate text-[11px] font-bold text-slate-400">{{ $item['shop'] }}</span>
                    </span>
                </figcaption>
            </figure>
        @endforeach
    </div>
</section>
