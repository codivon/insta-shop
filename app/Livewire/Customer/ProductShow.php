<?php

namespace App\Livewire\Customer;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Favorite;
use App\Models\InstallmentExclusion;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductView;
use App\Models\SellerBnplSetting;
use App\Models\Setting;
use App\Models\Shop;
use App\Support\FaNorm;
use App\Support\OfferRules;
use App\Support\Payments\PaymentService;
use App\Support\Seo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer-slot')]
class ProductShow extends Component
{
    public Product $product;

    /**
     * Attribute picks of the variant picker: attrKey => option key — BOTH
     * normalized (FaNorm) so sellers of a shared-catalog group meet on the
     * SAME combination even though every shop owns its own attribute rows
     * (رنگ/مشکی از دو فروشگاه = دو ردیف دیتابیس، یک ترکیب مشترک). Every
     * pickable attribute is always selected — the rule-best combination is
     * preselected on mount, and clicking an option re-resolves instantly.
     */
    public array $picks = [];

    /** Legacy fallback: direct variant id when NO pickable attribute exists. */
    public ?int $legacyVariantId = null;

    /**
     * کاتالوگ مشترک (v0.80.0) — explicit seller offer pick (variant id of
     * ANY group member). null = the settings rule decides the default
     * offer (پیش‌فرض: کمترین قیمت). Clicking a row in «فروشندگان این تنوع»
     * switches the displayed offer in place — cart/price/stock all follow.
     */
    public ?int $offerId = null;

    /** Memoized normalized value maps (variant id → attrKey → cell). */
    private array $valueMapsMemo = [];

    /** Memoized paid sales counts (byVariant / byProduct) for پرفروش‌ترین. */
    private ?array $salesMemo = null;

    /** Memoized default-offer rule (validated against the allowed list). */
    private ?string $ruleMemo = null;

    public function mount(string $instagram, string $slug): void
    {
        // Public page — only published products of publicly visible shops
        // are reachable (guests included).
        $handle = mb_strtolower(trim($instagram));

        $shop = Shop::query()
            ->publiclyVisible()
            ->where(function ($query) use ($handle) {
                $query
                    ->whereHas('seller', fn ($s) => $s->whereRaw('lower(instagram_username) = ?', [$handle]))
                    ->orWhereRaw('lower(instagram_username) = ?', [$handle]);
            })
            ->first();

        if ($shop === null) {
            // v0.23.0 — an approved+active shop whose subscription ENDED
            // must not 404 its product links: bounce the visitor to the
            // storefront, which renders the friendly «اشتراک فروشنده به
            // پایان رسیده» page (anything else stays a clean 404).
            $closed = Shop::query()
                ->where('status', 'active')
                ->whereHas('seller', fn ($s) => $s->where('status', 'approved'))
                ->where(function ($query) use ($handle) {
                    $query
                        ->whereHas('seller', fn ($s) => $s->whereRaw('lower(instagram_username) = ?', [$handle]))
                        ->orWhereRaw('lower(instagram_username) = ?', [$handle]);
                })
                ->first();

            if ($closed !== null && $closed->isClosedForSubscription()) {
                // v0.69.0 — keep the direct address form everywhere
                $this->redirect(route('storefront.root', ['instagram' => $handle]), navigate: true);

                return;
            }

            abort(404);
        }

        // Slug first; legacy rows without a slug answer to «p{id}».
        $product = Product::query()
            ->where('shop_id', $shop->id)
            ->where('status', 'published')
            ->where(function ($query) use ($slug) {
                $query->where('slug', $slug);

                if (preg_match('/^p(\d+)$/', $slug, $m)) {
                    $query->orWhere('id', (int) $m[1]);
                }
            })
            ->with(['shop.seller', 'category', 'images'])
            ->first();

        abort_if(! $product, 404);

        $this->product = $product;

        // Default = the rule's best offer across the WHOLE shared-catalog
        // group (settings «قاعدهٔ انتخاب پیش‌فرض فروشنده» — پیش‌فرض کمترین
        // قیمت). The offer may belong to another seller of the group; price
        // box + «فروشندگان این تنوع» + cart all follow the selected offer.
        $initial = $this->ruleSort($this->groupOffersOfAll())->first()['variant'] ?? null;

        $this->offerId = null; // rule decides until the visitor clicks a seller row
        $this->picks = $this->picksFor($initial);

        // Legacy grid default (no pickable attributes): the page product's
        // own rule-best variant keeps the grid selection meaningful.
        $ownBest = $this->ruleSort($this->variants
            ->map(fn (ProductVariant $v) => ['variant' => $v, 'product' => $this->product])
            ->values())
            ->first()['variant'] ?? null;

        $this->legacyVariantId = $ownBest?->id;

        // هر گروه تنوع همیشه یک گزینهٔ انتخاب‌شده دارد — اگر تنوع اولیه
        // ویژگی‌ای (مثل گارانتی) نداشت، بهترین ترکیبِ ممکن با همان انتخاب‌های
        // بالادستی به‌صورت خودکار برای گروه‌های پایین‌دستی انتخاب می‌شود.
        $this->fillMissingPicks();

        // Count a view once per component mount (= per page visit):
        // cumulative counter on the product + daily log for reports.
        ProductView::recordView($product);
    }

    /* ─────────────────────── interactions ─────────────────────── */

    /**
     * Attribute-option click: $attributeId is the ROW INDEX inside the
     * rendered matrix (numeric → no quoting hazards; the row carries its
     * normalized attrKey) and $optionIndex the option position in that row.
     *
     * Attributes have PRIORITY order (first-seen shop attribute sort — رنگ
     * first, then سایز, گارانتی …). Picking an option keeps every EARLIER
     * (higher priority) pick and auto-corrects the LATER ones to the nearest
     * valid combination — e.g. selecting a color that lacks the currently
     * picked size re-picks a size the color actually offers (or drops the
     * size row entirely when the color has none).
     */
    public function selectOption(int $attributeId, int $optionIndex): void
    {
        // Reading the matrix here caches it against the OLD picks — exactly
        // the snapshot the user clicked on (stable numeric indexes). After
        // mutating the picks the cache MUST be dropped, otherwise the render
        // would repaint the stale matrix (hidden rows would stay hidden).
        $attribute = $this->variantMatrix->firstWhere('id', $attributeId);

        $option = $attribute['options'][$optionIndex] ?? null;

        if ($option && ($option['available'] ?? false)) {
            $this->picks[$attribute['key']] = $option['key'];

            $this->reconcilePicksAfter($attribute['key']);

            // هر گروه پایین‌دستی همیشه یک انتخاب معتبر دارد — هیچ ردیفی
            // بدون گزینهٔ انتخاب‌شده نمی‌ماند (مثلاً با انتخاب رنگ مشکی،
            // گارانتیِ ۲۴ ماهِ همان رنگ خودکار انتخاب می‌شود).
            $this->fillMissingPicks();

            // ترکیب عوض شد → پیشنهادِ پیش‌فرضِ همان ترکیب (بر اساس قاعدهٔ
            // تنظیمات) دوباره انتخاب می‌شود؛ انتخابِ صریحِ قبلی باطل است.
            $this->offerId = null;

            unset($this->variantMatrix, $this->selectedVariant, $this->selectedOffer, $this->offers,
                $this->textNotes, $this->displayPrice, $this->displayStock, $this->purchaseCap,
                $this->cartLine, $this->bnplShowcase);
        }
    }

    /** Legacy combo-grid click (products without pickable attributes). */
    public function selectLegacyVariant(int $variantId): void
    {
        if ($this->variants->contains('id', $variantId)) {
            $this->legacyVariantId = $variantId;

            // Choosing a variant of THIS product = explicitly picking this
            // seller's offer (the grid product IS the page product).
            $this->offerId = $variantId;

            unset($this->selectedVariant, $this->selectedOffer, $this->offers,
                $this->textNotes, $this->displayPrice, $this->displayStock, $this->purchaseCap,
                $this->cartLine, $this->bnplShowcase);
        }
    }

    /**
     * کاتالوگ مشترک (v0.80.0) — click on a seller row in «فروشندگان این
     * تنوع»: the displayed offer switches to that seller's variant of the
     * SAME combination (price box, stock, seller chip and add-to-cart all
     * follow). The attribute picks stay untouched.
     */
    public function selectOffer(int $variantId): void
    {
        if ($this->offers->contains(fn (array $offer) => $offer['variant']?->id === $variantId)) {
            $this->offerId = $variantId;

            unset($this->selectedVariant, $this->selectedOffer,
                $this->textNotes, $this->displayPrice, $this->displayStock, $this->purchaseCap,
                $this->cartLine, $this->bnplShowcase);
        }
    }

    public function toggleFavorite(): void
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            $this->dispatch('product-toast', message: 'برای ذخیره در علاقه‌مندی‌ها ابتدا وارد حساب شوید.');

            return;
        }

        $existing = Favorite::query()
            ->where('customer_id', $customer->id)
            ->where('product_id', $this->product->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return;
        }

        Favorite::query()->firstOrCreate([
            'customer_id' => $customer->id,
            'product_id' => $this->product->id,
        ]);
    }

    /* ───────────────────── cart (fixed bottom bar) ───────────────────── */

    /**
     * «افزودن به سبد خرید» — adds one unit of the picked combination.
     *
     * v0.82.0 — از مودال «فروشندگان این کالا» هم صدا زده می‌شود: با شناسهٔ
     * تنوعِ فروشندهٔ دیگر، همان پیشنهاد اول فعال می‌شود و خطِ سبد به سبدِ
     * همان فروشنده ثبت می‌شود (variant→product→shop دست‌نخورده).
     */
    public function addToCart(?int $offerVariantId = null): void
    {
        /*
         * v0.42.0 — flood guard: add-to-cart is guest-writable (a
         * cart_items row per hit); 120/min per IP is far above any human
         * pace but caps the write flood of a scripted client.
         */
        $throttleKey = 'cart-add:'.(string) request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 120)) {
            $this->dispatch('product-toast', message: 'تعداد درخواست‌ها بیش از حد مجاز است — کمی بعد دوباره تلاش کنید.');

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        // v0.82.0 — انتخابِ صریحِ فروشنده از مودال؛ شناسهٔ ناساز یا پیشنهادِ
        // ناموجود/غایب نادیده گرفته می‌شود (پیشنهادِ فعال سرِ جاش می‌ماند).
        $fromModal = false;

        if ($offerVariantId !== null && $offerVariantId > 0 && $this->offers->contains(fn (array $offer) => $offer['variant']?->id === $offerVariantId)) {
            $this->offerId = $offerVariantId;
            $fromModal = true;

            unset($this->selectedVariant, $this->selectedOffer, $this->displayPrice, $this->displayStock, $this->purchaseCap, $this->cartLine, $this->bnplShowcase);
        }

        // v0.80.0 — the cart line belongs to the OFFER's own product row
        // (variant→product→shop chain untouched: the offer may be another
        // seller of the shared catalog group).
        $offerProduct = $this->effectiveProduct;

        if ($offerProduct->hasVariants() && ! $this->selectedVariant) {
            $this->dispatch('product-toast', message: 'این ترکیب از تنوع‌ها موجود نیست؛ ترکیب دیگری را انتخاب کنید.');

            return;
        }

        $cap = $this->purchaseCap;

        if (! $this->isDownloadable && $this->purchaseCap < 1) {
            $this->dispatch('product-toast', message: 'این پیشنهاد موجود نیست.');

            return;
        }

        $cart = Cart::ensureForVisitor(auth('customer')->user());
        $item = $cart->items()->firstOrCreate(
            ['product_id' => $offerProduct->id, 'variant_id' => $this->variantKey],
            ['quantity' => 0],
        );

        $item->refresh();

        if ($item->quantity >= $cap) {
            $this->dispatch('product-toast', message: 'بیش از این مقدار نمی‌توانید خرید کنید.');

            return;
        }

        $item->update(['quantity' => $item->quantity + 1]);

        $this->dispatch('cart-changed', count: $cart->countDistinct());

        // بازخوردِ فوریِ مودال — کارتِ فروشنده باقی می‌ماند تا مشتری بخواهد
        // از فروشندهٔ دیگری هم اضافه کند (همان الگوی دیجی‌کالا).
        if ($fromModal) {
            $this->dispatch('product-toast', message: 'از فروشگاه «'.($offerProduct->shop?->name ?: 'فروشگاه').'» به سبد خرید اضافه شد.');
        }
    }

    /** + on the fixed bar stepper — instant one-unit bump of the cart line. */
    public function cartIncrement(): void
    {
        $item = $this->cartLine;

        if (! $item) {
            $this->addToCart();

            return;
        }

        $cap = $this->purchaseCap;

        if ($item->quantity >= $cap) {
            $this->dispatch('product-toast', message: 'بیش از این مقدار نمی‌توانید خرید کنید.');

            return;
        }

        $item->update(['quantity' => $item->quantity + 1]);

        $this->dispatch('cart-changed', count: $this->cartCount);
    }

    /** − on the fixed bar stepper — instant one-unit drop (below the minimum → line removed). */
    public function cartDecrement(): void
    {
        $item = $this->cartLine;

        if (! $item) {
            return;
        }

        $minPurchasable = max(1, (int) ($this->selectedVariant?->min_purchase ?? 0));

        if ($item->quantity <= $minPurchasable) {
            $item->delete();
        } else {
            $item->decrement('quantity');
        }

        $this->dispatch('cart-changed', count: $this->cartCount);
    }

    // ── Computed data ────────────────────────────────────────────────

    public function getGalleryProperty(): array
    {
        return $this->product->images->map(fn ($img) => [
            'id' => $img->id,
            'url' => $img->url(),
        ])->all();
    }

    /** Address of the seller's storefront (clickable store chip in the header). */
    public function getStoreUrlProperty(): string
    {
        return $this->product->shop?->storefrontUrl() ?? route('shop.home');
    }

    /**
     * Where the header «بازگشت» button goes.
     *
     * url()->previous() self-references after a refresh or a direct visit
     * (referer/session point at THIS product page) — clicking «بازگشت» then
     * reloaded the very same page, i.e. a dead button. Only accept the
     * previous URL when it is same-origin AND a different page; otherwise
     * fall back to the store the product belongs to.
     */
    public function getBackUrlProperty(): string
    {
        $previous = url()->previous();
        $base = rtrim(url('/'), '/');

        $valid = $previous
            && str_starts_with($previous, $base.'/')
            && rtrim($previous, '/') !== rtrim(url()->current(), '/');

        return $valid ? $previous : ($this->storeUrl ?: route('shop.home'));
    }

    public function getIsFavoriteProperty(): bool
    {
        $customer = auth('customer')->user();

        if (! $customer) {
            return false;
        }

        return Favorite::query()
            ->where('customer_id', $customer->id)
            ->where('product_id', $this->product->id)
            ->exists();
    }

    /** Active variants of this product (with their attribute picks). */
    public function getVariantsProperty(): Collection
    {
        if ($this->product->type === Product::TYPE_DOWNLOADABLE) {
            return collect();
        }

        return $this->product->activeVariants()
            ->with(['values.attribute', 'values.value'])
            ->get();
    }

    /**
     * The variant-picker matrix — one row per pickable attribute (رنگ /
     * سایز / گارانتی …) in PRIORITY order, each with its round options
     * annotated for the CURRENT picks. Built over the WHOLE shared-catalog
     * group (v0.80.0): rows and options merge across sellers by NORMALIZED
     * attribute name + value label (FaNorm) — «رنگ/مشکی» from two shops is
     * one cell, so every seller's combinations stay compatible with the
     * picker of any other seller's page.
     *
     *   available → a real combination exists considering the picks of the
     *               HIGHER-priority rows only (later picks adapt to earlier
     *               ones, never the other way around — رنگ همیشه اولویت است)
     *   inStock   → that combination actually has stock (on ANY seller)
     *
     * Options with no matching combination are HIDDEN (e.g. a size the
     * picked color doesn't offer simply disappears), and a row whose
     * options all vanish (the picked color has no size at all) is not
     * rendered. Text-type attributes are NOT pickable — they surface as
     * read-only notes of the resolved offer (textNotes).
     */
    public function getVariantMatrixProperty(): Collection
    {
        $rows = [];
        $sortBy = [];   // attrKey → [shop attribute sort, first-seen id]

        foreach ($this->groupVariants as $variant) {
            foreach ($this->valueMapOf($variant) as $attrKey => $cell) {
                if (! isset($rows[$attrKey])) {
                    $sortBy[$attrKey] = $cell['attrSort'];

                    $rows[$attrKey] = [
                        'id' => 0,               // final row index (set after pruning)
                        'key' => $attrKey,
                        'name' => $cell['attrName'],
                        'type' => $cell['type'],
                        'options' => [],
                    ];
                }

                if (! isset($rows[$attrKey]['options'][$cell['key']])) {
                    $rows[$attrKey]['options'][$cell['key']] = [
                        'key' => $cell['key'],
                        'label' => $cell['label'],
                        'hex' => $cell['hex'],
                    ];
                }
            }
        }

        if ($rows === []) {
            return collect();
        }

        // Attributes ordered by their first-seen shop attribute sort; options
        // in first-seen (seller variant) order → stable numeric indexes.
        $ordered = collect($rows)->sortBy(fn ($row, $key) => $sortBy[$key])->values();

        // Annotate availability against the picks of HIGHER-priority rows
        // only, then drop the options that lead nowhere (hidden) and rows
        // left without any option.
        $matrix = [];
        $upstream = [];   // picks of rows already processed

        foreach ($ordered as $row) {
            $options = [];

            foreach (array_values($row['options']) as $option) {
                $match = $this->variantWithAttribute($row['key'], $option['key'], $upstream);

                if ($match === null) {
                    continue; // hidden — no combination with the upstream picks
                }

                $option['available'] = true;
                $option['inStock'] = $this->isDownloadable || $match->stock > 0;

                $options[] = $option;
            }

            if ($options === []) {
                continue; // e.g. سایز ندارد for the picked color
            }

            $row['options'] = $options;
            $row['id'] = count($matrix);

            $matrix[] = $row;

            // The pick of this row constrains the rows below it.
            $pick = $this->picks[$row['key']] ?? null;

            if ($pick !== null && in_array($pick, array_column($options, 'key'), true)) {
                $upstream[$row['key']] = $pick;
            }
        }

        return collect($matrix);
    }

    /** Read-only text-attribute notes of the resolved variant (e.g. حکاکی). */
    public function getTextNotesProperty(): array
    {
        $variant = $this->selectedVariant;

        if (! $variant) {
            return [];
        }

        $notes = [];

        foreach ($variant->values as $value) {
            $attribute = $value->attribute;

            if (! $attribute || $attribute->type !== 'text') {
                continue;
            }

            $text = trim((string) $value->value_text);

            if ($text !== '') {
                $notes[] = ['name' => $attribute->name, 'text' => $text];
            }
        }

        return $notes;
    }

    public function getSelectedVariantProperty(): ?ProductVariant
    {
        return $this->selectedOffer['variant'] ?? null;
    }

    /** 0 = plain product line, otherwise the picked variant id. */
    public function getVariantKeyProperty(): int
    {
        return (int) ($this->selectedVariant?->id ?? 0);
    }

    /** Price on display: the selected offer's variant (discount-aware) or the offer product's price. */
    public function getDisplayPriceProperty(): int
    {
        return $this->selectedVariant
            ? $this->selectedVariant->finalPrice()
            : (int) $this->effectiveProduct->price;
    }

    /**
     * v0.30.0 — the «امکان خرید اقساطی» showcase of THIS product: every
     * BNPL gateway whose admin enablement + the seller's opt-in AND the
     * «نمایش در صفحهٔ محصول» tick are all on. The per-installment estimate
     * rides the SAME rule as checkout — goods + the seller's surcharge,
     * never the shipping (رفتار هماهنگ با checkout).
     *
     * @return list<array{gateway: string, label: string, installments: int, per: int, feeLabel: string}>
     */
    public function getBnplShowcaseProperty(): array
    {
        $sellerId = $this->effectiveProduct->shop?->seller_id;

        if (! $sellerId) {
            return [];
        }

        /*
         * v0.42.0 — ONE query for this seller's opt-ins + ONE for the
         * excluded ids (was: SellerBnplSetting::forSeller() +
         * InstallmentExclusion::isExcluded() PER gateway — 2N queries on
         * every render of the hottest public page; every option-pick
         * re-render paid for it again).
         */
        $optins = SellerBnplSetting::query()
            ->where('seller_id', (int) $sellerId)
            ->where('enabled', true)
            ->where('show_on_product', true)
            ->get()
            ->keyBy('gateway');

        if ($optins->isEmpty()) {
            return [];
        }

        // v0.32.0 — the seller pulled THIS product out of installment
        // selling (محصولات مستثنی) — no gateway may advertise it
        if (in_array((int) $this->effectiveProduct->id, InstallmentExclusion::idsForSeller((int) $sellerId), true)) {
            return [];
        }

        $showcase = [];

        foreach (PaymentService::availableBnplGateways() as $gateway => $label) {
            $setting = $optins->get($gateway);

            if (! $setting) {
                continue;
            }

            // v0.31.0 — the badge only shows when THIS product's price sits
            // inside the gateway's min/max window (سقف اعتباری درگاه) — a
            // 3,000,000-cap gateway never advertises a 5M installment plan.
            if (! PaymentService::bnplAmountEligible($gateway, (int) $this->displayPrice)) {
                continue;
            }

            $installments = PaymentService::bnplInstallments($gateway);
            $per = (int) ceil(max(0, $this->displayPrice + $setting->feeFor($this->displayPrice)) / max(1, $installments));

            $showcase[] = [
                'gateway' => $gateway,
                'label' => $label,
                'installments' => $installments,
                'per' => $per,
                'feeLabel' => $setting->feeLabel(),
            ];
        }

        return $showcase;
    }

    /** Downloadable goods are never stock-limited. */
    public function getIsDownloadableProperty(): bool
    {
        return $this->product->type === Product::TYPE_DOWNLOADABLE;
    }

    public function getDisplayStockProperty(): int
    {
        return $this->selectedVariant
            ? (int) $this->selectedVariant->stock
            : (int) $this->effectiveProduct->stock;
    }

    /** Max units purchasable for the current selection (stock vs max_purchase). */
    public function getPurchaseCapProperty(): int
    {
        if ($this->isDownloadable) {
            return 99;
        }

        $cap = $this->displayStock;
        $maxPerOrder = (int) ($this->selectedVariant?->max_purchase ?? 0);

        return $maxPerOrder > 0 ? min($cap, $maxPerOrder) : $cap;
    }

    /** The current (product, variant) cart line of the visitor (customer OR guest). */
    public function getCartLineProperty(): ?CartItem
    {
        $cart = Cart::forVisitor(auth('customer')->user());

        if (! $cart) {
            return null;
        }

        return CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('product_id', $this->effectiveProduct->id)
            ->where('variant_id', $this->variantKey)
            ->first();
    }

    /** Quantity of the current selection already in the cart (0 = not added yet). */
    public function getCartQtyProperty(): int
    {
        return (int) ($this->cartLine?->quantity ?? 0);
    }

    /** Distinct cart lines of the current visitor — drives the header badge. */
    public function getCartCountProperty(): int
    {
        return Cart::forVisitor(auth('customer')->user())?->countDistinct() ?? 0;
    }

    public function getDiscountPercentProperty(): int
    {
        $compare = $this->product->compare_at_price;

        if (! $compare || $compare <= $this->product->price) {
            return 0;
        }

        return (int) round(100 - ($this->product->price / $compare * 100));
    }

    /** «فروش ویژه» deadline in ms epoch (null = no active special sale) — drives the countdown. */
    public function getSpecialEndsMsProperty(): ?int
    {
        if (! $this->product->isSpecialActive() || ! $this->product->special_ends_at) {
            return null;
        }

        return $this->product->special_ends_at->timestamp * 1000;
    }

    /**
     * Related products: same store AND same category only (خواستهٔ فروشنده‌ها —
     * محصولات مرتبط از دسته‌بندیِ همان محصول و فقط از این فروشگاه). When the
     * product has no seller category the same-store feed is the fallback.
     */
    public function getRelatedProperty(): Collection
    {
        return Product::query()
            ->where('shop_id', $this->product->shop_id)
            ->where('status', 'published')
            ->whereKeyNot($this->product->id)
            ->when($this->product->category_id, fn ($q) => $q->where('category_id', $this->product->category_id))
            /*
             * v0.42.0 wave-4 — every related card calls publicUrl() →
             * Shop::storefrontHandle() → seller?->instagram_username.
             * Without these eager loads each card lazy-loaded shop + seller
             * (2 extra queries × up to 12 cards on the hottest public page).
             * publicUrl() only needs the handles, so the columns stay lean.
             */
            ->with(['mainImage', 'shop:id,instagram_username,seller_id', 'shop.seller:id,instagram_username,status'])
            ->latest()
            ->limit(12)
            ->get();
    }

    /* ═══════════ کاتالوگ مشترک — فروشندگانِ ترکیبِ انتخاب‌شده (v0.80.0) ═══════════ */

    /**
     * Group products of THIS page's catalog root: the root + every linked
     * member that is published, physical and sitting in a publicly visible
     * shop. The page product comes first so matrix rows/options and every
     * tie-break stay biased toward the seller whose page is open.
     */
    public function getGroupProductsProperty(): Collection
    {
        if ($this->isDownloadable) {
            return collect([$this->product]);
        }

        $rootId = $this->product->rootId();

        return Product::query()
            ->where('status', Product::STATUS_PUBLISHED)
            ->where('type', Product::TYPE_PHYSICAL)
            ->where(fn ($q) => $q->whereKey($rootId)->orWhere('canonical_product_id', $rootId))
            ->whereHas('shop', fn ($q) => $q->publiclyVisible())
            ->with(['shop.seller:id,instagram_username,status'])
            ->orderByRaw('id = ? desc', [$this->product->id])
            ->orderBy('price')
            ->get();
    }

    /**
     * Active variants of the whole group, in group product order (page
     * product first) — the merged picker and the offers engine both read
     * from this one collection.
     */
    public function getGroupVariantsProperty(): Collection
    {
        if ($this->isDownloadable) {
            return collect();
        }

        $productIds = $this->groupProducts->modelKeys();

        $variants = ProductVariant::query()
            ->whereIn('product_id', $productIds)
            ->where('status', 'active')
            ->with(['product.shop.seller:id,instagram_username,status', 'values.attribute', 'values.value'])
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->groupBy('product_id');

        return collect($productIds)
            ->flatMap(fn (int $id) => $variants->get($id, collect()))
            ->values();
    }

    /**
     * «فروشندگان این تنوع» — every seller offering the CURRENTLY picked
     * combination. With a pickable matrix: one offer per matching variant
     * of ANY group member (at least one explicit pick — pure wildcard
     * variants never sneak in). Without one (legacy grid / variant-less):
     * one offer per group product — its rule-best variant, or the bare
     * product when it has no variants at all. Ordered by the settings rule
     * (پیش‌فرض کمترین قیمت) — the FIRST one is the default offer.
     */
    public function getOffersProperty(): Collection
    {
        if ($this->isDownloadable) {
            return collect();
        }

        if ($this->variantMatrix->isNotEmpty()) {
            $picks = $this->picks;

            $matches = $this->groupVariants
                ->filter(fn (ProductVariant $variant) => $this->matchScore($variant, $picks) > 0)
                ->values()
                ->map(fn (ProductVariant $variant) => ['variant' => $variant, 'product' => $variant->product]);

            return $this->ruleSort($matches)->values();
        }

        // Legacy: no pickable attributes — each group product is ONE offer.
        $offers = $this->groupProducts
            ->map(function (Product $product) {
                $variants = $product->id === $this->product->id
                    ? $this->variants
                    : $this->groupVariants->where('product_id', $product->id)->values();

                return ['variant' => $this->primaryVariantOf($variants), 'product' => $product];
            })
            ->values();

        return $this->ruleSort($offers)->values();
    }

    /**
     * The offer (seller + variant of the picked combination) displayed in
     * the price box: the explicit seller pick (offerId) while it stays
     * valid, otherwise the rule's default offer — همیشه یک پیشنهاد معتبر
     * روی کادر قیمت (پیش‌فرض: قاعدهٔ تنظیمات).
     */
    public function getSelectedOfferProperty(): array
    {
        $offers = $this->offers;

        if ($offers->isEmpty()) {
            // Combination no seller carries (or a variant-less product) —
            // keep the page product's own selection so nothing breaks.
            $own = $this->variants->firstWhere('id', $this->legacyVariantId) ?? $this->variants->first();

            return ['variant' => $own, 'product' => $this->product];
        }

        $explicit = $this->offerId !== null
            ? $offers->first(fn (array $offer) => $offer['variant']?->id === $this->offerId)
            : null;

        return $explicit ?? $offers->first();
    }

    /**
     * The product the price box, stock, installments and the cart line act
     * on: the selected OFFER's own row (variant→product→shop chain stays
     * intact even when the default offer belongs to another seller).
     */
    public function getEffectiveProductProperty(): Product
    {
        return $this->selectedOffer['product'] ?? $this->product;
    }

    /** Label of the active default-offer rule — subtitle of the sellers section. */
    public function getRuleLabelProperty(): string
    {
        return OfferRules::label($this->offerRule());
    }

    /** Rule-best variant among the given collection (fallback: first). */
    private function primaryVariantOf(Collection $variants): ?ProductVariant
    {
        if ($variants->isEmpty()) {
            return null;
        }

        return $this->ruleSort($variants
            ->map(fn (ProductVariant $variant) => ['variant' => $variant, 'product' => $variant->product])
            ->values())
            ->first()['variant'];
    }

    /** Offer pairs of the whole group — the initial (mount) choice input. */
    private function groupOffersOfAll(): Collection
    {
        return $this->groupVariants
            ->map(fn (ProductVariant $variant) => ['variant' => $variant, 'product' => $variant->product])
            ->values();
    }

    /* ───────────────── قاعدهٔ انتخاب پیش‌فرض فروشنده (تنظیمات) ───────────────── */

    private function offerRule(): string
    {
        if ($this->ruleMemo !== null) {
            return $this->ruleMemo;
        }

        return $this->ruleMemo = OfferRules::normalize(
            Setting::get(OfferRules::SETTING_KEY, OfferRules::DEFAULT),
        );
    }

    /**
     * One query pair for پرفروش‌ترین: paid units per variant id and per
     * product id across the group's products (grouped select — safe on
     * strict MariaDB: only grouped columns + aggregates).
     */
    private function salesCounts(): array
    {
        if ($this->salesMemo !== null) {
            return $this->salesMemo;
        }

        $productIds = $this->groupProducts->modelKeys();

        $paid = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('order_items.product_id', $productIds)
            ->where('orders.status', 'paid');

        $byVariant = (clone $paid)
            ->groupBy('order_items.variant_id')
            ->selectRaw('order_items.variant_id, sum(order_items.quantity) as sold')
            ->pluck('sold', 'variant_id')
            ->all();

        $byProduct = $paid
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id, sum(order_items.quantity) as sold')
            ->pluck('sold', 'product_id')
            ->all();

        return $this->salesMemo = ['variant' => $byVariant, 'product' => $byProduct];
    }

    /** Paid units of exactly this offer (variant-level, or product-level line). */
    private function salesOf(array $offer): int
    {
        $sales = $this->salesCounts();

        return $offer['variant'] !== null
            ? (int) ($sales['variant'][$offer['variant']->id] ?? 0)
            : (int) ($sales['product'][$offer['product']->id] ?? 0);
    }

    /**
     * Ordering tuple of one offer under the active rule — in-stock offers
     * ALWAYS outrank out-of-stock ones (the default offer must be
     * purchasable whenever any is), then the rule metric, then the page
     * product, then price/ids as deterministic tie-breaks.
     */
    private function offerOrderTuple(array $offer): array
    {
        $variant = $offer['variant'];
        $product = $offer['product'];

        $stocked = $this->isDownloadable || ($variant ? $variant->stock > 0 : (int) $product->stock > 0);
        $price = $variant ? $variant->finalPrice() : (int) $product->price;
        $stock = $variant ? $variant->stock : (int) $product->stock;

        $pageFirst = $product->id === $this->product->id ? 0 : 1;
        $base = [$pageFirst, $price, $product->id, $variant?->id ?? 0];

        return match ($this->offerRule()) {
            'most_expensive' => [$stocked ? 0 : 1, -$price, ...$base],
            'best_selling' => [$stocked ? 0 : 1, -$this->salesOf($offer), ...$base],
            'most_stock' => [$stocked ? 0 : 1, -$stock, ...$base],
            'least_stock' => [$stocked ? 0 : 1, $stock, ...$base],
            'featured_seller' => [$stocked ? 0 : 1, $product->shop?->is_featured ? 0 : 1, ...$base],
            'top_rated' => [$stocked ? 0 : 1, -($product->shop?->admin_score ?? -1), ...$base],
            default => [$stocked ? 0 : 1, $price, ...$base], // cheapest
        };
    }

    /** Sort offer pairs by the active rule (deterministic, tuple-based). */
    private function ruleSort(Collection $offers): Collection
    {
        $rows = $offers->map(fn (array $offer) => ['offer' => $offer, 'tuple' => $this->offerOrderTuple($offer)])->all();

        usort($rows, fn (array $a, array $b) => $a['tuple'] <=> $b['tuple']);

        return collect($rows)->pluck('offer')->values();
    }

    public function render()
    {
        return view('livewire.customer.product-show', [
            'gallery' => $this->gallery,
            'storeUrl' => $this->storeUrl,
            'backUrl' => $this->backUrl,
            'isFavorite' => $this->isFavorite,
            'discount' => $this->discountPercent,
            'specialEndsMs' => $this->specialEndsMs,
            'variants' => $this->variants,
            'variantMatrix' => $this->variantMatrix,
            'textNotes' => $this->textNotes,
            'selectedVariant' => $this->selectedVariant,
            'displayPrice' => $this->displayPrice,
            'displayStock' => $this->displayStock,
            'cartQty' => $this->cartQty,
            'cartCount' => $this->cartCount,
            'purchaseCap' => $this->purchaseCap,
            'isDownloadable' => $this->isDownloadable,
            'related' => $this->related,
            'offers' => $this->offers,
            'selectedOffer' => $this->selectedOffer,
            'effectiveProduct' => $this->effectiveProduct,
            'ruleLabel' => $this->ruleLabel,
        ])->title($this->product->name)
            ->layoutData(['seo' => $this->seoData()]);
    }

    /**
     * v0.33.0 — SEO head data of the product page: per-product override →
     * تنظیمات سئو template → auto, plus the Product JSON-LD (rich results).
     */
    protected function seoData(): array
    {
        $meta = Seo::forProduct($this->product);

        // `images` is eager-loaded in mount() — reuse the collection instead
        // of firing a fresh query for the JSON-LD og:image (null-safe: a
        // product without images renders no image key below).
        $image = (string) $this->product->images->first()?->url();

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $this->product->name,
            'description' => $meta['description'],
            'sku' => 'product-'.$this->product->id,
            'brand' => ['@type' => 'Brand', 'name' => $this->product->shop?->name ?? ''],
        ];

        if ($image !== '') {
            $schema['image'] = [$image];
        }

        if ($this->product->price !== null) {
            $schema['offers'] = [
                '@type' => 'Offer',
                'price' => $this->product->price,
                'priceCurrency' => 'IRR',
                'availability' => ($this->product->stock ?? 1) > 0
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'url' => $this->product->publicUrl(),
            ];
        }

        return [
            'title' => $meta['title'],
            'description' => $meta['description'],
            'canonical' => $this->product->publicUrl(),
            'og_type' => 'product',
            'schema' => json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    /* ─────────────────────── picker internals ─────────────────────── */

    /**
     * Normalized pickable value map of one variant: attrKey (FaNorm of the
     * attribute name) → cell (normalized option key + display label/hex +
     * attribute sort). This is what lets sellers of a shared-catalog group
     * meet on the SAME combination without sharing attribute rows — «رنگ /
     * مشکی» from two shops (or Arabic ي/ك spellings, فارسی/عربی digits,
     * نیم‌فاصله) normalize into ONE attrKey/optKey pair.
     */
    private function valueMapOf(ProductVariant $variant): array
    {
        if (isset($this->valueMapsMemo[$variant->id])) {
            return $this->valueMapsMemo[$variant->id];
        }

        $map = [];

        foreach ($variant->values as $value) {
            $attribute = $value->attribute;

            if (! $attribute || $attribute->type === 'text') {
                continue;
            }

            $label = trim((string) ($value->value?->value ?? $value->value_text ?? ''));

            if ($label === '') {
                continue;
            }

            $attrKey = FaNorm::normalize($attribute->name);
            $optKey = FaNorm::normalize($label);

            if ($attrKey === '' || $optKey === '') {
                continue;
            }

            $map[$attrKey] ??= [
                'key' => $optKey,
                'label' => $label,
                'hex' => $value->value?->color_hex,
                'type' => $attribute->type,
                'attrName' => $attribute->name,
                'attrSort' => [(int) $attribute->sort, (int) $value->shop_attribute_id],
            ];
        }

        return $this->valueMapsMemo[$variant->id] = $map;
    }

    /** Whether the variant satisfies every pick (missing attribute = wildcard). */
    private function compatibleWith(ProductVariant $variant, array $picks): bool
    {
        $map = $this->valueMapOf($variant);

        foreach ($picks as $attrKey => $optKey) {
            $cell = $map[$attrKey] ?? null;

            if ($cell !== null && $cell['key'] !== $optKey) {
                return false;
            }
        }

        return true;
    }

    /**
     * How many picks the variant satisfies EXPLICITLY — a variant lacking an
     * attribute is a wildcard for it (still compatible, never a conflict);
     * any CONFLICT with a picked option collapses the score to 0, so pure
     * wildcard variants can never pose as a seller of a combination they
     * don't actually carry.
     */
    private function matchScore(ProductVariant $variant, array $picks): int
    {
        $map = $this->valueMapOf($variant);
        $score = 0;

        foreach ($picks as $attrKey => $optKey) {
            $cell = $map[$attrKey] ?? null;

            if ($cell === null) {
                continue; // variant doesn't carry this attribute at all
            }

            if ($cell['key'] !== $optKey) {
                return 0; // incompatible with the picked combination
            }

            $score++;
        }

        return $score;
    }

    /**
     * First group variant that carries «$optKey» on «$attrKey» AND satisfies
     * the other (higher-priority) picks with wildcards allowed.
     */
    private function variantWithAttribute(string $attrKey, string $optKey, array $otherPicks): ?ProductVariant
    {
        foreach ($this->groupVariants as $variant) {
            $cell = $this->valueMapOf($variant)[$attrKey] ?? null;

            if ($cell === null || $cell['key'] !== $optKey) {
                continue;
            }

            if ($this->compatibleWith($variant, $otherPicks)) {
                return $variant;
            }
        }

        return null;
    }

    /**
     * Priority-ordered pickable attribute keys (same ordering the matrix
     * renders: first-seen shop attribute sort, then id).
     */
    private function orderedAttrKeys(): array
    {
        $keys = [];
        $sortBy = [];

        foreach ($this->groupVariants as $variant) {
            foreach ($this->valueMapOf($variant) as $attrKey => $cell) {
                if (! isset($sortBy[$attrKey])) {
                    $keys[] = $attrKey;
                    $sortBy[$attrKey] = $cell['attrSort'];
                }
            }
        }

        uasort($keys, fn ($a, $b) => $sortBy[$a] <=> $sortBy[$b]);

        return array_values($keys);
    }

    /** All option keys a pickable attribute offers across the group variants. */
    private function optionKeysOfAttribute(string $attrKey): array
    {
        $keys = [];

        foreach ($this->groupVariants as $variant) {
            $cell = $this->valueMapOf($variant)[$attrKey] ?? null;

            if ($cell !== null && ! in_array($cell['key'], $keys, true)) {
                $keys[] = $cell['key'];
            }
        }

        return $keys;
    }

    /**
     * Every pickable attribute row must ALWAYS carry a selection: for any
     * row without a pick, the best option reachable with the picks ABOVE it
     * is chosen (rule-ordered — پیش‌فرض کمترین قیمت — in-stock first). Keeps
     * the picker in the «همیشه یک مورد انتخاب‌شده» state the seller
     * community asked for.
     */
    private function fillMissingPicks(): void
    {
        $upstream = [];

        foreach ($this->orderedAttrKeys() as $attrKey) {
            if (isset($this->picks[$attrKey])) {
                $upstream[$attrKey] = $this->picks[$attrKey];

                continue;
            }

            $best = collect($this->optionKeysOfAttribute($attrKey))
                ->map(fn ($optKey) => ['key' => $optKey, 'variant' => $this->variantWithAttribute($attrKey, $optKey, $upstream)])
                ->filter(fn ($row) => $row['variant'] !== null)
                ->filter(fn ($row) => $this->isDownloadable || $row['variant']->stock > 0)
                ->sortBy(fn ($row) => $this->offerOrderTuple(['variant' => $row['variant'], 'product' => $row['variant']->product]))
                ->first();

            if ($best === null) {
                continue; // nothing reachable — row will render empty
            }

            $this->picks[$attrKey] = $best['key'];
            $upstream[$attrKey] = $best['key'];
        }
    }

    /**
     * After a pick changes on «$attrKey», every LOWER-priority pick is
     * re-validated against the new upstream picks (INCLUDING the changed
     * row itself — رنگ همیشه محدودکنندهٔ گروه‌های پایین‌تر است): kept when
     * still reachable, otherwise replaced with the rule-best reachable
     * option (in-stock first) or dropped when nothing fits.
     */
    private function reconcilePicksAfter(string $attrKey): void
    {
        $ordered = $this->orderedAttrKeys();

        $pos = array_search($attrKey, $ordered, true);

        if ($pos === false) {
            return;
        }

        $upstream = [];

        // the changed attribute's OWN new pick must constrain everything
        // below it — previously only the rows ABOVE were collected, which
        // let stale lower picks (e.g. a size the new color lacks) survive.
        foreach (array_slice($ordered, 0, $pos + 1) as $key) {
            if (isset($this->picks[$key])) {
                $upstream[$key] = $this->picks[$key];
            }
        }

        foreach (array_slice($ordered, $pos + 1) as $key) {
            $reachable = [];   // option key → resolving variant
            $firstAvail = null;

            foreach ($this->optionKeysOfAttribute($key) as $optKey) {
                $match = $this->variantWithAttribute($key, $optKey, $upstream);

                if ($match === null) {
                    continue;
                }

                $reachable[$optKey] = $match;

                if ($firstAvail === null) {
                    $firstAvail = $optKey;
                }
            }

            $current = $this->picks[$key] ?? null;

            if ($current !== null && isset($reachable[$current])) {
                $upstream[$key] = $current;

                continue; // still valid — untouched
            }

            // Best replacement: rule-ordered IN-STOCK combination, fallback first reachable.
            $replacement = collect($reachable)
                ->filter(fn (ProductVariant $v) => $this->isDownloadable || $v->stock > 0)
                ->sortBy(fn (ProductVariant $v) => $this->offerOrderTuple(['variant' => $v, 'product' => $v->product]))
                ->keys()
                ->first()
                ?? $firstAvail;

            if ($replacement !== null) {
                $this->picks[$key] = $replacement;
                $upstream[$key] = $replacement;
            } else {
                unset($this->picks[$key]);
            }
        }
    }

    /** Picks of a given variant (normalized keys) — the initial mount input. */
    private function picksFor(?ProductVariant $variant): array
    {
        if (! $variant) {
            return [];
        }

        $picks = [];

        foreach ($this->valueMapOf($variant) as $attrKey => $cell) {
            $picks[$attrKey] = $cell['key'];
        }

        return $picks;
    }
}
