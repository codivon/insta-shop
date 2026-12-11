<?php

namespace App\Livewire\Seller;

use App\Models\ShopAttribute;
use App\Models\ShopAttributeValue;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * فهرست ویژگی‌های فروشگاه (کارت‌ها + ادیتور مقادیر هر کارت) — فرزند
 * #[Lazy] جدای از صفحهٔ «ویژگی‌های فروشگاه» (sweep R2-6a).
 *
 * The AttributeManager page shell (header + add-attribute form) renders
 * INSTANTLY; only this child streams in after page load with its own
 * same-height skeleton. The child owns the list and its row actions
 * (add/delete value, delete attribute); the parent's addAttribute()
 * notifies it through the `attr-added` event.
 *
 * IMPORTANT: #[Lazy] children render via /livewire/update which BYPASSES
 * panel.auth → every commit must null-guard the seller (redirect to the
 * login sheet + return the skeleton, never a TypeError).
 */
#[Lazy]
class AttributeList extends Component
{
    public int $shopId = 0;

    /** per-attribute new value inputs: [attributeId => value] */
    public array $newValue = [];

    /** per-attribute new color hex: [attributeId => #RRGGBB] */
    public array $newHex = [];

    public function placeholder()
    {
        return view('livewire.partials.attribute-list-skeleton');
    }

    /** فرزند ایزوله است — بعد از افزودن ویژگی در والد، همین‌جا تازه می‌شویم. */
    #[On('attr-added')]
    public function refreshList(): void {}

    public function deleteAttribute(int $attributeId): void
    {
        if (! $this->sellerGuard()) {
            return;
        }

        $attribute = $this->findAttribute($attributeId);

        if ($attribute) {
            $attribute->delete();

            // فرزندِ صفحه است — فلش والد با کامیت فرزند رندر نمی‌شود؛
            // بازخورد را با توست سراسری می‌دهیم (جای session('attr-flash')).
            $this->dispatch('panel-toast', message: 'ویژگی حذف شد.', type: 'success');
        }
    }

    /** Add a value (مقدار) to an attribute. */
    public function addValue(int $attributeId): void
    {
        if (! $this->sellerGuard()) {
            return;
        }

        $attribute = $this->findAttribute($attributeId);

        if (! $attribute) {
            return;
        }

        $value = trim((string) ($this->newValue[$attributeId] ?? ''));

        $this->validateWithToast(fn () => $this->validate([
            "newValue.$attributeId" => ['required', 'string', 'max:80'],
        ], [
            "newValue.$attributeId.required" => 'مقدار را وارد کنید.',
            "newValue.$attributeId.max" => 'مقدار حداکثر ۸۰ کاراکتر است.',
        ]));

        $hex = null;

        if ($attribute->type === 'color') {
            $candidate = trim((string) ($this->newHex[$attributeId] ?? ''));

            if ($candidate !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $candidate)) {
                $hex = strtolower($candidate);
            }
        }

        $attribute->values()->create([
            'value' => $value,
            'color_hex' => $hex,
            'sort' => ((int) $attribute->values()->max('sort')) + 1,
        ]);

        $this->newValue[$attributeId] = '';
        $this->newHex[$attributeId] = '#D62976';
    }

    public function deleteValue(int $valueId): void
    {
        if (! $this->sellerGuard()) {
            return;
        }

        $value = ShopAttributeValue::query()
            ->whereKey($valueId)
            ->whereHas('attribute', fn ($q) => $q->where('shop_id', $this->shopId))
            ->first();

        if ($value) {
            $value->delete();
        }
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.attribute-list-skeleton');
        }

        $attributeList = ShopAttribute::query()
            ->where('shop_id', $this->shopId)
            ->with('values')
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return view('livewire.seller.attribute-list', [
            'attributeList' => $attributeList,
        ]);
    }

    private function findAttribute(int $attributeId): ?ShopAttribute
    {
        return ShopAttribute::query()
            ->where('shop_id', $this->shopId)
            ->whereKey($attributeId)
            ->first();
    }

    /**
     * گارد نشست منقضی روی مسیر update (کامیت‌ها میدل‌ور panel.auth را
     * رد نمی‌کنند) — اکشن‌های تغییردهنده داده نباید بی‌احراز هویت اجرا شوند.
     */
    private function sellerGuard(): bool
    {
        if (auth('seller')->user() === null) {
            $this->redirect(route('seller.login'), navigate: true);

            return false;
        }

        return true;
    }
}
