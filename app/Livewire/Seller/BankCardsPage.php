<?php

namespace App\Livewire\Seller;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\BankCard;
use App\Models\SellerVerification;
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
        // v0.90.0 — درخواست صاحب سایت: «وقتی روی افزودن کلیک میشه این مورد
        // را برسی کن و بهش بگو» — کلیکِ «افزودن» قبل از باز کردنِ مودال،
        // گیتِ احراز را چک می‌کند؛ اگر «اطلاعات شخصی» احراز نشده یا استعلامِ
        // موفق نداشته، مودال اصلاً باز نمی‌شود و فقط پیامِ راهنما می‌آید.
        $seller = auth('seller')->user();

        if ($seller) {
            $gateMessage = $this->identityGateMessage($seller);

            if ($gateMessage !== null) {
                $this->dispatch('panel-toast', type: 'warning', message: $gateMessage);

                return;
            }
        }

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

        // v0.89.0 — گامِ اول (درخواست صاحب سایت): «وقتی احراز هویت کارت بانکی
        // فعال هست، اول باید بررسی بشه که اطلاعات شخصی احراز و یا استعلام
        // موفق داشته یا خیر، اگر نبود باید بگه اول اونجا رو تکمیل کنه» —
        // تا «اطلاعات شخصی» احراز نشده، هیچ استعلامِ هزینه‌داری برای کارت زده
        // نمی‌شود و کارت هم ثبت نمی‌شود؛ پیامِ صادق مسیرِ درست را نشان می‌دهد.
        $gateMessage = $this->identityGateMessage($seller);

        if ($gateMessage !== null) {
            $this->dispatch('panel-toast', type: 'error', message: $gateMessage);

            return;
        }

        // v0.87.0 — استعلام کارت و کد ملی: وقتی سرویس تطبیق کارت در تنظیمات
        // مدیریت فعال و کامل است، مالکیت کارت با کد ملی فروشنده استعلام
        // هزینه‌دار می‌شود؛ «نمی‌خواند» مانعِ ثبت است، «ناتوانیِ سرویس»
        // کارت را بدون مُهرِ تأیید ثبت می‌کند (صادق، نه سنگربند).
        // v0.89.0 — مالکیتِ «شبا» هم با سرویس تطبیق کد ملی و شماره شبا
        // مستقلاً استعلام می‌شود (هر دو مُهر مستقل‌اند؛ ناهمخوانیِ هرکدام
        // مانعِ ثبتِ کل کارت است).
        [$cardVerifiedAt, $shebaVerifiedAt, $inquiryNote] = $this->verifyOwnership($seller);

        if ($cardVerifiedAt === false || $shebaVerifiedAt === false) {
            // ناهمخوانیِ قطعی — کارت به نام این کد ملی نیست؛ هیچ چیزی ثبت نمی‌شود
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
            'sheba_verified_at' => $shebaVerifiedAt,
        ]);

        $this->closeAdd();

        // v0.69.0 — the bank card completes a checklist step of the seller
        // home — flush the memo so the step vanishes at once.
        SellerOnboarding::flush((int) $seller->id);

        // list lives in the #[Lazy] child now — tell it to re-query
        // (was: unset($this->cards) on the single component)
        $this->dispatch('ip-cards-changed');

        $stamps = array_filter([
            $cardVerifiedAt !== null ? 'کارت ✅' : null,
            $shebaVerifiedAt !== null ? 'شبا ✅' : null,
        ]);

        $this->dispatch('panel-toast', type: 'success', message: $stamps !== []
            ? 'کارت بانکی ثبت شد و مالکیت آن با استعلام کد ملی تأیید شد ('.implode(' · ', $stamps).'). ✅'
            : (trim((string) $inquiryNote) !== ''
                ? $inquiryNote
                : 'کارت بانکی ثبت شد. ✅'));
    }

    /**
     * v0.89.0 — the IDENTITY GATE of the bank-card flow (owner rule):
     * «وقتی احراز هویت کارت بانکی فعال هست، اول باید برسی بشه که اطلاعات
     * شخصی احراز و یا استعلام موفق داشته یا خیر، اگر نبود باید بگه اول
     * اونجارو تکمل کنه». Only meaningful when a bank matching service is
     * actually configured — otherwise the legacy behavior stays.
     *
     *  · no valid national code on «اطلاعات شخصی» → «کامل کنید»;
     *  · v0.90.0 — the identity itself must be ESTABLISHED, independent of
     *    whether the شاهکار service happens to be on: either an inquiry
     *    lock (استعلام موفق) or the admin's approval. Before, when only
     *    the card/sheba matching was enabled (شاهکار خاموش), a mere valid
     *    code slipped through and the card was created — the owner saw the
     *    message but the card was still added.
     *
     * @return string|null null = the gate is open.
     */
    private function identityGateMessage($seller): ?string
    {
        $cardActive = IdentityInquiry::active(IdentityInquiry::SERVICE_CARD);
        $shebaActive = IdentityInquiry::active(IdentityInquiry::SERVICE_SHEBA);

        if (! $cardActive && ! $shebaActive) {
            return null; // هیچ استعلامِ بانکی فعال نیست — رفتار قدیمی
        }

        $verification = SellerIdentity::forSeller((int) $seller->id);

        $code = (string) ($verification?->national_code ?? '');

        if ($code === '' || ! SellerIdentity::isValidNationalCode($code)) {
            return 'برای افزودن کارت بانکی، ابتدا «اطلاعات شخصی» را در پنل فروشنده کامل کنید و کد ملی خود را ثبت نمایید — مالکیتِ کارت با کد ملی استعلام می‌شود.';
        }

        if (! $verification->isNationalCodeLocked()
            && (string) $verification->status !== SellerVerification::STATUS_APPROVED) {
            return 'برای افزودن کارت بانکی، «اطلاعات شخصی» شما باید احراز شده باشد یا استعلامِ کد ملی‌اش موفق بوده باشد — فعلاً احراز نشده است؛ ابتدا «اطلاعات شخصی» را تکمیل و احراز کنید، سپس کارت اضافه کنید.';
        }

        return null;
    }

    /**
     * v0.87.0/v0.89.0 — «هر سرویس بررسی کارت و کدملی بررسی بشه که مطلق به
     * فروشنده باشه» — one paid ownership call per ENABLED service when the
     * seller has a checksum-valid national code on «اطلاعات شخصی»:
     *   matched=true  → [stamp, …]             (with the stamp)
     *   matched=false → [false, …, message]    (card creation REJECTED)
     *   unusable      → [null, …, warning]     (created WITHOUT the stamp)
     *   unconfigured  → [null, null, '']       (silently as before)
     *
     * @return array{Immutable|false|null, Immutable|false|null, string}
     */
    private function verifyOwnership($seller): array
    {
        if (! IdentityInquiry::active(IdentityInquiry::SERVICE_CARD)
            && ! IdentityInquiry::active(IdentityInquiry::SERVICE_SHEBA)) {
            return [null, null, ''];
        }

        $verification = SellerIdentity::forSeller((int) $seller->id);

        $code = (string) ($verification?->national_code ?? '');

        if ($code === '' || ! SellerIdentity::isValidNationalCode($code)) {
            return [null, null, 'کارت بدون استعلام ذخیره شد — برای تأیید مالکیت کارت، ابتدا کد ملی خود را در «اطلاعات شخصی» ثبت کنید.'];
        }

        $cardVerifiedAt = null;
        $shebaVerifiedAt = null;
        $notes = [];

        if (IdentityInquiry::active(IdentityInquiry::SERVICE_CARD)) {
            $result = IdentityInquiry::matchCard($code, $this->cardNumber, $verification->birth_date);

            if ($result['ok'] && $result['matched'] === true) {
                $cardVerifiedAt = now();
            } elseif ($result['ok'] && $result['matched'] === false) {
                return [false, null, 'استعلام بانکی: این کارت به نام کد ملی شما ('.Fmt::toFa($code)
                    .') ثبت نشده است — کارت ثبت نشد؛ اگر کارت به نام شماست، کد ملی را در «اطلاعات شخصی» اصلاح کنید یا با پشتیبانی تیکت بزنید.'];
            } else {
                $notes[] = $result['message'];
            }
        }

        if (IdentityInquiry::active(IdentityInquiry::SERVICE_SHEBA)) {
            $result = IdentityInquiry::matchSheba($code, 'IR'.$this->shebaDigits, $verification->birth_date);

            if ($result['ok'] && $result['matched'] === true) {
                $shebaVerifiedAt = now();
            } elseif ($result['ok'] && $result['matched'] === false) {
                return [null, false, 'استعلام شبا: این شبا به نام کد ملی شما ('.Fmt::toFa($code)
                    .') ثبت نشده است — کارت ثبت نشد؛ اگر شبا به نام شماست، کد ملی را در «اطلاعات شخصی» اصلاح کنید یا با پشتیبانی تیکت بزنید.'];
            } else {
                $notes[] = $result['message'];
            }
        }

        return [$cardVerifiedAt, $shebaVerifiedAt, trim(implode(' ', $notes))];
    }

    /** Child deleted / re-defaulted a card → re-render the shell so the
     * «X از ۵» counter and the empty-state warning stay honest. */
    #[On('ip-cards-count-changed')]
    public function onCardsCountChanged(): void
    {
        // empty on purpose: the handled event marks this component dirty
        // and render() below re-queries the count.
    }

    /** v0.89.0 — the identity gate rendered as a banner inside the add-card
     * modal (null = everything is verified, the modal shows no warning). */
    public function getIdentityGateProperty(): ?string
    {
        $seller = auth('seller')->user();

        return $seller ? $this->identityGateMessage($seller) : null;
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
