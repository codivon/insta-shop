<?php

namespace App\Livewire\Customer;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\CustomerBankCard;
use App\Support\Banking;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Customer — کارت بانکی من (v0.70.0 — W1): ONLY ONE card per customer
 * (owner request) — the withdrawal destination of the customer wallet.
 * unique(customer_id) in the DB; the UI offers add / edit / delete of
 * that single card. Card + sheba validated with the same Banking
 * helpers as the seller panel (Luhn + mod-97).
 */
#[Layout('layouts.customer-slot')]
class BankCardsPage extends Component
{
    use NotifiesOnValidation;

    /* ── card modal (add or edit — one card max) ── */
    public bool $addOpen = false;

    /** When set, the modal edits this card instead of creating. */
    public ?int $editId = null;

    public string $cardName = '';

    /** Display value — «6037 6912 3456 7890» (groups of 4, as the user types). */
    public string $cardNumber = '';

    /** Numeric part of the sheba ONLY (۲۴ رقم) — the «IR» prefix lives outside the input. */
    public string $shebaDigits = '';

    /* ───────────────────────── modal ───────────────────────── */

    public function openAdd(): void
    {
        if ($this->hasCard()) {
            $this->dispatch('panel-toast', type: 'warning', message: 'فقط یک کارت بانکی می‌توانید ثبت کنید — کارت فعلی را ویرایش کنید.');

            return;
        }

        $this->resetErrorBag();
        $this->editId = null;
        $this->cardName = '';
        $this->cardNumber = '';
        $this->shebaDigits = '';
        $this->addOpen = true;
    }

    public function openEdit(int $cardId): void
    {
        $card = $this->ownedCard($cardId);

        if (! $card) {
            return;
        }

        $this->resetErrorBag();
        $this->editId = $card->id;
        $this->cardName = (string) $card->holder_name;
        $this->cardNumber = trim(implode(' ', str_split(Banking::digitsOnly((string) $card->card_number), 4)));
        $this->shebaDigits = Banking::digitsOnly((string) $card->sheba);
        $this->addOpen = true;
    }

    public function closeAdd(): void
    {
        $this->addOpen = false;
        $this->editId = null;
        $this->cardName = '';
        $this->cardNumber = '';
        $this->shebaDigits = '';
        $this->resetErrorBag();
    }

    /** Delete the single card (a pending withdrawal keeps its snapshot). */
    public function deleteCard(int $cardId): void
    {
        $card = $this->ownedCard($cardId);

        if (! $card) {
            return;
        }

        $card->delete();

        $this->dispatch('panel-toast', type: 'success', message: 'کارت بانکی حذف شد.');
    }

    /* ─────────────────── live input hygiene ─────────────────── */

    public function updatedCardNumber(mixed $value): void
    {
        $digits = Banking::digitsOnly((string) $value);

        $this->cardNumber = trim(implode(' ', str_split($digits, 4)));
    }

    public function updatedShebaDigits(mixed $value): void
    {
        $this->shebaDigits = mb_substr(Banking::digitsOnly((string) $value), 0, 24);
    }

    /* ───────────────────────── actions ───────────────────────── */

    public function submitCard(): void
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            $this->redirect(route('shop.login'), navigate: true);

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
            'cardNumber' => ['required', 'digits:16'],
            'shebaDigits' => ['required', 'digits:24'],
        ], [
            'cardName.required' => 'نام و نام خانوادگی صاحب کارت را وارد کنید.',
            'cardName.min' => 'نام باید حداقل ۳ حرف باشد.',
            'cardNumber.required' => 'شماره کارت را وارد کنید.',
            'cardNumber.digits' => 'شماره کارت باید ۱۶ رقم باشد.',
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

        // ONE CARD RULE — the customer may hold exactly one card: the edit
        // path updates it, the add path is refused when one exists already
        // (the DB unique(customer_id) is the final net).
        $existing = CustomerBankCard::query()->where('customer_id', $customer->id)->orderBy('id')->first();

        if ($this->editId !== null && $existing !== null && (int) $existing->id !== $this->editId) {
            $this->addError('cardNumber', 'فقط یک کارت بانکی مجاز است.');

            return;
        }

        if ($this->editId !== null && $existing !== null) {
            $existing->forceFill([
                'holder_name' => $this->cardName,
                'card_number' => $this->cardNumber,
                'sheba' => $fullSheba,
            ])->save();
        } else {
            if ($existing !== null) {
                $this->addError('cardNumber', 'فقط یک کارت بانکی می‌توانید ثبت کنید — کارت فعلی را ویرایش کنید.');

                return;
            }

            CustomerBankCard::query()->create([
                'customer_id' => $customer->id,
                'holder_name' => $this->cardName,
                'card_number' => $this->cardNumber, // raw 16 digits, no spaces
                'sheba' => $fullSheba,        // stored as IR + 24 digits
            ]);
        }

        $this->closeAdd();

        $this->dispatch('panel-toast', type: 'success', message: 'کارت بانکی ذخیره شد. ✅');
    }

    /* ───────────────────────── data ───────────────────────── */

    protected function hasCard(): bool
    {
        $customerId = (int) auth('customer')->id();

        return $customerId > 0 && CustomerBankCard::query()->where('customer_id', $customerId)->exists();
    }

    /** The card only when it really belongs to the logged-in customer. */
    protected function ownedCard(int $cardId): ?CustomerBankCard
    {
        $customerId = (int) auth('customer')->id();

        if ($customerId <= 0) {
            return null;
        }

        return CustomerBankCard::query()->where('customer_id', $customerId)->whereKey($cardId)->first();
    }

    /** The customer's ONE card (null when none). */
    public function getCardProperty(): ?CustomerBankCard
    {
        $customerId = (int) auth('customer')->id();

        return $customerId > 0
            ? CustomerBankCard::query()->where('customer_id', $customerId)->orderBy('id')->first()
            : null;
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
        if (! auth('customer')->check()) {
            $this->redirect(route('shop.login'), navigate: true);

            return view('livewire.customer.bank-cards-page', [
                'card' => null,
                'cardDigits' => '',
                'cardValid' => null,
                'shebaValid' => null,
            ]);
        }

        return view('livewire.customer.bank-cards-page', [
            'card' => $this->card,
            'cardDigits' => $this->cardDigits,
            'cardValid' => $this->cardValid,
            'shebaValid' => $this->shebaValid,
        ])->title('کارت بانکی من');
    }
}
