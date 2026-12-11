<?php

namespace App\Livewire\Seller;

use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Seller — گزارش‌ها (reports) — static shell (v0.38.0 R2-6b).
 *
 * NOT #[Lazy] anymore: the page SHELL (sticky header) renders inline with
 * the page HTML and wire:navigate swaps it instantly — client rule:
 * «هدر، عنوان ها، متن ها، دکمه ها، فلد ها جزو موارد ثابت هستند». ALL the
 * report data + its driving controls (granularity tabs, Jalali date
 * fields, CSV buttons, charts, stats, top products) live in ONE #[Lazy]
 * child: ReportsCharts, which streams in behind a same-height skeleton.
 *
 * WHY the tabs/date fields/CSV buttons are inside the child (and not this
 * shell): per the approved decision tree, «list-driving filters inside
 * the child when they directly drive the query» — every one of them
 * directly drives the sales/views chart queries (setSalesMode /
 * $wire.set on salesFrom…) AND their wire:loading overlays + the summary
 * chips they feed are interleaved with the chart data inside the same
 * cards, so a shell/child cut would have needed six children and broken
 * the wire:target pairing. This mirrors the ProfileStats precedent:
 * static chrome instant, the whole data region streams as one block.
 */
#[Layout('layouts.seller-slot')]
class ReportsPage extends Component
{
    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.seller-page-skeleton');
        }

        return view('livewire.seller.reports-page', [
            'shopId' => (int) ($seller->shop?->id ?? 0),
        ])->title('گزارش‌ها');
    }
}
