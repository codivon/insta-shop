<?php

namespace App\Livewire\Customer;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Customer;
use App\Support\JDate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Customer — «پروفایل من» — static shell (v0.42 batch 2-b).
 *
 * NOT lazy: the SHELL (identity card, name form, links menu, logout, about)
 * renders inline with the page HTML — client rule: «موارد ثابت هایی که گفتم
 * اول کار باید لود بشه». The 3 stat boxes are a separate #[Lazy] child:
 * ProfileStats, which streams in behind a same-height skeleton and runs its
 * own single withCount query (favorites/orders/cart.items).
 *
 * The «سفارش‌های من» row of the links menu keeps a lightweight orders count
 * (one indexed COUNT) so the menu itself stays static and paints instantly.
 */
#[Layout('layouts.customer-slot')]
class ProfilePage extends Component
{
    use NotifiesOnValidation;

    public string $full_name = '';

    public function mount(): void
    {
        $this->full_name = (string) ($this->customer()?->full_name ?? '');
    }

    protected function rules(): array
    {
        return [
            'full_name' => ['nullable', 'string', 'min:3', 'max:60'],
        ];
    }

    protected function messages(): array
    {
        return [
            'full_name.min' => 'نام باید حداقل ۳ حرف باشد.',
            'full_name.max' => 'نام حداکثر ۶۰ حرف است.',
        ];
    }

    public function saveName(): void
    {
        $this->validateWithToast(fn () => $this->validate());

        $this->customer()?->update([
            'full_name' => trim($this->full_name) !== '' ? trim($this->full_name) : null,
        ]);

        $this->dispatch('profile-toast', message: 'نام شما ذخیره شد. ✅');
    }

    // ── Computed data ────────────────────────────────────────────────

    /** Count for the «سفارش‌های من» menu row only — the 3 stat boxes live in the Lazy ProfileStats child. */
    public function getOrdersCountProperty(): int
    {
        return (int) ($this->customer()?->orders()->count() ?? 0);
    }

    public function getJoinedAtProperty(): string
    {
        $customer = $this->customer();

        if (! $customer?->created_at) {
            return '';
        }

        return JDate::date($customer->created_at);
    }

    public function render()
    {
        $customer = $this->customer();

        if (! $customer) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه TypeError
            // (همان گارد صفحات فروشنده؛ mirror Seller\Support\TicketsPage).
            $this->redirect(route('shop.login'), navigate: true);

            return view('livewire.partials.customer-profile-stats-skeleton');
        }

        return view('livewire.customer.profile-page', [
            'customer' => $customer,
            'ordersCount' => $this->ordersCount,
            'joinedAt' => $this->joinedAt,
        ])->title('پروفایل');
    }

    // ── Helpers ──────────────────────────────────────────────────────

    private function customer(): ?Customer
    {
        return auth('customer')->user();
    }
}
