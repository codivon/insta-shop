<?php

namespace App\Livewire\Seller;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Shop;
use App\Models\ShopAttribute;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * «ویژگی‌های فروشگاه» — attribute fields manager.
 *
 * NOT #[Lazy] anymore (v0.39.0 sweep R2-6a): the static shell (sticky
 * header, flash banner, the add-attribute form) renders inline with the
 * page HTML — «هدر، عنوان‌ها، متن‌ها، دکمه‌ها، فیلدها جزو موارد ثابت
 * هستند». ONLY the attributes list (cards + per-attribute value editors)
 * is a separate #[Lazy] child: AttributeList, which streams in with its
 * own same-height skeleton. After addAttribute() the parent notifies the
 * isolated child via the `attr-added` event so the list refreshes.
 */
#[Layout('layouts.seller-slot')]
class AttributeManager extends Component
{
    use NotifiesOnValidation;

    /** new-attribute form */
    public string $name = '';

    public string $type = 'select';

    protected function shop(): Shop
    {
        return once(function (): Shop {
            $seller = auth('seller')->user();

            if (! $seller) {
                // نشست فروشنده منقضی شده — به شیت ورود هدایت می‌شویم.
                $this->redirect(route('seller.login'), navigate: true);

                return new Shop;
            }

            return Shop::ensureForSeller($seller);
        });
    }

    /** Add a new attribute field (نام + نوع ویژگی). */
    public function addAttribute(): void
    {
        $this->validateWithToast(fn () => $this->validate([
            'name' => [
                'required', 'string', 'min:1', 'max:80',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $taken = $this->shop()->attributes()
                        ->where('name', trim((string) $value))
                        ->exists();

                    if ($taken) {
                        $fail('ویژگی‌ای با این نام از قبل دارید.');
                    }
                },
            ],
            'type' => ['required', 'in:'.implode(',', array_keys(ShopAttribute::TYPES))],
        ], [
            'name.required' => 'نام ویژگی را وارد کنید (مثال: جنس، مدل، ...).',
            'name.max' => 'نام ویژگی حداکثر ۸۰ کاراکتر است.',
        ]));

        $shop = $this->shop();

        $shop->attributes()->create([
            'name' => trim($this->name),
            'type' => $this->type,
            'sort' => ((int) $shop->attributes()->max('sort')) + 1,
        ]);

        $this->name = '';
        $this->type = 'select';

        $this->dispatch('panel-toast', type: 'success', message: 'ویژگی جدید اضافه شد.');

        // فرزند Lazy ایزوله است — فهرست ویژگی‌ها را با ایونت تازه کن
        $this->dispatch('attr-added');
    }

    public function render()
    {
        return view('livewire.seller.attribute-manager', [
            'shopId' => $this->shop()->id,
        ])->title('ویژگی‌های فروشگاه');
    }
}
