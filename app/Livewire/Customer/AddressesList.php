<?php

namespace App\Livewire\Customer;

use App\Models\CustomerAddress;
use Illuminate\Support\Collection;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * فهرست آدرس‌های مشتری — فرزند #[Lazy] جدا از پوستهٔ AddressesPage (الگوی
 * TicketsList، بچ 2-b).
 *
 * The page shell (header, intro card, «آدرس جدید» button, create/edit modal
 * with the full province/city form, delete confirm, toast) renders INSTANTLY
 * with the page HTML — the form needs the provinces list, so it stays in the
 * parent. This list streams in behind a same-height skeleton.
 *
 * Bridges (no orphaned pairs):
 *  • child → parent : the card buttons (پیش‌فرض کن / ویرایش / حذف) dispatch
 *    'customer-address-make-default' / 'customer-address-edit' /
 *    'customer-address-delete' — the ACTIONS live in the parent (the modals
 *    do too); this child only renders the list.
 *  • parent → child : after saveAddress() / makeDefault() / deleteAddress()
 *    the parent dispatches 'customer-addresses-changed' → this child
 *    re-queries its list (the old single-render covered it).
 *
 * Null-customer guard: #[Lazy] children render via /livewire/update which
 * BYPASSES panel.auth → expired session must redirect to shop.login, not
 * crash (mirror Seller\Support\TicketsList).
 */
#[Lazy]
class AddressesList extends Component
{
    public function placeholder()
    {
        return view('livewire.partials.customer-addresses-list-skeleton');
    }

    /** Parent mutated the address book → re-query the list. */
    #[On('customer-addresses-changed')]
    public function refreshList(): void
    {
        unset($this->addresses); // bust the per-request computed cache
    }

    /* ── card buttons → the actions live in the parent ── */

    public function setDefault(int $id): void
    {
        $this->dispatch('customer-address-make-default', id: $id);
    }

    public function requestEdit(int $id): void
    {
        $this->dispatch('customer-address-edit', id: $id);
    }

    public function requestDelete(int $id): void
    {
        $this->dispatch('customer-address-delete', id: $id);
    }

    // ── Computed data ────────────────────────────────────────────────

    public function getAddressesProperty(): Collection
    {
        $customerId = (int) auth('customer')->id();

        return $customerId > 0
            ? CustomerAddress::query()->forCustomer($customerId)->get()
            : collect();
    }

    public function render()
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('shop.login'), navigate: true);

            return view('livewire.partials.customer-addresses-list-skeleton');
        }

        return view('livewire.customer.addresses-list', [
            'addresses' => $this->addresses,
        ]);
    }
}
