<?php

namespace App\Livewire\Customer;

use App\Models\Category;
use App\Support\Seo;
use App\Support\Theme;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * صفحهٔ اصلی مشتری — پوستهٔ ثابت لحظه‌ای (الگوی v0.42.0، همانهٔ
 * Seller\Home + Seller\HomeStats).
 *
 * NOT a data page anymore: the page HTML paints instantly with only the
 * static chrome — sticky in-feed search pill (theme toggle included),
 * promo strip and the «خرید بر اساس دسته‌بندی» grid — and streams every
 * data part through FOUR #[Lazy] islands that render after page load with
 * their own same-height skeletons:
 *
 *   customer.home-rings            → story rings (opens the nested viewer)
 *   customer.home-showcase top     → hero banner slider + «نردبان‌ها» strip
 *   customer.home-showcase bottom  → flash sale + banner cards + shops
 *   customer.home-feed             → search/sort + product feed + infinite
 *                                    scroll + addToCart/toggleFavorite
 *
 * WHY search stays on THIS parent: the pill is sticky chrome painted with
 * the page HTML; every keystroke re-renders only this 0-query blade (the
 * islands are stubbed server-side) and streams the new term into
 * HomeFeed via a #[Reactive] prop — the same single HTTP round-trip the
 * old monolith used, but the showcase queries never re-run. The
 * search-hidden sections (promo strip → spotlight shops) stay MOUNTED
 * inside a `wire:show` wrapper instead of @if so clearing the search
 * reveals them instantly instead of re-streaming skeletons.
 *
 * topCategories is the ONLY query here — reference data cached 300s as
 * PLAIN ARRAYS (config/cache.php serializable_classes = false → no
 * Eloquent models may cross a cache round-trip).
 */
#[Layout('layouts.customer-slot')]
class Home extends Component
{
    /**
     * Search term — typed in the sticky pill below, mirrored reactively
     * into HomeFeed (#[Reactive]) where the actual feed/search logic lives.
     */
    public string $search = '';

    /**
     * Basalam-style «خرید بر اساس دسته‌بندی» chips — first 7 root
     * categories. Cached as plain arrays for 300s: the chips are pure
     * reference data (id/name/image) and every debounced search keystroke
     * re-renders THIS component, so the 1 query must not repeat.
     */
    public function getTopCategoriesProperty(): array
    {
        return Cache::remember('customer:home:top-categories', 300, function () {
            return Category::query()
                ->whereNull('parent_id')
                ->orderBy('sort')
                ->orderBy('id')
                ->limit(7)
                ->get(['id', 'name', 'image'])
                ->map(fn (Category $category) => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'image' => (string) $category->image,
                ])
                ->all();
        });
    }

    public function render(): View
    {
        return view('livewire.customer.home', [
            'topCategories' => $this->topCategories,
        ])->title('فروشگاه '.Theme::resolve()['app_name'])
            ->layoutData(['seo' => Seo::home()]);
    }
}
