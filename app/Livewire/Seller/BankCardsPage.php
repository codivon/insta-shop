<?php

namespace App\Livewire\Seller;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\BankCard;
use App\Support\Banking;
use App\Support\Fmt;
use App\Support\IdentityInquiry;
use App\Support\SellerIdentity;
use App\Support\SellerOnboarding;
use Carbon\Immutable;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Seller — کارت‌های بانکی (bank cards): static shell (v0.38.0 R2-6b).
 *
 * NOT #[Lazy] anymore — the whole SHELL (sticky header, add-card button,
 * the «پرداخت تسهیمی» warning, hint box and the add-card modal with all
 * its fields) renders inline with the page HTML and wire:navigate swaps
 * it instantly — client rule: «هدر، عنوان ها، متن ها، دکمه ها، فلد ها
 * جزو موارد ثابت هستند». The ONLY data part (the cards list with its
 * delete/set-default row actions) is the separate #[Lazy] child:
 * BankCardsList, which streams in with a same-height skeleton.
 *
 * Bridge (no orphaned pairs):
 *  • parent → child : dispatch('ip-cards-changed') after submitCard()
 *    so the list child re-queries (the old unset($this->cards) bust).
 *  • child → parent : #[On('ip-cards-count-changed')] after the child's
 *    delete/make-default so the «X از ۵» counter + empty-state warning
 *    on this shell stay fresh.
 */
#[Layout('layouts.seller-slot')]
class BankCardsPage extends Component
{
    use NotifiesOnValidation;

    public const MAX_CARDS = 5;

    /* ── add-card modal ── */
    public bool $addOpen = false;

    public string $cardName = '';

    /** Display value — «6037 6912 3456 7890» (groups of 4, as the user types). */
    public string $cardNumber = '';

    /** Numeric part of the sheba ONLY (۲۴ رقم) — the «IR» prefix lives outside the input. */
    public string $shebaDigits = '';

    /* ───────────────────────── modal ───────────────────────── */

    public function openAdd(): void
    {
        if ($this->cardsCount() >= self::MAX_CARDS) {
            $this->dispatch('panel-toast', type: 'warning', message: 'حداکثر '.self::MAX_CARDS.' کارت می‌توانید اضافه کنید.');

            return;
        }

        $this->resetErrorBag();
        $this->cardName = '';
        $this->cardNumber = '';
        $this->shebaDigits = '';
        $this->addOpen = true;
    }

    public function closeAdd(): void
    {
        $this->addOpen = false;
        $this->cardName = '';
        $this->cardNumber = '';
        $this->shebaDigits = '';
        $this->resetErrorBag();
    }

    /* ─────────────────── live input hygiene ─────────────────── */

    /**
     * Live 4-4-4-4 grouping WHILE TYPING: the input always shows
     * «6037 6912 …», the raw digits are re-joined on submit and
     * stored un-spaced in the database.
     */
    public function updatedCardNumber(mixed $value): void
    {
        $digits = Banking::digitsOnly((string) $value);

        $this->cardNumber = trim(implode(' ', str_split($digits, 4)));
    }

    /** Only the 24-digit part is typed here — «IR» is a fixed prefix outside the field. */
    public function updatedShebaDigits(mixed $value): void
    {
        $this->shebaDigits = mb_substr(Banking::digitsOnly((string) $value), 0, 24);
    }

    /* ───────────────────────── actions ───────────────────────── */

    public function submitCard(): void
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه TypeError
            $this->redirect(route('seller.login'), navigate: true);

            return;
        }

        // belt & suspenders: updated* hooks normalize live input, but
        // normalize again server-side before validating.
        $this->cardName = trim($this->cardName);
        $this->cardNumber = Banking::digitsOnly($this->cardNumber); // ← DB stores it un-spaced
        $this->shebaDigits = Banking::digitsOnly($this->shebaDigits);

        $fullSheba = 'IR'.$this->shebaDigits;

        $this->validateWithToast(fn () => $this->validate([
            'cardName' => ['required', 'string', 'min:3', 'max:60'],
            'cardNumber' => ['required', 'digits:16', Rule::unique('bank_cards', 'card_number')->where('seller_id', $seller->id)],
            'shebaDigits' => ['required', 'digits:24'],
        ], [
            'cardName.required' => 'نام و نام خانوادگی صاحب کارت را وارد کنید.',
            'cardName.min' => 'نام باید حداقل ۳ حرف باشد.',
            'cardNumber.required' => 'شماره کارت را وارد کنید.',
            'cardNumber.digits' => 'شماره کارت باید ۱۶ رقم باشد.',
            'cardNumber.unique' => 'این شماره کارت قبلاً ثبت شده است.',
            'shebaDigits.required' => 'رقم‌های شبا را وارد کنید.',
            'shebaDigits.digits' => 'بعد از IR باید دقیقاً ۲۴ رقم وارد شود.',
        ]));

        if (! Banking::validCard($this->cardNumber)) {
            $this->addError('cardNumber', 'شماره کارت معتبر نیست (رقم کنترل لان اشتباه است).');

            return;
        }

        if (! Banking::validSheba($fullSheba)) {
            $this->addError('shebaDigits', 'شماره شبا معتبر نیست — رقم‌های کنترل را بررسی کنید.');

            return;
        }

        if (BankCard::query()->where('seller_id', $seller->id)->where('sheba', $fullSheba)->exists()) {
            $this->addError('shebaDigits', 'این شماره شبا قبلاً ثبت شده است.');

            return;
        }

        if ($this->cardsCount() >= self::MAX_CARDS) {
            $this->addError('cardNumber', 'حداکثر '.self::MAX_CARDS.' کارت می‌توانید اضافه کنید.');

            return;
        }

        // v0.87.0 — استعلام کارت و کد ملی: وقتی سرویس تطبیق کارت در تنظیمات
        // مدیریت فعال و کامل است، مالکیت کارت با کد ملی فروشنده استعلام
        // هزینه‌دار می‌شود؛ «نمی‌خواند» مانعِ ثبت است، «ناتوانیِ سرویس»
        // کارت را بدون مُهرِ تأیید ثبت می‌کند (صادق، نه سنگربند).
        [$cardVerifiedAt, $inquiryNote] = $this->verifyCardOwnership($seller);

        if ($cardVerifiedAt === false) {
            // matched=false — کارت به نام این کد ملی نیست؛ هیچ چیزی ثبت نمی‌شود
            $this->addError('cardNumber', $inquiryNote);
            $this->dispatch('panel-toast', type: 'error', message: $inquiryNote);

            return;
        }

        $isFirst = $this->cardsCount() === 0;

        BankCard::query()->create([
            'seller_id' => $seller->id,
            'full_name' => trim($this->cardName),
            'card_number' => $this->cardNumber, // raw 16 digits, no spaces
            'sheba' => $fullSheba,        // stored as IR + 24 digits
            'is_default' => $isFirst,
            'card_verified_at' => $cardVerifiedAt,
        ]);

        $this->closeAdd();

        // v0.69.0 — the bank card completes a checklist step of the seller
        // home — flush the memo so the step vanishes at once.
        SellerOnboarding::flush((int) $seller->id);

        // list lives in the #[Lazy] child now — tell it to re-query
        // (was: unset($this->cards) on the single component)
        $this->dispatch('ip-cards-changed');

        $this->dispatch('panel-toast', type: 'success', message: $cardVerifiedAt !== null
            ? 'کارت بانکی ثبت شد و مالکیت آن با استعلام کد ملی تأیید شد. ✅'
            : (trim((string) $inquiryNote) !== ''
                ? $inquiryNote
                : 'کارت بانکی ثبت شد. ✅'));
    }

    /**
     * v0.87.0 — «هر سرویس بررسی کارت و کدملی بررسی بشه که مطلق به فروشنده
     * باشه» — one paid ownership call when the CARD service is configured
     * AND the seller has a checksum-valid national code on «اطلاعات شخصی»:
     *   matched=true  → [stamp, '']             (card created WITH the stamp)
     *   matched=false → [false, message]        (card creation REJECTED)
     *   unusable      → [null, warning message] (created WITHOUT the stamp)
     *   unconfigured / no code yet → [null, ''] (silently as before)
     *
     * @return array{Immutable|false|null, string}
     */
    private function verifyCardOwnership($seller): array
    {
        if (! IdentityInquiry::active(IdentityInquiry::SERVICE_CARD)) {
            return [null, ''];
        }

        $verification = SellerIdentity::forSeller((int) $seller->id);

        $code = (string) ($verification?->national_code ?? '');

        if ($code === '' || ! SellerIdentity::isValidNationalCode($code)) {
            return [null, 'کارت بدون استعلام ذخیره شد — برای تأیید مالکیت کارت، ابتدا کد ملی خود را در «اطلاعات شخصی» ثبت کنید.'];
        }

        $result = IdentityInquiry::matchCard($code, $this->cardNumber, $verification->birth_date);

        if ($result['ok'] && $result['matched'] === true) {
            return [now(), ''];
        }

        if ($result['ok'] && $result['matched'] === false) {
            return [false, 'استعلام بانکی: این کارت به نام کد ملی شما ('.Fmt::toFa($code)
                .') ثبت نشده است — کارت ثبت نشد؛ اگر کارت به نام شماست، کد ملی را در «اطلاعات شخصی» اصلاح کنید یا با پشتیبانی تیکت بزنید.'];
        }

        return [null, $result['message'].' کارت بدون استعلام ذخیره شد.'];
    }

    /** Child deleted / re-defaulted a card → re-render the shell so the
     * «X از ۵» counter and the empty-state warning stay honest. */
    #[On('ip-cards-count-changed')]
    public function onCardsCountChanged(): void
    {
        // empty on purpose: the handled event marks this component dirty
        // and render() below re-queries the count.
    }

    /* ───────────────────────── data ───────────────────────── */

    protected function cardsCount(): int
    {
        // direct count — submitCard/openAdd must never see a stale number
        return BankCard::query()->where('seller_id', auth('seller')->id())->count();
    }

    /** Raw typed digits of the card number (without spaces). */
    public function getCardDigitsProperty(): string
    {
        return Banking::digitsOnly($this->cardNumber);
    }

    /** Luhn result for the live ✓/✗ badge (null = not complete yet). */
    public function getCardValidProperty(): ?bool
    {
        if (strlen($this->cardDigits) !== 16) {
            return null;
        }

        return Banking::validCard($this->cardDigits);
    }

    /** mod-97 result for the live ✓/✗ badge (null = not complete yet). */
    public function getShebaValidProperty(): ?bool
    {
        if (strlen($this->shebaDigits) !== 24) {
            return null;
        }

        return Banking::validSheba('IR'.$this->shebaDigits);
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.seller-page-skeleton');
        }

        return view('livewire.seller.bank-cards-page', [
            'sellerId' => (int) $seller->id,
            'cardsCount' => $this->cardsCount(),
        ])->title('کارت‌های بانکی');
    }
}
