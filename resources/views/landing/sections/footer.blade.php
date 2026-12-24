{{-- ═══════════════════ FOOTER (v0.51.0 — dark brand footer) ═══════════════════
     Mockup-driven: the footer sits on «مشکی بنفش» (#10091C) in BOTH modes —
     brand + about + newsletter form (POST /newsletter) + link groups +
     contact (email/phone) + social row + trust badges + copyright.
     Text colors are FIXED light; sticky via mt-auto.

     MOBILE FIX (v0.18.0) kept: menu groups grid 2-col on phones.
     LICENSES (v0.37.0) kept: badges inline when < 3 groups, else below. --}}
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
    $socials = array_filter([
        ['icon' => 'instagram', 'href' => $c['instagram'] ?? '', 'label' => 'اینستاگرام'],
        ['icon' => 'telegram', 'href' => $c['telegram'] ?? '', 'label' => 'تلگرام'],
        ['icon' => 'youtube', 'href' => $c['youtube'] ?? '', 'label' => 'یوتیوب'],
        ['icon' => 'whatsapp', 'href' => $c['whatsapp'] ?? '', 'label' => 'واتساپ'],
    ], fn ($s) => trim((string) $s['href']) !== '');
@endphp
<footer class="mt-auto bg-[var(--ip-brand-dark,#10091C)] text-white">
    <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
        <div class="grid gap-10 lg:grid-cols-[1.4fr_1fr_1.2fr] lg:gap-12">

            {{-- brand + about + contact --}}
            <div>
                <div class="flex items-center gap-2.5">
                    @if (\App\Support\Branding::logoUrl())
                        <img src="{{ \App\Support\Branding::logoUrl() }}" alt="{{ $ipAppName }}" class="size-9 rounded-xl object-contain">
                    @else
                        {{-- v0.50.0 — default brand mark: Mallona logo (36px, max 40px) --}}
                        <img src="/images/logo.svg" alt="{{ $ipAppName }}" class="size-9" width="36" height="36">
                    @endif
                    <span class="text-lg font-extrabold">
                        @if ($ipAppName === 'Mallona')
                            Mall<span class="text-purple-300">o</span>na
                        @else
                            {{ $ipAppName }}
                        @endif
                    </span>
                </div>
                <p class="mt-4 max-w-sm text-[13px] leading-7 text-purple-100/70">
                    {{ $c['about'] }}
                </p>

                <ul class="mt-5 space-y-2.5 text-[13px] font-bold text-purple-100/80">
                    @if (trim((string) ($c['email'] ?? '')) !== '')
                        <li><a href="mailto:{{ $c['email'] }}" dir="ltr" class="flex items-center gap-2 transition hover:text-white"><x-icon name="mail" class="size-4 text-purple-300" /> {{ $c['email'] }}</a></li>
                    @endif
                    @if (trim((string) ($c['phone'] ?? '')) !== '')
                        <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $c['phone']) }}" dir="ltr" class="flex items-center gap-2 transition hover:text-white"><x-icon name="phone" class="size-4 text-purple-300" /> {{ $c['phone'] }}</a></li>
                    @endif
                </ul>

                @if (count($socials) > 0)
                    <div class="mt-5 flex items-center gap-2">
                        @foreach ($socials as $social)
                            <a href="{{ $social['href'] }}" target="_blank" rel="noopener noreferrer"
                               aria-label="{{ $social['label'] }}"
                               class="grid size-10 place-items-center rounded-xl border border-white/10 bg-white/5 text-purple-100 transition hover:scale-105 hover:border-white/25 hover:text-white">
                                <x-icon name="{{ $social['icon'] }}" class="size-4.5" />
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- newsletter --}}
            @if ($c['newsletter'] ?? true)
                <div>
                    <h3 class="text-sm font-extrabold text-white">با ما در ارتباط باش!</h3>
                    <p class="mt-3 text-[12px] leading-6 text-purple-100/60">برای دریافت تازه‌ترین خبرها، تخفیف‌ها و راهنمای فروش بیشتر، ایمیلت رو وارد کن.</p>
                    {{-- v0.51.0 — the landing page loads NO Alpine/Livewire bundle,
                         so the newsletter form is wired with the same vanilla
                         progressive-enhancement script pattern as the
                         reveal-on-scroll block at the bottom of the page. --}}
                    <form id="ip-newsletter" class="mt-4" novalidate>
                        <div class="flex items-stretch gap-2 rounded-2xl border border-white/15 bg-white/5 p-1.5 backdrop-blur focus-within:border-white/30">
                            <input type="email" name="email" required dir="ltr" placeholder="ایمیل شما…"
                                   aria-label="ایمیل برای خبرنامه"
                                   class="w-full min-w-0 bg-transparent px-3 py-2 text-[13px] text-white placeholder:text-purple-200/40 focus:outline-none">
                            <button type="submit"
                                    class="grid size-10 shrink-0 place-items-center rounded-xl text-white shadow-lg transition hover:scale-105 disabled:opacity-60"
                                    style="background-image: var(--ip-gradient, linear-gradient(135deg,#6D28D9,#E83EAA,#FF873D));"
                                    aria-label="عضویت در خبرنامه">
                                <x-icon name="send" class="size-4.5" />
                            </button>
                        </div>
                        <p data-newsletter-message class="mt-2 hidden text-[11px] font-bold text-purple-200"></p>
                    </form>
                    <script>
                    (function () {
                        var form = document.getElementById('ip-newsletter');
                        if (!form) return;
                        form.addEventListener('submit', function (e) {
                            e.preventDefault();
                            var btn = form.querySelector('button[type=submit]');
                            var msg = form.querySelector('[data-newsletter-message]');
                            var input = form.querySelector('input[name=email]');
                            btn.disabled = true;
                            fetch({{ Js::from(route('newsletter.store')) }}, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': (document.querySelector('meta[name=csrf-token]') || {}).content || ''
                                },
                                body: JSON.stringify({ email: input.value })
                            }).then(function (r) { return r.json(); }).then(function (d) {
                                msg.textContent = d.message || d.error || '';
                                msg.classList.remove('hidden');
                                input.value = '';
                            }).catch(function () {
                                msg.textContent = 'ارتباط برقرار نشد؛ دوباره تلاش کن.';
                                msg.classList.remove('hidden');
                            }).finally(function () { btn.disabled = false; });
                        });
                    })();
                    </script>
                </div>
            @endif

            {{-- link groups --}}
            @if (count($footerGroups) > 0)
                <div class="{{ count($footerGroups) > 1 ? 'grid grid-cols-2' : 'grid' }} content-start gap-x-6 gap-y-10">
                    @foreach ($footerGroups as $gi => $group)
                        <nav aria-label="{{ $group['title'] ?: 'پیوندها' }}" wire:key="footer-group-{{ $gi }}">
                            <h3 class="text-sm font-extrabold text-white">{{ $group['title'] }}</h3>
                            @if (! empty($group['links']))
                                <ul class="mt-4 space-y-2.5 text-[13px] font-medium text-purple-100/70">
                                    @foreach ($group['links'] as $link)
                                        <li><a href="{{ $link['href'] }}" class="transition hover:text-white">{{ $link['label'] }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </nav>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($hasLicenses)
            <div class="mt-12 border-t border-white/10 pt-8">
                @include('partials.trust-badges')
            </div>
        @endif
    </div>
    <div class="border-t border-white/10">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 py-5 text-xs text-purple-100/50 sm:flex-row sm:px-6">
            <span>{{ str_replace(['{year}', '{app}'], [\App\Support\LandingContent::jYear(), $ipAppName], $c['copyright']) }}</span>
            <span class="flex items-center gap-1.5">{{ $c['credit'] }} <x-icon name="heart" class="size-3.5 text-[#FF873D]" /></span>
        </div>
    </div>
</footer>
