<?php

namespace App\Livewire\Admin\Users;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Models\BankCard;
use App\Models\Carrier;
use App\Models\CarrierTariff;
use App\Models\Category;
use App\Models\City;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\Province;
use App\Models\Seller;
use App\Models\SellerVerification;
use App\Models\SellerVerificationFile;
use App\Models\Shop;
use App\Models\ShopFilter;
use App\Models\Wallet;
use App\Support\ActivityLogger;
use App\Support\Banking;
use App\Support\Fmt;
use App\Support\ImagePayload;
use App\Support\IranHolidays;
use App\Support\JDate;
use App\Support\SellerIdentity;
use App\Support\SellerNotifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Admin — seller SHOW page (batch 76): cards + charts + everything,
 * every block a separate URL-persisted tab (shareable / back-friendly):
 *
 *   overview  → identity card + stat cards + 14-day sales chart
 *   products  → the shop's products with search + status filter
 *   orders    → orders that contain this shop's items
 *   discounts → the shop's discount codes
 *   wallet    → balance + deposit/withdrawal ledger
 *   catalog   → categories / carriers / filters / bank cards inventory
 */
#[Layout('layouts.admin-slot')]
class SellerShow extends Component
{
    use GuardsPermissions;
    use WithFileUploads;

    protected static string $permission = 'admin.users.sellers';

    #[Url]
    public string $tab = 'overview';

    #[Url]
    public string $productSearch = '';

    #[Url]
    public string $productStatus = 'all'; // all|published|draft

    #[Url]
    public string $orderStatus = 'all'; // all|pending|paid|failed|canceled

    public int $perPage = 12;

    public bool $hasMore = true;

    private int $lastLoadAt = 0;

    /* ── v0.84.0 — احراز هویت: مودال رد با دلیل ── */
    public bool $showRejectModal = false;

    public string $rejectNote = '';

    public function mount(Seller $seller): void
    {
        $this->sellerId = $seller->id;

        $valid = ['overview', 'products', 'orders', 'discounts', 'wallet', 'catalog'];

        if (! in_array($this->tab, $valid, true)) {
            $this->tab = 'overview';
        }

        if (! in_array($this->productStatus, ['all', 'published', 'draft'], true)) {
            $this->productStatus = 'all';
        }

        if (! in_array($this->orderStatus, array_merge(['all'], Order::STATUSES), true)) {
            $this->orderStatus = 'all';
        }
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['productSearch', 'productStatus', 'orderStatus'], true)) {
            $this->perPage = 12;
            $this->hasMore = true;
        }
    }

    public function loadMore(): void
    {
        $now = (int) (microtime(true) * 1000);

        if ($now - $this->lastLoadAt < 400) {
            return;
        }

        $this->lastLoadAt = $now;
        $this->perPage += 12;
    }

    // ── Core ─────────────────────────────────────────────────────────

    public function getSellerProperty(): ?Seller
    {
        return Seller::query()->with('shop:id,seller_id,name,status,slug,instagram_username,created_at')->find($this->sellerId);
    }

    public int $sellerId = 0;

    private function shop()
    {
        return $this->seller?->shop;
    }

    /** 14-day chart of this shop's PAID order totals. */
    public function getChartProperty(): Collection
    {
        $from = Carbon::today()->subDays(13);

        $rows = Order::query()
            ->where('status', 'paid')
            ->whereHas('items', fn ($q) => $q->where('shop_id', $this->shopId()))
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), now()])
            ->get(['paid_at', 'total_amount'])
            ->groupBy(fn ($order) => $order->paid_at?->format('Y-m-d'));

        return collect(range(0, 13))->map(function (int $i) use ($from, $rows) {
            $day = $from->copy()->addDays($i);
            $key = $day->format('Y-m-d');

            return [
                'label' => $day->locale('fa')->minDayName.' '.Fmt::toFa($day->day),
                'orders' => (int) ($rows[$key] ?? collect())->count(),
                'total' => (int) ($rows[$key] ?? collect())->sum('total_amount'),
            ];
        });
    }

    private function shopId(): int
    {
        return (int) ($this->seller?->shop?->id ?? 0);
    }

    // ── Overview stats ───────────────────────────────────────────────

    public function getStatsProperty(): array
    {
        $shopId = $this->shopId();

        $itemsTotal = Order::query()
            ->where('status', 'paid')
            ->whereHas('items', fn ($q) => $q->where('shop_id', $shopId))
            ->get(['id'])
            ->count();

        $paidOrders = Order::query()
            ->where('status', 'paid')
            ->whereHas('items', fn ($q) => $q->where('shop_id', $shopId))
            ->with('items:id,order_id,shop_id,unit_price,quantity')
            ->get();

        $goodsTotal = (int) $paidOrders->sum(fn ($order) => $order->items
            ->where('shop_id', $shopId)
            ->sum(fn ($item) => $item->unit_price * $item->quantity));

        $wallet = $this->seller ? Wallet::query()->where('seller_id', $this->seller->id)->first() : null;

        return [
            'products' => Product::query()->where('shop_id', $shopId)->count(),
            'published' => Product::query()->where('shop_id', $shopId)->where('status', 'published')->count(),
            'orders' => $itemsTotal,
            'goods_total' => $goodsTotal,
            'discounts' => Discount::query()->where('shop_id', $shopId)->count(),
            'wallet_balance' => (int) ($wallet?->balance ?? 0),
            'categories' => $shopId > 0 ? Category::query()->whereIn('id', Product::query()->where('shop_id', $shopId)->where('status', 'published')->select('category_id'))->count() : 0,
            'carriers' => Carrier::query()->where('shop_id', $shopId)->count(),
            'filters' => ShopFilter::query()->where('shop_id', $shopId)->count(),
            'views' => Product::query()->where('shop_id', $shopId)->sum('views'),
        ];
    }

    // ── Tab datasets ─────────────────────────────────────────────────

    public function getProductsProperty(): Collection
    {
        $term = Fmt::toLatin($this->productSearch);

        $query = Product::query()
            ->where('shop_id', $this->shopId())
            ->when($term !== '', fn ($q) => $q->where('name', 'like', "%{$this->productSearch}%"))
            ->when($this->productStatus !== 'all', fn ($q) => $q->where('status', $this->productStatus))
            ->with(['mainImage', 'category:id,name'])
            ->latest('id');

        $total = (clone $query)->count();
        $rows = $query->limit($this->perPage)->get();

        $this->hasMore = $total > $this->perPage;

        return $rows;
    }

    public function getOrdersProperty(): Collection
    {
        return Order::query()
            ->whereHas('items', fn ($q) => $q->where('shop_id', $this->shopId()))
            ->when($this->orderStatus !== 'all', fn ($q) => $q->where('status', $this->orderStatus))
            ->with('customer:id,full_name,phone')
            ->latest('id')
            ->limit(20)
            ->get();
    }

    public function getDiscountsProperty(): Collection
    {
        return Discount::query()
            ->where('shop_id', $this->shopId())
            ->latest('id')
            ->limit(20)
            ->get();
    }

    public function getWalletProperty(): ?Wallet
    {
        return $this->seller ? Wallet::query()->where('seller_id', $this->seller->id)->first() : null;
    }

    public function getTransactionsProperty(): Collection
    {
        $wallet = $this->wallet;

        return $wallet
            ? $wallet->transactions()->with('order:id,total_amount,status')->limit(20)->get()
            : collect();
    }

    public function getBankCardsProperty(): Collection
    {
        return $this->sellerId > 0
            ? BankCard::query()->where('seller_id', $this->sellerId)->orderByDesc('id')->limit(10)->get()
            : collect();
    }

    public function getCategoriesProperty(): Collection
    {
        $shop = $this->shopId() > 0 ? Shop::query()->find($this->shopId()) : null;

        return $shop
            ? $shop->usedCategories()->limit(30)->get()
            : collect();
    }

    public function getCarriersProperty(): Collection
    {
        return $this->shopId() > 0
            ? Carrier::query()->where('shop_id', $this->shopId())->with('tariffs')->orderBy('sort')->orderBy('id')->get()
            : collect();
    }

    public function getFiltersProperty(): Collection
    {
        return $this->shopId() > 0
            ? ShopFilter::query()->where('shop_id', $this->shopId())->with('items')->orderBy('sort')->get()
            : collect();
    }

    // ── v0.84.0 — احراز هویت فروشنده ─────────────────────────────────

    public function getVerificationProperty(): ?SellerVerification
    {
        return $this->sellerId > 0
            ? SellerVerification::query()->where('seller_id', $this->sellerId)->with('files')->first()
            : null;
    }

    /**
     * All the admin-defined fields WITH the seller's answer (personal grid
     * + document rows). Fields the seller never opened → null answer.
     *
     * @return array{enabled: bool, personal: array<int, array{key: string, label: string, required: bool, value: ?string}>, docs: array<int, array{id: string, label: string, type: string, required: bool, answer: ?SellerVerificationFile, missing: bool}>, missing: array<int, string>}
     */
    public function getVerificationViewProperty(): array
    {
        $verification = $this->verification;

        $enabled = SellerIdentity::enabled();

        if (! $verification) {
            return ['enabled' => $enabled, 'personal' => [], 'docs' => [], 'missing' => []];
        }

        $personal = [];
        $requiredMap = SellerIdentity::personalRequired();

        foreach (SellerIdentity::PERSONAL_FIELDS as $key => $label) {
            $value = match ($key) {
                'first_name' => $verification->first_name,
                'last_name' => $verification->last_name,
                'national_code' => $verification->national_code !== null ? Fmt::toFa($verification->national_code) : null,
                'birth_date' => $verification->birth_date !== null ? JDate::long($verification->birth_date) : null,
                default => null,
            };

            $personal[] = [
                'key' => $key,
                'label' => $label,
                'required' => $requiredMap[$key],
                'value' => $value !== null && $value !== '' ? (string) $value : null,
            ];
        }

        $docs = [];

        // هر فیلدِ تعریف‌شدهٔ پنل (فعال و غیرفعال) + پاسخ ثبت‌شدهٔ فروشنده
        foreach (SellerIdentity::documentFields() as $field) {
            $answer = $verification->files->firstWhere('field_id', $field['id']);

            $docs[] = [
                'id' => $field['id'],
                'label' => $field['label'],
                'type' => $field['type'],
                'required' => $field['required'],
                'active' => $field['active'],
                'answer' => $answer,
                'missing' => $field['required'] && $field['active']
                    && ($answer === null || ! SellerIdentity::answerPresent($answer)),
            ];
        }

        // پاسخ‌های یتیم: فیلدی که فروشنده قبلاً پر کرده ولی ادمین بعداً حذفش کرده —
        // سابقه پاک نمی‌شود، با لیبلِ ذخیره‌شده همان پایین لیست می‌آید.
        $knownIds = collect($docs)->pluck('id');

        foreach ($verification->files as $file) {
            if ($knownIds->contains($file->field_id)) {
                continue;
            }

            $docs[] = [
                'id' => $file->field_id,
                'label' => $file->label.' (حذف‌شده از تنظیمات)',
                'type' => $file->type,
                'required' => false,
                'active' => false,
                'answer' => $file,
                'missing' => false,
            ];
        }

        return [
            'enabled' => $enabled,
            'personal' => $personal,
            'docs' => $docs,
            'missing' => SellerIdentity::missingRequired($verification),
        ];
    }

    /** «تأیید» — هر وضعیتی جز تأییدشده قابل ارتقا به تأییدشده است. */
    public function approveVerification(): void
    {
        $verification = $this->verification;
        $seller = $this->seller;

        if (! $verification || ! $seller) {
            return;
        }

        if ($verification->status === SellerVerification::STATUS_APPROVED) {
            $this->dispatch('panel-toast', type: 'info', message: 'این فروشنده قبلاً تأیید شده است.');

            return;
        }

        $verification->forceFill([
            'status' => SellerVerification::STATUS_APPROVED,
            'admin_note' => null,
            'reviewed_at' => now(),
        ])->save();

        SellerNotifier::notify(
            $seller,
            'verification.status',
            'احراز هویت شما تأیید شد ✅',
            'نشان «فروشندهٔ تأییدشده» روی فروشگاه شما برای مشتریان نمایش داده می‌شود.',
            route('seller.profile.identity'),
            'shield-check',
        );

        SellerIdentity::flushOnboarding($seller->id);

        ActivityLogger::log(
            'seller.verification.approved',
            'احراز هویت فروشنده '.$this->sellerDisplayName().' تأیید شد',
            subject: $seller,
            before: ['status' => $verification->getOriginal('status')],
            after: ['status' => SellerVerification::STATUS_APPROVED],
        );

        $this->dispatch('panel-toast', type: 'success', message: 'احراز هویت فروشنده تأیید شد. ✅');
    }

    /**
     * v0.86.0 — «رفع قفل کد ملی» — بعد از تیکتِ تغییر کد ملی، مدیر قفل را
     * باز می‌کند تا فروشنده بتواند کد را ویرایش کند؛ ذخیرهٔ بعدیِ فروشنده
     * دوباره استعلام شاهکار می‌زند و با تطبیق، قفل می‌شود. قفل همیشه در
     * بک‌اند است — این دکمه تنها راهِ قانونیِ بازکردن آن است.
     */
    public function unlockNationalCode(): void
    {
        $verification = $this->verification;
        $seller = $this->seller;

        if (! $verification || ! $seller) {
            return;
        }

        if (! $verification->isNationalCodeLocked()) {
            $this->dispatch('panel-toast', type: 'info', message: 'کد ملی این فروشنده قفل نیست.');

            return;
        }

        $before = [
            'national_code' => $verification->national_code,
            'verified_mobile' => $verification->verifiedMobile(),
        ];

        $verification->forceFill([
            'national_code_verified_at' => null,
            'national_code_verified_mobile' => null,
        ])->save();

        SellerNotifier::notify(
            $seller,
            'verification.status',
            'قفل کد ملی شما باز شد 🔓',
            'اکنون می‌توانید در «اطلاعات شخصی» کد ملی را ویرایش کنید؛ با ذخیره، استعلام تازه زده می‌شود و در صورت تطبیق، دوباره قفل می‌شود.',
            route('seller.profile.identity'),
            'shield-check',
        );

        ActivityLogger::log(
            'seller.verification.national_unlocked',
            'قفل کد ملی فروشنده '.$this->sellerDisplayName().' باز شد (رفع قفل بعد از تیکت)',
            subject: $seller,
            before: $before,
            after: ['national_code_verified_at' => null, 'national_code_verified_mobile' => null],
        );

        $this->dispatch('panel-toast', type: 'success',
            message: 'قفل کد ملی باز شد — فروشنده می‌تواند کد را ویرایش کند و ذخیرهٔ بعدی دوباره استعلام می‌گیرد. ✅');
    }

    /** مودال رد را باز کن (دلیل اجباری است). */
    public function openRejectVerification(): void
    {
        if (! $this->verification) {
            return;
        }

        $this->rejectNote = '';
        $this->resetErrorBag('rejectNote');
        $this->showRejectModal = true;
    }

    /** «رد» با دلیل — دلیل به‌صورت اعلان به فروشنده می‌رود و روی صفحهٔ او دیده می‌شود. */
    public function rejectVerification(): void
    {
        $verification = $this->verification;
        $seller = $this->seller;

        if (! $verification || ! $seller) {
            return;
        }

        $note = trim($this->rejectNote);

        if (mb_strlen($note) < 3) {
            $this->addError('rejectNote', 'دلیل رد را وارد کنید (حداقل ۳ کاراکتر) — فروشنده این متن را می‌بیند.');

            return;
        }

        $verification->forceFill([
            'status' => SellerVerification::STATUS_REJECTED,
            'admin_note' => mb_substr($note, 0, 500),
            'reviewed_at' => now(),
        ])->save();

        SellerNotifier::notify(
            $seller,
            'verification.status',
            'احراز هویت شما رد شد',
            'دلیل: '.$note,
            route('seller.profile.identity'),
            'shield-check',
        );

        SellerIdentity::flushOnboarding($seller->id);

        ActivityLogger::log(
            'seller.verification.rejected',
            'احراز هویت فروشنده '.$this->sellerDisplayName().' رد شد',
            subject: $seller,
            before: ['status' => $verification->getOriginal('status')],
            after: ['status' => SellerVerification::STATUS_REJECTED],
        );

        $this->showRejectModal = false;
        $this->rejectNote = '';

        $this->dispatch('panel-toast', type: 'success', message: 'احراز هویت با دلیل رد شد و به فروشنده اعلان داده شد.');
    }

    private function sellerDisplayName(): string
    {
        $seller = $this->seller;

        return $seller ? ($seller->full_name ?: '@'.$seller->instagram_username) : '#'.$this->sellerId;
    }

    /* ═════════ v0.89.0 — دسترسی کاملِ مدیر: کارت‌های بانکی (ویرایش/حذف/پیش‌فرض) ═════════
     *
     * درخواست صاحب سایت: «مدیر باید همه اطلاعات را ببیند و بتواند ویرایش
     * کند یا حذف کند، کارت ها، اطلاعات شخص، حمل و نقل ها، و همه چیز».
     * ویرایشِ مدیر مُهرِ استعلامِ هر مقدارِ عوض‌شده را صادقانه پاک می‌کند
     * (کدِ تازه هنوز استعلام نشده) و همه‌چیز در ActivityLog ثبت می‌شود.
     */

    public bool $cardModalOpen = false;

    public ?int $cardId = null;

    public string $cardName = '';

    public string $cardNumber = '';

    public string $shebaDigits = '';

    public ?int $cardConfirmDeleteId = null;

    public function openCardEdit(int $cardId): void
    {
        $card = BankCard::query()->where('seller_id', $this->sellerId)->find($cardId);

        if (! $card) {
            return;
        }

        $this->cardId = $card->id;
        $this->cardName = (string) $card->full_name;
        $this->cardNumber = trim(implode(' ', str_split((string) $card->card_number, 4)));
        $this->shebaDigits = (string) substr((string) $card->sheba, 2);
        $this->resetErrorBag();
        $this->cardModalOpen = true;
    }

    public function closeCardModal(): void
    {
        $this->cardModalOpen = false;
        $this->cardId = null;
        $this->cardName = '';
        $this->cardNumber = '';
        $this->shebaDigits = '';
    }

    public function updatedCardNumber(mixed $value): void
    {
        $digits = Banking::digitsOnly((string) $value);

        $this->cardNumber = trim(implode(' ', str_split($digits, 4)));
    }

    public function updatedShebaDigits(mixed $value): void
    {
        $this->shebaDigits = mb_substr(Banking::digitsOnly((string) $value), 0, 24);
    }

    public function saveCard(): void
    {
        $this->cardName = trim($this->cardName);
        $this->cardNumber = Banking::digitsOnly($this->cardNumber);
        $this->shebaDigits = Banking::digitsOnly($this->shebaDigits);

        $this->validate([
            'cardName' => ['required', 'string', 'min:3', 'max:60'],
            'cardNumber' => ['required', 'digits:16', Rule::unique('bank_cards', 'card_number')
                ->where('seller_id', $this->sellerId)->ignore($this->cardId ?? 0)],
            'shebaDigits' => ['required', 'digits:24'],
        ], [
            'cardName.required' => 'نام صاحب کارت را وارد کنید.',
            'cardNumber.digits' => 'شماره کارت باید ۱۶ رقم باشد.',
            'cardNumber.unique' => 'این شماره کارت قبلاً برای همین فروشنده ثبت شده است.',
            'shebaDigits.digits' => 'بعد از IR باید دقیقاً ۲۴ رقم وارد شود.',
        ]);

        if (! Banking::validCard($this->cardNumber)) {
            $this->addError('cardNumber', 'شماره کارت معتبر نیست (رقم کنترل لان اشتباه است).');

            return;
        }

        $fullSheba = 'IR'.$this->shebaDigits;

        if (! Banking::validSheba($fullSheba)) {
            $this->addError('shebaDigits', 'شماره شبا معتبر نیست — رقم‌های کنترل را بررسی کنید.');

            return;
        }

        $card = $this->cardId
            ? BankCard::query()->where('seller_id', $this->sellerId)->find($this->cardId)
            : null;

        if (! $card) {
            $this->closeCardModal();

            return;
        }

        $before = ['card_number' => $card->card_number, 'sheba' => $card->sheba, 'full_name' => $card->full_name];

        // مُهرِ استعلام فقط برای مقداری معتبر است که استعلام شده — هر مقداری
        // که مدیر عوض می‌کند، مُهرش صادقانه پاک می‌شود.
        $cardChanged = $card->card_number !== $this->cardNumber;
        $shebaChanged = $card->sheba !== $fullSheba;

        $card->update([
            'full_name' => $this->cardName,
            'card_number' => $this->cardNumber,
            'sheba' => $fullSheba,
            'card_verified_at' => $cardChanged ? null : $card->card_verified_at,
            'sheba_verified_at' => $shebaChanged ? null : $card->sheba_verified_at,
        ]);

        ActivityLogger::log(
            'seller.card.updated',
            'کارت بانکی فروشنده '.$this->sellerDisplayName().' توسط مدیر ویرایش شد',
            subject: $this->seller,
            before: $before,
            after: ['card_number' => $this->cardNumber, 'sheba' => $fullSheba, 'full_name' => $this->cardName],
        );

        $this->closeCardModal();

        $this->dispatch('panel-toast', type: 'success', message: 'کارت بانکی به‌روزرسانی شد. ✅');
    }

    public function confirmDeleteCard(int $cardId): void
    {
        $this->cardConfirmDeleteId = $cardId;
    }

    public function deleteCard(): void
    {
        if ($this->cardConfirmDeleteId === null) {
            return;
        }

        $card = BankCard::query()->where('seller_id', $this->sellerId)->find($this->cardConfirmDeleteId);
        $this->cardConfirmDeleteId = null;

        if (! $card) {
            return;
        }

        $wasDefault = (bool) $card->is_default;
        $label = $card->maskedCard();
        $card->delete();

        // کارتِ پیش‌فرض حذف شد → اولین کارتِ باقی‌مانده پیش‌فرض می‌شود
        if ($wasDefault) {
            BankCard::query()->where('seller_id', $this->sellerId)
                ->orderBy('id')
                ->first()
                ?->update(['is_default' => true]);
        }

        ActivityLogger::log(
            'seller.card.deleted',
            'کارت بانکی ('.$label.') فروشنده '.$this->sellerDisplayName().' توسط مدیر حذف شد',
            subject: $this->seller,
        );

        $this->dispatch('panel-toast', type: 'success', message: 'کارت بانکی حذف شد. ✅');
    }

    public function makeCardDefault(int $cardId): void
    {
        $card = BankCard::query()->where('seller_id', $this->sellerId)->find($cardId);

        if (! $card || $card->is_default) {
            return;
        }

        BankCard::query()->where('seller_id', $this->sellerId)->update(['is_default' => false]);
        $card->update(['is_default' => true]);

        ActivityLogger::log(
            'seller.card.default_changed',
            'کارت پیش‌فرض برداشتِ فروشنده '.$this->sellerDisplayName().' توسط مدیر عوض شد',
            subject: $this->seller,
            after: ['card_number' => $card->maskedCard()],
        );

        $this->dispatch('panel-toast', type: 'success', message: 'این کارت به‌عنوان پیش‌فرض برداشت ثبت شد. ✅');
    }

    /* ═════════ v0.89.0 — دسترسی کاملِ مدیر: «اطلاعات شخصی» (ویرایش) ═════════ */

    public bool $identityModalOpen = false;

    public string $identityFirstName = '';

    public string $identityLastName = '';

    public string $identityNationalCode = '';

    public string $identityBirthDate = ''; // جلالی «۱۳۷۰/۰۵/۲۰» — خالی = بدون تاریخ

    public function openIdentityEdit(): void
    {
        $verification = $this->verification;

        if (! $verification) {
            $this->dispatch('panel-toast', type: 'warning', message: 'این فروشنده هنوز «اطلاعات شخصی» را باز نکرده است.');

            return;
        }

        $this->identityFirstName = (string) ($verification->first_name ?? '');
        $this->identityLastName = (string) ($verification->last_name ?? '');
        $this->identityNationalCode = (string) ($verification->national_code ?? '');
        $this->identityBirthDate = $verification->birth_date !== null
            ? implode('/', array_map(fn (int $p) => (string) $p, JDate::toJalali(
                (int) $verification->birth_date->format('Y'),
                (int) $verification->birth_date->format('n'),
                (int) $verification->birth_date->format('j'),
            )))
            : '';
        $this->resetErrorBag();
        $this->identityModalOpen = true;
    }

    public function closeIdentityModal(): void
    {
        $this->identityModalOpen = false;
        $this->identityFirstName = '';
        $this->identityLastName = '';
        $this->identityNationalCode = '';
        $this->identityBirthDate = '';
    }

    /** جلالی «۱۳۷۰/۰۵/۲۰» → Carbon؛ null برای خالی، false برای نامعتبر. */
    private function parseJalaliDate(string $value): Carbon|false|null
    {
        $value = trim(str_replace(['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'], ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], $value));

        if ($value === '') {
            return null;
        }

        if (! preg_match('/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/', $value, $m)) {
            return false;
        }

        $jy = (int) $m[1];
        $jm = (int) $m[2];
        $jd = (int) $m[3];

        if ($jy < 1300 || $jy > 1500 || $jm < 1 || $jm > 12 || $jd < 1 || $jd > 31) {
            return false;
        }

        [$gy, $gm, $gd] = JDate::toGregorian($jy, $jm, $jd);

        try {
            $carbon = Carbon::create($gy, $gm, $gd, 0, 0, 0);
        } catch (\Throwable) {
            return false;
        }

        [$rjy, $rjm, $rjd] = JDate::toJalali((int) $carbon->format('Y'), (int) $carbon->format('n'), (int) $carbon->format('j'));

        return ($rjy === $jy && $rjm === $jm && $rjd === $jd) ? $carbon : false;
    }

    public function saveIdentity(): void
    {
        $verification = $this->verification;

        if (! $verification) {
            $this->closeIdentityModal();

            return;
        }

        $this->validate([
            'identityFirstName' => ['nullable', 'string', 'max:80'],
            'identityLastName' => ['nullable', 'string', 'max:80'],
            'identityNationalCode' => ['nullable', 'string'],
            'identityBirthDate' => ['nullable', 'string', 'max:20'],
        ], [
            'identityFirstName.max' => 'نام حداکثر ۸۰ کاراکتر است.',
            'identityLastName.max' => 'نام خانوادگی حداکثر ۸۰ کاراکتر است.',
        ]);

        $code = SellerIdentity::normalizeNationalCode($this->identityNationalCode);

        if ($this->identityNationalCode !== '' && $code === null) {
            $this->addError('identityNationalCode', 'کد ملی باید ۱۰ رقم باشد.');

            return;
        }

        if ($code !== null && ! SellerIdentity::isValidNationalCode($code)) {
            $this->addError('identityNationalCode', 'کد ملی واردشده معتبر نیست — رقم کنترل آن اشتباه است.');

            return;
        }

        if ($code !== null) {
            $taken = SellerVerification::query()
                ->where('national_code', $code)
                ->where('seller_id', '!=', $this->sellerId)
                ->exists();

            if ($taken) {
                $this->addError('identityNationalCode', 'این کد ملی قبلاً برای فروشندهٔ دیگری ثبت شده است.');

                return;
            }
        }

        $birthDate = $this->parseJalaliDate($this->identityBirthDate);

        if ($birthDate === false) {
            $this->addError('identityBirthDate', 'تاریخ تولد را به شکل جلالی «۱۳۷۰/۰۵/۲۰» وارد کنید.');

            return;
        }

        $before = [
            'first_name' => $verification->first_name,
            'last_name' => $verification->last_name,
            'national_code' => $verification->national_code,
            'birth_date' => $verification->birth_date?->format('Y-m-d'),
        ];

        // تغییرِ کد ملی = مُهرِ استعلامِ قبلی دیگر صادق نیست — پاک می‌شود تا
        // فروشنده در ذخیرهٔ بعدیِ خودش استعلامِ تازه بگیرد.
        $codeChanged = $code !== null && (string) $verification->national_code !== $code;

        $verification->update([
            'first_name' => trim($this->identityFirstName) !== '' ? trim($this->identityFirstName) : null,
            'last_name' => trim($this->identityLastName) !== '' ? trim($this->identityLastName) : null,
            'national_code' => $code,
            'birth_date' => $birthDate,
        ]);

        if ($codeChanged) {
            $verification->forceFill([
                'national_code_verified_at' => null,
                'national_code_verified_mobile' => null,
            ])->save();
        }

        if ($this->seller) {
            SellerIdentity::flushOnboarding($this->seller->id);
        }

        ActivityLogger::log(
            'seller.verification.admin_edited',
            'اطلاعات شخصی فروشنده '.$this->sellerDisplayName().' توسط مدیر ویرایش شد',
            subject: $this->seller,
            before: $before,
            after: [
                'first_name' => $verification->first_name,
                'last_name' => $verification->last_name,
                'national_code' => $verification->national_code,
                'birth_date' => $verification->birth_date?->format('Y-m-d'),
                'lock_cleared' => $codeChanged,
            ],
        );

        $this->closeIdentityModal();

        $this->dispatch('panel-toast', type: 'success', message: $codeChanged
            ? 'اطلاعات شخصی ذخیره شد — چون کد ملی عوض شد، مُهرِ استعلام قبلی پاک شد و فروشنده در ذخیرهٔ بعدی استعلامِ تازه می‌گیرد. ✅'
            : 'اطلاعات شخصی ذخیره شد. ✅');
    }

    /* ═════════ v0.89.0 — دسترسی کاملِ مدیر: حمل و نقل (CRUD کامل روش‌های ارسال) ═════════ */

    public bool $carrierModalOpen = false;

    public ?int $carrierEditId = null;

    public string $carrierTitle = '';

    public $carrierImage = null;

    public bool $carrierRemoveImage = false;

    public bool $carrierIsActive = true;

    public string $carrierWaitingTime = '';

    public string $carrierMaxPackageWeight = '';

    public string $carrierMinPackageWeight = '';

    public string $carrierDescription = '';

    public int $carrierProvinceId = 0;

    public int $carrierCityId = 0;

    public bool $carrierCarrigeForward = false;

    public string $carrierBasePrice = '';

    public string $carrierFreeShippingWeight = '';

    public string $carrierFreeShippingPrice = '';

    public string $carrierExtraCost = '';

    public string $carrierCoveredCities = Carrier::COVERED_ALL;

    public array $carrierCoveredCityIds = [];

    public int $carrierZoneProvinceId = 0;

    public string $carrierDeliveryTimeType = Carrier::TIME_DEFAULT;

    public int $carrierStartDaysAfterOrder = 1;

    public string $carrierDefaultDeliveryRange = '';

    public int $carrierUserSelectRanges = 7;

    public bool $carrierDisableFridays = false;

    public bool $carrierDisableHolidays = false;

    /** Weight tiers — same shape as the seller modal. */
    public array $carrierTariffs = [];

    public function getHolidaysFileMissingYearProperty(): ?int
    {
        $from = Carbon::today()->addDays(max(1, (int) $this->carrierStartDaysAfterOrder));
        $to = $from->copy()->addDays(45);

        $fromJy = JDate::toJalali((int) $from->format('Y'), (int) $from->format('n'), (int) $from->format('j'))[0];
        $toJy = JDate::toJalali((int) $to->format('Y'), (int) $to->format('n'), (int) $to->format('j'))[0];

        for ($jy = $fromJy; $jy <= $toJy; $jy++) {
            if (! IranHolidays::exists($jy)) {
                return $jy;
            }
        }

        return null;
    }

    public function getHolidaysUnavailableProperty(): bool
    {
        return $this->holidaysFileMissingYear !== null;
    }

    public function openCarrierCreate(): void
    {
        $this->resetCarrierForm();
        $this->resetErrorBag();
        $this->carrierModalOpen = true;
    }

    public function openCarrierEdit(int $carrierId): void
    {
        $carrier = $this->findCarrier($carrierId);

        if (! $carrier) {
            return;
        }

        $this->resetCarrierForm();
        $this->resetErrorBag();

        $this->carrierEditId = $carrier->id;
        $this->carrierTitle = (string) $carrier->title;
        $this->carrierIsActive = (bool) $carrier->is_active;
        $this->carrierWaitingTime = (string) ($carrier->waiting_time ?? '');
        $this->carrierMaxPackageWeight = $carrier->max_package_weight ? (string) $carrier->max_package_weight : '';
        $this->carrierMinPackageWeight = $carrier->min_package_weight ? (string) $carrier->min_package_weight : '';
        $this->carrierDescription = (string) ($carrier->description ?? '');
        $this->carrierProvinceId = (int) ($carrier->origin_province_id ?? 0);
        $this->carrierCityId = (int) ($carrier->origin_city_id ?? 0);
        $this->carrierCarrigeForward = (bool) $carrier->carriage_forward;
        $this->carrierBasePrice = $carrier->base_price ? (string) $carrier->base_price : '';
        $this->carrierFreeShippingWeight = $carrier->free_shipping_weight ? (string) $carrier->free_shipping_weight : '';
        $this->carrierFreeShippingPrice = $carrier->free_shipping_price ? (string) $carrier->free_shipping_price : '';
        $this->carrierExtraCost = (string) ($carrier->extra_cost ?: 0);
        $this->carrierCoveredCities = $carrier->covered_cities;
        $this->carrierCoveredCityIds = $carrier->cities()->pluck('city_id')->map(fn ($v) => (int) $v)->all();
        $this->carrierDeliveryTimeType = $carrier->delivery_time_type;
        $this->carrierStartDaysAfterOrder = min(11, max(1, (int) $carrier->start_days_after_order));
        $this->carrierDefaultDeliveryRange = (string) ($carrier->default_delivery_range ?? '');
        $this->carrierUserSelectRanges = (int) ($carrier->user_select_ranges ?? 7);
        $this->carrierDisableFridays = (bool) $carrier->disable_fridays;
        $this->carrierDisableHolidays = (bool) $carrier->disable_holidays && ! $this->holidaysUnavailable;
        $this->carrierTariffs = $carrier->tariffs
            ->map(fn (CarrierTariff $tariff) => [
                'zone_type' => $tariff->zone_type,
                'max_weight' => (string) $tariff->max_weight,
                'cost' => (string) $tariff->cost,
            ])
            ->values()
            ->all();

        $this->carrierModalOpen = true;
    }

    public function closeCarrierModal(): void
    {
        $this->carrierModalOpen = false;
        $this->carrierEditId = null;
    }

    private function resetCarrierForm(): void
    {
        $this->carrierEditId = null;
        $this->carrierTitle = '';
        $this->carrierImage = null;
        $this->carrierRemoveImage = false;
        $this->carrierIsActive = true;
        $this->carrierWaitingTime = '';
        $this->carrierMaxPackageWeight = '';
        $this->carrierMinPackageWeight = '';
        $this->carrierDescription = '';
        $this->carrierProvinceId = 0;
        $this->carrierCityId = 0;
        $this->carrierCarrigeForward = false;
        $this->carrierBasePrice = '';
        $this->carrierFreeShippingWeight = '';
        $this->carrierFreeShippingPrice = '';
        $this->carrierExtraCost = '';
        $this->carrierCoveredCities = Carrier::COVERED_ALL;
        $this->carrierCoveredCityIds = [];
        $this->carrierZoneProvinceId = 0;
        $this->carrierDeliveryTimeType = Carrier::TIME_DEFAULT;
        $this->carrierStartDaysAfterOrder = 1;
        $this->carrierDefaultDeliveryRange = '';
        $this->carrierUserSelectRanges = 7;
        $this->carrierDisableFridays = false;
        $this->carrierDisableHolidays = false;
        $this->carrierTariffs = [];
    }

    public function addCarrierTariffRow(): void
    {
        if (count($this->carrierTariffs) >= 12) {
            return;
        }

        $this->carrierTariffs[] = [
            'zone_type' => CarrierTariff::ZONE_IN,
            'max_weight' => '',
            'cost' => '',
        ];
    }

    public function removeCarrierTariffRow(int $index): void
    {
        if (! isset($this->carrierTariffs[$index])) {
            return;
        }

        unset($this->carrierTariffs[$index]);
        $this->carrierTariffs = array_values($this->carrierTariffs);
    }

    public function updatedCarrierTariffs($value, string $key): void
    {
        if (str_ends_with($key, '.max_weight') || str_ends_with($key, '.cost')) {
            [$index, $field] = explode('.', $key);

            if (isset($this->carrierTariffs[(int) $index])) {
                $this->carrierTariffs[(int) $index][$field] = Fmt::toLatin((string) $value);
            }
        }
    }

    public function updatedCarrierProvinceId(): void
    {
        $this->carrierCityId = 0;
    }

    public function updatedCarrierCoveredCities(): void
    {
        if ($this->carrierCoveredCities === Carrier::COVERED_ALL) {
            $this->carrierCoveredCityIds = [];
        }
    }

    public function updatedCarrierMaxPackageWeight($value): void
    {
        $this->carrierMaxPackageWeight = Fmt::toLatin((string) $value);
    }

    public function updatedCarrierMinPackageWeight($value): void
    {
        $this->carrierMinPackageWeight = Fmt::toLatin((string) $value);
    }

    public function updatedCarrierFreeShippingWeight($value): void
    {
        $this->carrierFreeShippingWeight = Fmt::toLatin((string) $value);
    }

    public function updatedCarrierFreeShippingPrice($value): void
    {
        $this->carrierFreeShippingPrice = Fmt::toLatin((string) $value);
    }

    public function updatedCarrierExtraCost($value): void
    {
        $this->carrierExtraCost = Fmt::toLatin((string) $value);
    }

    public function updatedCarrierBasePrice($value): void
    {
        $this->carrierBasePrice = Fmt::toLatin((string) $value);
    }

    public function saveCarrier(): void
    {
        $this->validate($this->carrierRules(), $this->carrierMessages());

        $carrier = $this->carrierEditId
            ? $this->findCarrier($this->carrierEditId)
            : new Carrier(['shop_id' => $this->shopId()]);

        if (! $carrier) {
            $this->closeCarrierModal();

            return;
        }

        $wasEditing = (bool) $this->carrierEditId;

        $carrier->fill([
            'title' => trim($this->carrierTitle),
            'is_active' => $this->carrierIsActive,
            'waiting_time' => trim($this->carrierWaitingTime) !== '' ? trim($this->carrierWaitingTime) : null,
            'max_package_weight' => $this->carrierMaxPackageWeight !== '' ? (int) $this->carrierMaxPackageWeight : null,
            'min_package_weight' => $this->carrierMinPackageWeight !== '' ? (int) $this->carrierMinPackageWeight : null,
            'description' => trim($this->carrierDescription) !== '' ? trim($this->carrierDescription) : null,
            'origin_province_id' => $this->carrierProvinceId > 0 ? $this->carrierProvinceId : null,
            'origin_city_id' => $this->carrierCityId > 0 ? $this->carrierCityId : null,
            'carriage_forward' => $this->carrierCarrigeForward,
            'base_price' => $this->carrierBasePrice !== '' ? (int) $this->carrierBasePrice : 0,
            'free_shipping_weight' => $this->carrierFreeShippingWeight !== '' ? (int) $this->carrierFreeShippingWeight : null,
            'free_shipping_price' => $this->carrierFreeShippingPrice !== '' ? (int) $this->carrierFreeShippingPrice : null,
            'extra_cost' => $this->carrierExtraCost !== '' ? (int) $this->carrierExtraCost : 0,
            'covered_cities' => $this->carrierCoveredCities,
            'delivery_time_type' => $this->carrierDeliveryTimeType,
            'start_days_after_order' => (int) $this->carrierStartDaysAfterOrder,
            'default_delivery_range' => trim($this->carrierDefaultDeliveryRange) !== '' ? trim($this->carrierDefaultDeliveryRange) : null,
            'user_select_ranges' => $this->carrierDeliveryTimeType === Carrier::TIME_USER_SELECT ? (int) $this->carrierUserSelectRanges : null,
            'disable_fridays' => $this->carrierDeliveryTimeType === Carrier::TIME_USER_SELECT ? $this->carrierDisableFridays : false,
            'disable_holidays' => $this->carrierDeliveryTimeType === Carrier::TIME_USER_SELECT
                ? ($this->carrierDisableHolidays && ! $this->holidaysUnavailable)
                : false,
        ]);

        if (! $carrier->exists) {
            $carrier->sort = (int) Carrier::query()->where('shop_id', $this->shopId())->max('sort') + 1;
        }

        $carrier->save();

        if ($this->carrierImage) {
            if ($carrier->image_path) {
                \Storage::disk('public')->delete($carrier->image_path);
            }

            $carrier->update(['image_path' => $this->carrierImage->store('carriers', 'public')]);
        } elseif ($this->carrierRemoveImage && $carrier->image_path) {
            \Storage::disk('public')->delete($carrier->image_path);
            $carrier->update(['image_path' => null]);
        }

        $carrier->cities()->sync(
            $this->carrierCoveredCities === Carrier::COVERED_SELECT_CITY ? array_map('intval', $this->carrierCoveredCityIds) : []
        );

        $this->syncCarrierTariffs($carrier);

        $this->closeCarrierModal();

        ActivityLogger::log(
            $wasEditing ? 'seller.carrier.updated' : 'seller.carrier.created',
            ($wasEditing ? 'روش ارسال «' : 'روش ارسال جدید «').$carrier->title.'» فروشگاه '.$this->sellerDisplayName().' توسط مدیر '.($wasEditing ? 'ویرایش' : 'ساخته').' شد',
            subject: $this->seller,
        );

        $this->dispatch('panel-toast', type: 'success', message: $wasEditing
            ? 'روش ارسال به‌روزرسانی شد. ✅'
            : 'روش ارسال جدید ایجاد شد. ✅');
    }

    public function toggleCarrier(int $carrierId): void
    {
        $carrier = $this->findCarrier($carrierId);

        if (! $carrier) {
            return;
        }

        $carrier->update(['is_active' => ! $carrier->is_active]);

        ActivityLogger::log(
            'seller.carrier.toggled',
            'روش ارسال «'.$carrier->title.'» فروشگاه '.$this->sellerDisplayName().' توسط مدیر '.($carrier->is_active ? 'فعال' : 'غیرفعال').' شد',
            subject: $this->seller,
        );
    }

    public function deleteCarrier(int $carrierId): void
    {
        $carrier = $this->findCarrier($carrierId);

        if (! $carrier) {
            return;
        }

        $title = $carrier->title;
        $carrier->tariffs()->delete();
        $carrier->cities()->detach();

        if ($carrier->image_path) {
            \Storage::disk('public')->delete($carrier->image_path);
        }

        $carrier->delete();

        ActivityLogger::log(
            'seller.carrier.deleted',
            'روش ارسال «'.$title.'» فروشگاه '.$this->sellerDisplayName().' توسط مدیر حذف شد',
            subject: $this->seller,
        );

        $this->dispatch('panel-toast', type: 'success', message: 'روش ارسال حذف شد. ✅');
    }

    private function findCarrier(int $id): ?Carrier
    {
        return $this->shopId() > 0
            ? Carrier::query()->where('shop_id', $this->shopId())->with('tariffs')->find($id)
            : null;
    }

    private function syncCarrierTariffs(Carrier $carrier): void
    {
        $rows = collect($this->carrierTariffs)
            ->map(fn (array $row) => [
                'zone_type' => $row['zone_type'] === CarrierTariff::ZONE_OUT ? CarrierTariff::ZONE_OUT : CarrierTariff::ZONE_IN,
                'max_weight' => (int) $row['max_weight'],
                'cost' => (int) $row['cost'],
            ])
            ->filter(fn (array $row) => $row['max_weight'] > 0 && $row['cost'] >= 0)
            ->sortBy('max_weight')
            ->values();

        $carrier->tariffs()->delete();

        foreach ($rows as $i => $row) {
            $carrier->tariffs()->create($row + ['sort' => $i]);
        }
    }

    protected function carrierRules(): array
    {
        return [
            'carrierTitle' => ['required', 'string', 'min:2', 'max:120'],
            'carrierImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024', ImagePayload::rule()],
            'carrierIsActive' => ['boolean'],
            'carrierWaitingTime' => ['nullable', 'string', 'max:120'],
            'carrierMaxPackageWeight' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'carrierMinPackageWeight' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'carrierDescription' => ['nullable', 'string', 'max:2000'],
            'carrierProvinceId' => ['required', 'integer', 'exists:provinces,id'],
            'carrierCityId' => [Rule::excludeIf(fn () => $this->carrierCityId === 0), 'integer', 'exists:cities,id'],
            'carrierCarrigeForward' => ['boolean'],
            'carrierBasePrice' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'carrierFreeShippingWeight' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'carrierFreeShippingPrice' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'carrierExtraCost' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'carrierCoveredCities' => ['required', 'in:'.Carrier::COVERED_ALL.','.Carrier::COVERED_SELECT_CITY],
            'carrierCoveredCityIds' => ['exclude_unless:carrierCoveredCities,'.Carrier::COVERED_SELECT_CITY, 'required', 'array', 'min:1'],
            'carrierCoveredCityIds.*' => ['integer', 'exists:cities,id'],
            'carrierDeliveryTimeType' => ['required', 'in:'.Carrier::TIME_DEFAULT.','.Carrier::TIME_USER_SELECT],
            'carrierStartDaysAfterOrder' => ['required', 'integer', 'min:1', 'max:11'],
            'carrierDefaultDeliveryRange' => ['exclude_unless:carrierDeliveryTimeType,'.Carrier::TIME_DEFAULT, 'required', 'string', 'min:3', 'max:150'],
            'carrierUserSelectRanges' => ['exclude_unless:carrierDeliveryTimeType,'.Carrier::TIME_USER_SELECT, 'required', 'integer', 'in:7,10,15,20'],
            'carrierDisableFridays' => ['boolean'],
            'carrierDisableHolidays' => ['boolean'],
            'carrierTariffs' => ['nullable', 'array', 'max:12'],
            'carrierTariffs.*.zone_type' => ['required', 'in:'.CarrierTariff::ZONE_IN.','.CarrierTariff::ZONE_OUT],
            'carrierTariffs.*.max_weight' => ['required', 'integer', 'min:1', 'max:10000000'],
            'carrierTariffs.*.cost' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ];
    }

    protected function carrierMessages(): array
    {
        return [
            'carrierTitle.required' => 'عنوان روش ارسال را وارد کنید.',
            'carrierTitle.min' => 'عنوان حداقل ۲ کاراکتر است.',
            'carrierImage.image' => 'فایل انتخاب‌شده تصویر نیست.',
            'carrierImage.max' => 'حجم تصویر حداکثر ۱ مگابایت است.',
            'carrierProvinceId.required' => 'استان فروشگاه (مبدأ ارسال) را انتخاب کنید.',
            'carrierCoveredCityIds.required' => 'حداقل یک شهر تحت پوشش انتخاب کنید.',
            'carrierDefaultDeliveryRange.required' => 'متن بازه زمانی ارسال پیش‌فرض را وارد کنید.',
            'carrierStartDaysAfterOrder.min' => 'شروع بازه زمانی ارسال باید حداقل ۱ روز بعد از ثبت سفارش باشد.',
            'carrierStartDaysAfterOrder.max' => 'شروع بازه زمانی ارسال حداکثر ۱۱ روز بعد از ثبت سفارش است.',
            'carrierUserSelectRanges.required' => 'طول بازه انتخابی مشتری (۷/۱۰/۱۵/۲۰ روزه) را انتخاب کنید.',
            'carrierUserSelectRanges.in' => 'طول بازه انتخابی مشتری باید ۷، ۱۰، ۱۵ یا ۲۰ روزه باشد.',
            'carrierTariffs.*.max_weight.required' => 'حداکثر وزن هر پله تعرفه را وارد کنید.',
            'carrierTariffs.*.cost.required' => 'هزینه ارسال هر پله تعرفه را وارد کنید.',
        ];
    }

    public function getCarrierProvincesProperty(): Collection
    {
        return Province::query()->orderBy('ordering')->orderBy('id')->get(['id', 'name']);
    }

    public function getCarrierOriginCitiesProperty(): Collection
    {
        return $this->carrierProvinceId > 0
            ? City::query()->where('province_id', $this->carrierProvinceId)->orderBy('ordering')->orderBy('id')->get(['id', 'name'])
            : collect();
    }

    public function getCarrierZoneCitiesProperty(): Collection
    {
        return $this->carrierZoneProvinceId > 0
            ? City::query()->where('province_id', $this->carrierZoneProvinceId)->orderBy('ordering')->orderBy('id')->get(['id', 'name'])
            : collect();
    }

    public function getCarrierCoveredNamesProperty(): Collection
    {
        if ($this->carrierCoveredCityIds === []) {
            return collect();
        }

        return City::query()->whereIn('id', $this->carrierCoveredCityIds)->get(['id', 'name']);
    }

    /* ═════════ v0.89.0 — دسترسی کاملِ مدیر: محصولات و کدهای تخفیف ═════════ */

    public function toggleProductPublish(int $productId): void
    {
        $product = Product::query()->where('shop_id', $this->shopId())->find($productId);

        if (! $product) {
            return;
        }

        $product->update(['status' => $product->status === 'published' ? 'draft' : 'published']);

        ActivityLogger::log(
            'product.status_changed',
            'وضعیت کالای «'.$product->name.'» توسط مدیر به «'.($product->status === 'published' ? 'منتشرشده' : 'پیش‌نویس').'» تغییر کرد',
            subject: $this->seller,
        );
    }

    public function deleteProduct(int $productId): void
    {
        $product = Product::query()->with('images')->where('shop_id', $this->shopId())->find($productId);

        if (! $product) {
            return;
        }

        foreach ($product->images as $image) {
            $image->deleteFile();
        }

        $name = $product->name;
        $successorId = $product->deleteWithCatalogHandover();

        \Cache::forget('ip:df:products:'.((int) $product->shop_id).':v2');
        \Cache::forget('ip:filters:data:'.((int) $product->shop_id).':v1');

        ActivityLogger::log(
            'product.deleted',
            'کالای «'.$name.'» توسط مدیر از فروشگاه '.$this->sellerDisplayName().' حذف شد',
            subject: $this->seller,
        );

        $this->dispatch('panel-toast', type: 'success', message: $successorId !== null
            ? 'محصول «'.$name.'» حذف شد — فروشندگانِ پیوسته به اولین فروشنده منتقل شدند. ✅'
            : 'محصول «'.$name.'» حذف شد. ✅');
    }

    public function toggleDiscount(int $discountId): void
    {
        $discount = Discount::query()->where('shop_id', $this->shopId())->find($discountId);

        if (! $discount) {
            return;
        }

        $discount->update(['published' => ! $discount->published]);
    }

    public function deleteDiscount(int $discountId): void
    {
        $discount = Discount::query()->where('shop_id', $this->shopId())->find($discountId);

        if (! $discount) {
            return;
        }

        $code = $discount->code;
        $discount->delete();

        ActivityLogger::log(
            'discount.deleted',
            'کد تخفیف «'.$code.'» فروشگاه '.$this->sellerDisplayName().' توسط مدیر حذف شد',
            subject: $this->seller,
        );

        $this->dispatch('panel-toast', type: 'success', message: 'کد تخفیف حذف شد. ✅');
    }

    public function render()
    {
        $seller = $this->seller;

        abort_if(! $seller, 404);

        $carrierModalOpen = $this->carrierModalOpen;

        return view('livewire.admin.users.seller-show', [
            'seller' => $seller,
            'shop' => $seller->shop,
            'stats' => $this->stats,
            'chart' => $this->chart,
            'products' => $this->products,
            'orders' => $this->orders,
            'discounts' => $this->discounts,
            'wallet' => $this->wallet,
            'transactions' => $this->transactions,
            'bankCards' => $this->bankCards,
            'categories' => $this->categories,
            'carriers' => $this->carriers,
            'filters' => $this->filters,
            'hasMore' => $this->hasMore,
            'verification' => $this->verification,
            'verificationView' => $this->verificationView,
            'carrierProvinces' => $carrierModalOpen ? $this->carrierProvinces : collect(),
            'carrierOriginCities' => $carrierModalOpen ? $this->carrierOriginCities : collect(),
            'carrierZoneCities' => $carrierModalOpen ? $this->carrierZoneCities : collect(),
            'carrierCoveredNames' => $carrierModalOpen ? $this->carrierCoveredNames : collect(),
            'holidaysUnavailable' => $carrierModalOpen ? $this->holidaysUnavailable : false,
        ])->title('فروشنده: '.($seller->full_name ?: '@'.$seller->instagram_username))
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — فروشندگان']);
    }
}
