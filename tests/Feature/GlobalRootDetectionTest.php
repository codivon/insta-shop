<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\SellerSubscription;
use App\Models\Shop;
use App\Models\SupportTicket;
use FilesystemIterator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportMultipleRootElementDetection\MultipleRootElementsDetectedException;
use Livewire\Features\SupportMultipleRootElementDetection\SupportMultipleRootElementDetection;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use Tests\TestCase;

/**
 * v0.91.0 — آزمونِ سراسریِ «یک ریشه» (درخواستِ صاحبِ سایت بعد از بهم‌ریختگیِ
 * admin/users/sellers/{id}): هر کامپوننتِ Livewire — صفحهٔ کامل و جزیره و
 * فرزندِ لزی — باید دقیقاً «یک» عنصرِ ریشه داشته باشد؛ وگرنه یا Livewire در
 * حالتِ دیباگ با MultipleRootElementsDetectedException می‌ترکد، یا (بدونِ
 * دیباگ) مرورگر بی‌سروصدا محتوای صفحات بعدی را داخلِ ریشهٔ بازِ قبلی لانه
 * می‌کند و «کل صفحه بهم می‌ریزد» — همان که در صفحهٔ فروشندهٔ ادمین افتاد.
 *
 * سازوکار: کشفِ خودکارِ همهٔ کامپوننت‌ها از app/Livewire (هر کلاسِ
 * نمونه‌پذیرِ زیرِ کلاسِ Component)، ساختنِ فیکسچرهای مشترک (مدیرِ ابر،
 * فروشنده + فروشگاه + محصول + دسته + سفارشِ پرداخت‌شده + تیکت)، ورود با
 * گاردِ درست بر پایهٔ فضای‌نام (صفحاتِ Auth مهمان می‌مانند)، پر کردنِ
 * پارامترهایِ mount با بازتاب (Reflection)، رندرِ واقعی و شمارشِ ریشه‌ها با
 * همان کدی که خودِ Livewire برای هشدارش می‌خواند.
 *
 * ایزوله‌سازی: هر کامپوننت یک آزمونِ جداگانه است (Data Provider) — رندرهای
 * پشت‌سرهم در یک متد، رجیستریِ استاتیکِ فرزندهای Livewire را بینِ صفحات
 * مخلوط می‌کند و خطایِ کاذب می‌سازد؛ در واقعیت هر صفحه یک درخواستِ تازه است
 * و همین الگویِ آزمونِ تک‌نفره را می‌طلبد.
 *
 * صداقت: هیچ کامپوننتی بی‌اجازه رد نمی‌شود — هر رندرِ نشده یا باید در
 * EXPECTED_SKIPS با دلیل ثبت باشد یا آزمون می‌شکند؛ و اگر کامپوننتی که
 * روزی ردّ می‌شد حالا رندر می‌شود، آزمون می‌شکند تا اجازهٔ بی‌استفاده نماند.
 */
class GlobalRootDetectionTest extends TestCase
{
    use RefreshDatabase;

    /** کامپوننت‌هایی که در آزمونِ رندر بی‌معناست — با دلیلِ ثبت‌شده. */
    private const EXPECTED_SKIPS = [
        'App\Livewire\Admin\Packages\PaymentCallback' => 'کال‌بکِ درگاه — mount(Request) با transaction_id از query',
    ];

    private Admin $admin;

    private Seller $seller;

    private Shop $shop;

    private Customer $customer;

    private Category $category;

    private Product $product;

    private Order $order;

    private SupportTicket $sellerTicket;

    private SupportTicket $customerTicket;

    /** دلیلِ آخرین ردّ — برای پیامِ دقیق. */
    private string $skipReason = '';

    /* ─────────────── کشفِ کامپوننت‌ها (بدونِ کانتِینر) ─────────────── */

    /** @return array<class-string, array{0: class-string}> */
    public static function componentProvider(): array
    {
        $path = __DIR__.'/../../app/Livewire';

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
        );

        $cases = [];

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relative = Str::after($file->getPathname(), $path.DIRECTORY_SEPARATOR);
            $class = 'App\\Livewire\\'.str_replace(['/', '.php'], ['\\', ''], $relative);

            if (! class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);

            if ($reflection->isInstantiable() && is_a($class, Component::class, true)) {
                $cases[$class] = [$class];
            }
        }

        ksort($cases);

        return $cases;
    }

    /* ───────────────────────── فیکسچرها ───────────────────────── */

    private function buildFixtures(): void
    {
        // SECURITY (v0.20.0): is_super mass-assignable نیست — forceFill لازم است
        $this->admin = Admin::query()->create([
            'name' => 'مدیرِ ریشه‌یاب',
            'email' => 'root-ranger@local.test',
            'password' => 'Adm!n-Test-1405',
        ]);
        $this->admin->forceFill(['is_super' => true])->save();

        $this->seller = Seller::query()->create([
            'phone' => '09130000401',
            'instagram_username' => 'rootshop',
            'full_name' => 'فروشندهٔ ریشه‌یاب',
            'status' => 'approved',
        ]);

        $this->shop = Shop::query()->create([
            'seller_id' => $this->seller->id,
            'name' => 'فروشگاه ریشه‌یاب',
            'status' => 'active',
        ]);

        $this->customer = Customer::query()->create([
            'phone' => '09350000402',
            'full_name' => 'مشتریِ ریشه‌یاب',
            'password' => 'Customer-Test-1405',
        ]);

        $this->category = Category::query()->create([
            'name' => 'دستهٔ ریشه‌یاب',
            'slug' => 'root-ranger',
            'sort' => 1,
        ]);

        $this->product = Product::query()->create([
            'shop_id' => $this->shop->id,
            'category_id' => $this->category->id,
            'name' => 'محصولِ ریشه‌یاب',
            'slug' => 'root-ranger-product',
            'price' => 150000,
            'stock' => 10,
            'status' => Product::STATUS_PUBLISHED,
            'type' => Product::TYPE_PHYSICAL,
            'weight_grams' => 250,
            'unit' => 'تعداد',
        ]);

        $this->order = Order::query()->create([
            'customer_id' => $this->customer->id,
            'status' => Order::STATUSES[1], // paid
            'total_amount' => 150000,
            'items_count' => 1,
            'gateway' => 'local',
            'paid_at' => now(),
            'receiver_name' => $this->customer->full_name,
            'delivery_phone' => $this->customer->phone,
            'delivery_address' => 'تهران، خیابان ریشه‌یابی، پلاک ۱',
        ]);

        OrderItem::query()->create([
            'order_id' => $this->order->id,
            'shop_id' => $this->shop->id,
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'variant_id' => 0,
            'variant_label' => null,
            'unit_price' => 150000,
            'quantity' => 1,
        ]);

        $this->sellerTicket = SupportTicket::query()->create([
            'subject' => 'تیکتِ فروشندهٔ ریشه‌یاب',
            'category' => 'other',
            'status' => SupportTicket::STATUS_OPEN,
            'ticketable_type' => Seller::class,
            'ticketable_id' => $this->seller->id,
            'last_reply_at' => now(),
        ]);

        // فروشگاهِ عمومی فقط با اشتراکِ فعال دیده می‌شود (v0.23.0) —
        // StorefrontShow / ProductLanding / ProductShow همه همین شرط را دارند
        SellerSubscription::query()->create([
            'seller_id' => $this->seller->id,
            'plan_id' => null,
            'starts_at' => now(),
            'ends_at' => now()->addDays(10),
            'price_paid' => 0,
            'source' => SellerSubscription::SOURCE_ADMIN,
            'is_trial' => false,
        ]);

        $this->customerTicket = SupportTicket::query()->create([
            'subject' => 'تیکتِ مشتریِ ریشه‌یاب',
            'category' => 'other',
            'status' => SupportTicket::STATUS_OPEN,
            'ticketable_type' => Customer::class,
            'ticketable_id' => $this->customer->id,
            'last_reply_at' => now(),
        ]);
    }

    /* ─────────────── پارامترهای mount از فیکسچرها ─────────────── */

    /**
     * پارامترهای mount را از فیکسچرها پر می‌کند؛ هرچه پاس نشود null +
     * دلیلِ رد در skipReason.
     *
     * @return array<string, mixed>|null
     */
    private function resolveMountParams(string $class): ?array
    {
        $reflection = new ReflectionClass($class);

        if (! $reflection->hasMethod('mount')) {
            return [];
        }

        $method = new ReflectionMethod($class, 'mount');
        $params = [];

        foreach ($method->getParameters() as $param) {
            $type = $param->getType();

            // پارامترهای اختیاری که نام‌شان با فیکسچرها می‌خوانَد را هم
            // پر می‌کنیم (مثل StorefrontShow::mount(?string $instagram)) —
            // رندرِ واقعی‌تر از حالتِ null
            if ($param->isDefaultValueAvailable()) {
                if ($type instanceof ReflectionNamedType
                    && $type->isBuiltin()
                    && $param->getName() === 'instagram') {
                    $params['instagram'] = (string) $this->seller->instagram_username;
                }

                continue;
            }

            if (! $type instanceof ReflectionNamedType) {
                $this->skipReason = 'پارامترِ بدونِ تایپ: $'.$param->getName();

                return null;
            }

            $name = $param->getName();
            $typeName = $type->getName();

            $modelMap = [
                Seller::class => $this->seller,
                Shop::class => $this->shop,
                Customer::class => $this->customer,
                Category::class => $this->category,
                Product::class => $this->product,
                Order::class => $this->order,
                SupportTicket::class => str_contains($class, '\\Seller\\')
                    ? $this->sellerTicket
                    : $this->customerTicket,
            ];

            if (isset($modelMap[$typeName])) {
                $params[$name] = $modelMap[$typeName];

                continue;
            }

            if ($typeName === Request::class || is_subclass_of($typeName, Request::class)) {
                $this->skipReason = 'mount(Request) — کال‌بکِ بیرونِ رندر';

                return null;
            }

            $scalarMap = [
                'sellerId' => (int) $this->seller->id,
                'shopId' => (int) $this->shop->id,
                'customerId' => (int) $this->customer->id,
                'productId' => (int) $this->product->id,
                'enabled' => true,
                'instagram' => (string) $this->seller->instagram_username,
                'slug' => (string) $this->product->slug,
            ];

            if ($type->isBuiltin() && array_key_exists($name, $scalarMap)) {
                $params[$name] = $scalarMap[$name];

                continue;
            }

            $this->skipReason = 'پارامترِ ناشناخته: '.($type->isBuiltin() ? '$'.$name : $typeName.' $'.$name);

            return null;
        }

        return $params;
    }

    /** گاردِ مناسب برای هر فضای‌نام؛ صفحاتِ Auth مهمان می‌مانند. */
    private function guardFor(string $class): ?string
    {
        if (str_contains($class, '\\Auth\\')) {
            return null; // مهمان — ورودِ از پیش‌انجام‌شده، صفحهٔ ورود را می‌راند
        }

        if (str_starts_with($class, 'App\Livewire\Admin')) {
            return 'admin';
        }

        if (str_starts_with($class, 'App\Livewire\Seller')) {
            return 'seller';
        }

        if (str_starts_with($class, 'App\Livewire\Customer')) {
            return 'customer';
        }

        return null; // Storefront و بقیه: مهمان
    }

    private function actorFor(?string $guard): mixed
    {
        return match ($guard) {
            'admin' => $this->admin,
            'seller' => $this->seller,
            'customer' => $this->customer,
            default => null,
        };
    }

    /* ─────────────────────── آزمون ─────────────────────── */

    #[DataProvider('componentProvider')]
    public function test_renders_with_exactly_one_root_element(string $class): void
    {
        $this->buildFixtures();

        $params = $this->resolveMountParams($class);

        if ($params === null) {
            if (array_key_exists($class, self::EXPECTED_SKIPS)) {
                $this->markTestSkipped(self::EXPECTED_SKIPS[$class]);
            }

            $this->fail('رندِ نشدهٔ بی‌اجازه («'.$this->skipReason.'») — یا فیکسچر بساز یا به EXPECTED_SKIPS با دلیل اضافه کن');
        }

        if (array_key_exists($class, self::EXPECTED_SKIPS)) {
            $this->fail('EXPECTED_SKIPS دیگر لازم نیست — کامپوننت حالا رندر می‌شود؛ اجازه را حذف کن: '.$class);
        }

        $guard = $this->guardFor($class);
        $actor = $this->actorFor($guard);

        try {
            $testable = $actor !== null
                ? Livewire::actingAs($actor, $guard)->test($class, $params)
                : Livewire::test($class, $params);

            $html = $testable->html();
        } catch (MultipleRootElementsDetectedException) {
            $this->fail($class.' — Livewire خودش بیش از یک ریشه دید (ساختارِ blade خراب است)');
        }

        $roots = (new SupportMultipleRootElementDetection)->getRootElementCount($html);

        $this->assertSame(1, $roots,
            "قانونِ «یک ریشه»: {$class} دقیقاً {$roots} ریشه دارد — همهٔ محتوای صفحه باید داخلِ یک div ریشه باشد.");
    }
}
