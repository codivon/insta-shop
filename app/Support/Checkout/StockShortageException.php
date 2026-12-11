<?php

namespace App\Support\Checkout;

use App\Support\Fmt;
use RuntimeException;

/**
 * v0.42.0 — raised when a checkout step (order creation, the stock
 * reservation at the payment hand-off, or the final decrement inside
 * finalizePaid) cannot take the ordered quantity because the shelf went
 * dry UNDER us.
 *
 * The message is customer-facing (Persian, names the product) — callers
 * surface it as the checkout/cart error so the «۱ عدد مانده و دو نفر
 * همزمان پرداخت را زدند» scenario always answers ONE winner and ONE
 * clear error, instead of a silent oversell or a silently capped order.
 */
class StockShortageException extends RuntimeException
{
    public static function forLine(string $productName, int $available): self
    {
        $left = $available > 0
            ? 'موجودی این کالا فقط '.Fmt::fa($available).' عدد است'
            : 'این کالا موجود نیست';

        return new self('موجودی «'.$productName.'» برای تکمیل سفارش کافی نیست — '.$left.'. سبد را اصلاح کنید.');
    }
}
