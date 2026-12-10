{{--
    Honeypot (v0.33.0) — a field invisible to humans that bots autofill.
    Filling it = proof of bot intent → the IP is blocked (BotTrap) and the
    submission dies with a generic error. Include INSIDE any protected
    <form> and add a matching `public string $website = ''` property to the
    Livewire component + Captcha::honeypotPassed($this->website) on submit.
    CSS (not display:none) so dumb fillers that skip [style=hidden] still
    trip on it; tabindex/-1 + aria-hidden keep it out of a11y tree.
--}}
@if (\App\Support\Captcha::honeypotEnabled())
    <div class="absolute -left-[9999px] -top-[9999px] size-0 overflow-hidden" aria-hidden="true">
        <label for="website_hp">وب‌سایت شما</label>
        <input type="text" id="website_hp" name="website" tabindex="-1" autocomplete="off"
               aria-hidden="true" wire:model="website" value="">
    </div>
@endif
