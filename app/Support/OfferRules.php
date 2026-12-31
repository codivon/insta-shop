<?php

namespace App\Support;

/**
 * قاعدهٔ «انتخاب پیش‌فرض فروشنده/تنوع» در صفحهٔ محصول (v0.80.0).
 *
 * یک کالای کاتالوگ مشترک را چند فروشنده می‌فروشند و یک ترکیبِ تنوع ممکن
 * است چند پیشنهاد داشته باشد. این قاعده (تنظیمات عمومی →
 * shop.default_offer_rule) تعیین می‌کند کدام پیشنهاد به‌عنوان پیش‌فرض روی
 * کادر قیمت بنشیند و در «فروشندگان این تنوع» بالا بیاید. مشتری همیشه
 * می‌تواند از همان بخش، فروشندهٔ دیگری را انتخاب کند.
 *
 * هم‌یشه «موجود» بر «ناموجود» ترجیح دارد (هیچ قاعده‌ای پیشنهادِ ناموجود
 * را وقتی پیشنهادِ موجود هست پیش‌فرض نمی‌کند) و tie-break نهایی
 * «صفحهٔ خودِ کالا → قیمت → شناسه» است.
 */
class OfferRules
{
    /** Allowed values of setting shop.default_offer_rule → Persian labels. */
    public const RULES = [
        'cheapest' => 'کمترین قیمت',
        'most_expensive' => 'بیشترین قیمت',
        'best_selling' => 'پرفروش‌ترین',
        'most_stock' => 'بیشترین موجودی',
        'least_stock' => 'کمترین موجودی',
        'featured_seller' => 'فروشندهٔ منتخب',
        'top_rated' => 'بیشترین امتیاز',
    ];

    /** The settings key this rule lives under. */
    public const SETTING_KEY = 'shop.default_offer_rule';

    /** Default rule (کمترین قیمت — خواستهٔ صاحب سایت). */
    public const DEFAULT = 'cheapest';

    /** Validate a stored/requested rule value, falling back to the default. */
    public static function normalize(?string $rule): string
    {
        return $rule !== null && array_key_exists($rule, self::RULES) ? $rule : self::DEFAULT;
    }

    /** Persian label of a (possibly invalid) rule value. */
    public static function label(?string $rule): string
    {
        return self::RULES[self::normalize($rule)];
    }
}
