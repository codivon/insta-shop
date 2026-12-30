<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\ActivityLogger;
use App\Support\FaNorm;
use App\Support\Fmt;
use App\Support\SellerNotifier;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Admin — «کاتالوگ مشترک» (v0.79.0 — درخواست صاحب سایت: «در پنل مدیریت هم
 * بتوان کنترل کرد این تنوع‌ها را»).
 *
 * کنترل کامل گروه‌های کاتالوگ مشترک (v0.78.0) از یک نقطه:
 *
 *  - هر گروه (کالای ریشه + فروشندگان پیوسته) یک کارت می‌گیرد؛ جست‌وجو
 *    نرمال‌شده است (ی/ک عربی، نیم‌فاصله، ارقام) و اگر به «عضو» بخورد به
 *    ریشه تا می‌شود. ریشه‌های تک‌افتاده (بدون عضو) هم با جست‌وجو پیدا
 *    می‌شوند تا دو کالای تکراریِ مستقلِ قبلی قابل ادغام باشند.
 *  - تنوع‌های «همهٔ فروشندگان» هر گروه یک‌جا با نام فروشگاه نشان داده
 *    می‌شود و ادمین می‌تواند هر تنوع را فعال/غیرفعال کند یا حذف کند —
 *    جمع قیمت/موجودیِ همان محصول بلافاصله همگام می‌شود.
 *  - ساختار گروه قابل تغییر است: «خروج از گروه» (جداسازی عضو)، توقف/ادامهٔ
 *    انتشار عضو، و «ادغام گروه دیگر» (ریشهٔ دوم + اعضایش زیر ریشهٔ مقصد
 *    می‌روند — برای تکراری‌های قدیمی که قبل از v0.78 ساخته شده‌اند).
 *
 * NOTE: زنجیرهٔ مالی هرگز این صفحه را ملاقات نمی‌کند — attribution همان
 * variant → product → shop است؛ این صفحه فقط وضعیت/ساختار را عوض می‌کند.
 */
#[Layout('layouts.admin-slot')]
class SharedCatalogPage extends Component
{
    use GuardsPermissions;

    protected static string $permission = 'admin.catalog';

    public string $search = '';

    public int $perPage = 6;

    public bool $hasMore = true;

    /** گروهی که در حال انتخابِ «گروه مبدأ برای ادغام» است (کالای ریشهٔ مقصد). */
    public int $mergeFor = 0;

    public string $mergeQuery = '';

    /** پرش عمیق از فهرست محصولات (/admin/catalog?focus={rootId}) — هایلایت. */
    #[Url]
    public ?int $focus = null;

    public function updatingSearch(): void
    {
        $this->perPage = 6;
        $this->hasMore = true;
    }

    public function loadMore(): void
    {
        $this->perPage = min($this->perPage + 6, 48);
    }

    /* ══════════════════ merge picker ══════════════════ */

    public function openMergePicker(int $rootId): void
    {
        $this->mergeFor = $rootId;
        $this->mergeQuery = '';
    }

    public function closeMergePicker(): void
    {
        $this->mergeFor = 0;
        $this->mergeQuery = '';
    }

    /** ریشه‌های دیگرِ هم‌خانواده با عبارت جست‌وجو — برای ادغام با گروه باز. */
    public function getMergeResultsProperty(): array
    {
        if ($this->mergeFor === 0) {
            return [];
        }

        $term = trim($this->mergeQuery);

        if ($term === '') {
            return [];
        }

        $norm = FaNorm::normalize($term);
        $tokens = FaNorm::tokens($term);

        $query = Product::query()
            // فقط ریشه‌ها — عضو قابل ادغام نیست (خودش در گروهی است). ریشهٔ
            // تک‌افتادهٔ بدون عضو هم قابل ادغام است: ابزار اصلی درمانِ
            // تکراری‌های قدیمیِ قبل از v0.78 همین است.
            ->roots()
            ->where('products.id', '!=', $this->mergeFor)
            ->with('shop:id,name')
            ->when($norm !== '', fn (Builder $q) => $q->where(function (Builder $w) use ($norm, $tokens, $term) {
                $w->where('name_norm', 'like', '%'.$norm.'%');

                foreach ($tokens as $token) {
                    $w->orWhere('name_norm', 'like', '%'.$token.'%');
                }

                $w->orWhereHas('shop', fn (Builder $s) => $s->where('name', 'like', '%'.$term.'%'));
            }))
            ->orderByDesc('products.created_at')
            ->limit(8)
            ->get(['id', 'name', 'shop_id']);

        // شمار اعضای هر ریشه برای نمایش در ردیف پیشنهاد
        $counts = Product::query()
            ->whereIn('canonical_product_id', $query->pluck('id'))
            ->groupBy('canonical_product_id')
            ->selectRaw('canonical_product_id, count(*) as c')
            ->pluck('c', 'canonical_product_id');

        return $query->map(fn (Product $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'shop' => $p->shop?->name ?? '—',
            'members' => (int) ($counts[$p->id] ?? 0),
        ])->all();
    }

    /* ══════════════════ actions ══════════════════ */

    /** خروج یک فروشنده از گروه — دوباره کالای مستقل خودش می‌شود. */
    public function detachMember(int $memberId): void
    {
        $member = Product::query()->find($memberId);

        if (! $member || $member->canonical_product_id === null) {
            return;
        }

        $rootId = (int) $member->canonical_product_id;
        $member->forceFill(['canonical_product_id' => null])->save();

        ActivityLogger::log(
            'admin.catalog.detach',
            'عضو «'.$member->name.'» (فروشگاه «'.($member->shop?->name ?? '—').'») از گروه کاتالوگ #'.Fmt::fa($rootId).' جدا شد.',
            subject: $member,
            before: ['canonical_product_id' => $rootId],
            after: ['canonical_product_id' => null],
        );

        $this->dispatch('panel-toast', type: 'success', message: '«'.$member->name.'» از گروه جدا شد و کالای مستقل خودش شد.');
    }

    /** انتشار/توقف عضو — همان معنای togglePublish فهرست محصولات. */
    public function toggleMemberPublish(int $memberId): void
    {
        $member = Product::query()->find($memberId);

        if (! $member || $member->canonical_product_id === null) {
            return;
        }

        $member->update(['status' => $member->status === 'published' ? 'draft' : 'published']);

        SellerNotifier::notify(
            $member->shop?->seller_id,
            'product.status',
            $member->status === 'published' ? 'محصول شما منتشر شد ✅' : 'محصول شما از انتشار خارج شد',
            'محصول «'.$member->name.'» اکنون '.($member->status === 'published' ? 'در فروشگاه قابل مشاهده است.' : 'پیش‌نویس است و دیده نمی‌شود.'),
            route('seller.products.edit', $member),
            'package',
            $member,
        );

        $this->dispatch('panel-toast', type: 'success', message: 'وضعیت انتشار «'.$member->name.'» تغییر کرد.');
    }

    /** ادغام گروهِ مبدأ (یک ریشهٔ دیگر + اعضایش) زیر گروهِ بازِ انتخابگر. */
    public function mergeRoot(int $sourceId): void
    {
        $targetId = $this->mergeFor;

        if ($targetId === 0 || $sourceId === $targetId) {
            return;
        }

        $target = Product::query()->find($targetId);
        $source = Product::query()->find($sourceId);

        if (! $target || ! $source) {
            return;
        }

        // هر دو باید همین حالا ریشه باشند — عضو، قابل ادغام نیست
        if ($target->canonical_product_id !== null || $source->canonical_product_id !== null) {
            $this->dispatch('panel-toast', type: 'error', message: 'یکی از این دو کالا دیگر ریشه نیست — صفحه را بازخوانی کنید.');

            return;
        }

        $movedMembers = Product::query()
            ->where('canonical_product_id', $source->id)
            ->update(['canonical_product_id' => $target->id]);

        $source->forceFill(['canonical_product_id' => $target->id])->save();

        ActivityLogger::log(
            'admin.catalog.merge',
            'گروه «'.$source->name.'» (فروشگاه «'.($source->shop?->name ?? '—').'» با '.Fmt::fa($movedMembers).' عضو) زیر ریشهٔ «'.$target->name.'» ادغام شد.',
            subject: $target,
            before: ['canonical_product_id' => null],
            after: ['canonical_product_id' => $target->id],
        );

        $this->closeMergePicker();

        $this->dispatch('panel-toast', type: 'success', message: 'گروه «'.$source->name.'» با '.Fmt::fa($movedMembers + 1).' کالا زیر «'.$target->name.'» ادغام شد.');
    }

    /** فعال/غیرفعال‌کردن یک تنوع از هر فروشندهٔ گروه + همگام‌سازی جمع‌ها. */
    public function toggleVariant(int $variantId): void
    {
        $variant = ProductVariant::query()->find($variantId);

        if (! $variant) {
            return;
        }

        $variant->update(['status' => $variant->status === 'active' ? 'inactive' : 'active']);
        $variant->product?->syncAggregates();

        $this->dispatch('panel-toast', type: 'success', message: 'تنوع «'.$variant->label().'» '.($variant->status === 'active' ? 'فعال' : 'غیرفعال').' شد.');
    }

    /** حذف کامل یک تنوع (با مقادیر ویژگی‌هایش) + همگام‌سازی جمع‌ها. */
    public function deleteVariant(int $variantId): void
    {
        $variant = ProductVariant::query()->with('values')->find($variantId);

        if (! $variant) {
            return;
        }

        $label = $variant->label();
        $product = $variant->product;

        $variant->values()->delete();
        $variant->delete();
        $product?->syncAggregates();

        $this->dispatch('panel-toast', type: 'success', message: 'تنوع «'.$label.'» حذف شد.');
    }

    /* ══════════════════ data ══════════════════ */

    /**
     * شناسهٔ ریشهٔ هر تطبیق جست‌وجو — اگر عبارت به «عضو» بخورد به ریشهٔ
     * گروهش تا می‌شود؛ با تطبیق نام فروشگاه هم گروه پیدا می‌شود.
     */
    private function matchedRootIds(): array
    {
        $term = trim($this->search);

        if ($term === '') {
            return [];
        }

        $norm = FaNorm::normalize($term);
        $tokens = FaNorm::tokens($term);

        $matched = Product::query()
            ->where(function (Builder $w) use ($norm, $tokens, $term) {
                if ($norm !== '') {
                    $w->where('name_norm', 'like', '%'.$norm.'%');

                    foreach ($tokens as $token) {
                        $w->orWhere('name_norm', 'like', '%'.$token.'%');
                    }
                }

                $w->orWhereHas('shop', fn (Builder $s) => $s->where('name', 'like', '%'.$term.'%'));
            })
            ->get(['id', 'canonical_product_id']);

        return $matched->map(fn (Product $p) => $p->rootId())
            ->unique()
            ->values()
            ->all();
    }

    /** کارت‌های گروه: ریشه + اعضا + تنوع‌های همهٔ فروشندگان — بدون N+1. */
    private function groupCards(): array
    {
        $query = Product::query()
            ->roots()
            ->where('type', Product::TYPE_PHYSICAL)
            ->with(['shop:id,name,seller_id', 'mainImage', 'category:id,name']);

        $term = trim($this->search);

        if ($term !== '') {
            // جست‌وجو: ریشه‌های تطبیق‌یافته — حتی بدون عضو (برای ادغام دوتایی‌های قدیمی)
            $rootIds = $this->matchedRootIds();
            $query->whereIn('products.id', $rootIds === [] ? [0] : $rootIds);
        } else {
            // بدون جست‌وجو فقط گروه‌های واقعی (ریشهٔ دارای عضو)
            $query->whereHas('members');
        }

        // «پرجمیت‌ترین گروه» اول — زیرکوئری شمارش، بدون GROUP BY (MariaDB-safe)
        $query->orderByDesc(Product::query()
            ->from('products as gm')
            ->whereColumn('gm.canonical_product_id', 'products.id')
            ->selectRaw('count(*)'))
            ->orderByDesc('products.id');

        $total = (clone $query)->count();
        $roots = $query->limit($this->perPage)->get();
        $this->hasMore = $total > $this->perPage;

        $rootIds = $roots->pluck('id')->all();

        $members = $rootIds === [] ? collect() : Product::query()
            ->whereIn('canonical_product_id', $rootIds)
            ->with('shop:id,name,seller_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $memberCounts = $members
            ->groupBy('canonical_product_id')
            ->map(fn ($group) => $group->count());

        // array_merge الزامی است: union با + روی کلیدهای عددیِ هر دو لیست،
        // شناسهٔ اعضا را می‌بلعد و تنوع‌های فروشندگان پیوسته خالی می‌ماند.
        $allIds = array_merge($rootIds, $members->pluck('id')->all());

        $variants = $allIds === [] ? collect() : ProductVariant::query()
            ->whereIn('product_id', $allIds)
            ->with(['values.attribute:id,name', 'values.value:id,value'])
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            // toBase: groupBy روی Eloquent\Collection همچنان Eloquent می‌سازد و
            // only()/get() آن معنای «کلید اصلی مدل» می‌گیرد — پایه‌ای می‌کنیم.
            ->toBase()
            ->groupBy('product_id');

        $cards = $roots->map(function (Product $root) use ($members, $memberCounts, $variants) {
            $groupMembers = $members->where('canonical_product_id', $root->id)->values();

            // همهٔ ردیف‌های محصولِ گروه (ریشه + اعضا) — هر کدام با تنوع‌هایش
            $products = collect([$root])
                ->merge($groupMembers)
                ->map(fn (Product $p) => [
                    'product' => $p,
                    'isRoot' => $p->id === $root->id,
                    'variants' => $variants->get($p->id, collect()),
                ])
                ->values();

            return [
                'root' => $root,
                'members' => $groupMembers,
                'memberCount' => (int) ($memberCounts[$root->id] ?? 0),
                'products' => $products,
                'variantCounts' => $variants->only(collect([$root->id])->merge($groupMembers->pluck('id'))->all())
                    ->map->count(),
            ];
        })->values();

        return [$cards, $members];
    }

    public function render(): ViewContract
    {
        [$cards, $members] = $this->groupCards();

        $stats = [
            'groups' => Product::query()->roots()->whereHas('members')->count(),
            'members' => Product::query()->whereNotNull('canonical_product_id')->count(),
            'variants' => ProductVariant::query()
                ->whereIn('product_id', Product::query()->whereNotNull('canonical_product_id')->select('id'))
                ->count(),
        ];

        return view('livewire.admin.shared-catalog-page', [
            'cards' => $cards,
            'stats' => $stats,
            'mergeResults' => $this->mergeResults,
            'membersTotal' => $members->count(),
        ])->title('کاتالوگ مشترک')
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — کاتالوگ مشترک (گروه‌های محصول و تنوع فروشندگان)']);
    }
}
