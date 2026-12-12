<?php

namespace App\Livewire\Customer;

use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * صفحهٔ دسته‌بندی‌ها — پوستهٔ ثابت لحظه‌ای (v0.42.0، الگوی Seller\Home).
 *
 * The page paints instantly: the sticky header (icon + «دسته‌بندی‌ها» title
 * + search box shell) is all this component renders. The searchable grid —
 * the per-root sections AND the search results — streams in through the
 * #[Lazy] CategoriesGrid island with its own same-height skeleton.
 *
 * WHY search stays on THIS parent: the input is sticky chrome painted with
 * the page HTML; a keystroke re-renders only this 0-query blade and streams
 * the term into CategoriesGrid via a #[Reactive] prop — the island then
 * re-renders its tree from a 300s PLAIN-ARRAY cache (the old monolith
 * re-hydrated 1116 category MODELS on every keystroke) plus one live
 * results query.
 */
#[Layout('layouts.customer-slot')]
class CategoriesPage extends Component
{
    /** Free-text filter over every category name in the tree (drives the CategoriesGrid island reactively). */
    public string $search = '';

    public function render()
    {
        return view('livewire.customer.categories-page')
            ->title('دسته‌بندی‌ها')
            ->layoutData(['seo' => Seo::categories()]);
    }
}
