<?php

namespace App\Livewire\Seller;

use App\Models\Carrier;
use Illuminate\Support\Collection;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * فهرست روش‌های ارسال فروشگاه — فرزند #[Lazy] جدا از پوستهٔ ShippingPage
 * (الگوی تأییدشدهٔ ProfilePage + ProfileStats، بچ R2-6b).
 *
 * The shipping page shell (header, «جدید» button, the ENTIRE create/edit
 * modal with all its fields) renders INSTANTLY with the page HTML; only
 * this carriers list streams in behind a same-height skeleton.
 *
 * Owns the LIST + its row actions: toggle (فعال/غیرفعال), delete
 * (+ its 'shipping-toast' — heard by the shell's @shipping-toast.window
 * Alpine listener) and «ویرایش», which bridges to the parent's modal via
 * dispatch('ip-shipping-edit', id:) — the form state lives on the parent.
 * After the parent's createCarrier() the parent dispatches
 * 'ip-shipping-changed' and this child re-queries.
 *
 * Null-seller guard: #[Lazy] children render via /livewire/update which
 * BYPASSES panel.auth → expired session must redirect to login.
 */
#[Lazy]
class ShippingList extends Component
{
    public int $shopId = 0;

    public function mount(int $shopId): void
    {
        $this->shopId = $shopId;
    }

    public function placeholder()
    {
        return view('livewire.partials.shipping-list-skeleton');
    }

    /* ───────────────────────── row actions ───────────────────────── */

    /** Row «ویرایش» → the parent's create/edit modal (form lives there). */
    public function edit(int $id): void
    {
        $this->dispatch('ip-shipping-edit', id: $id);
    }

    public function toggleCarrier(int $id): void
    {
        $carrier = Carrier::query()->where('shop_id', $this->shopId)->find($id);

        if ($carrier) {
            $carrier->update(['is_active' => ! $carrier->is_active]);
        }
    }

    public function deleteCarrier(int $id): void
    {
        $carrier = Carrier::query()->where('shop_id', $this->shopId)->find($id);

        if (! $carrier) {
            return;
        }

        if ($carrier->image_path) {
            \Storage::disk('public')->delete($carrier->image_path);
        }

        $carrier->cities()->detach();
        $carrier->delete();

        unset($this->carriers);

        $this->dispatch('shipping-toast', message: 'روش ارسال حذف شد.');
    }

    /** Parent created/updated a carrier → re-query the list. */
    #[On('ip-shipping-changed')]
    public function refreshList(): void
    {
        unset($this->carriers);
    }

    /* ───────────────────────── data ───────────────────────── */

    public function getCarriersProperty(): Collection
    {
        return Carrier::query()
            ->where('shop_id', $this->shopId)
            ->with(['cities:id,province_id,name', 'originProvince:id,name', 'originCity:id,name', 'tariffs'])
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه TypeError
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.shipping-list-skeleton');
        }

        return view('livewire.seller.shipping-list', [
            'carriers' => $this->carriers,
        ]);
    }
}
