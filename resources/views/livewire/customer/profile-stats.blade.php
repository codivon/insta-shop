{{-- سه باکس آماری پروفایل مشتری — رندر فرزند #[Lazy] یعنی
     App\Livewire\Customer\ProfileStats پس از لود صفحه؛ بقیهٔ صفحه
     (کارت هویتی، فرم نام، منوها، خروج) لحظه‌ای رندر می‌شود — client:
     «موارد ثابت هایی که گفتم اول کار باید لود بشه». مارک‌آپ عیناً از
     صفحهٔ والد منتقل شده است. --}}
<div class="mt-4 grid grid-cols-3 gap-3">
    <a href="{{ route('shop.favorites') }}" wire:navigate
       class="flex flex-col items-center gap-1.5 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm transition hover:border-rose-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-rose-800">
        <span class="grid size-10 place-items-center rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400">
            <x-icon name="heart" class="size-5" />
        </span>
        <div class="text-center">
            <div class="text-sm font-extrabold">{{ \App\Support\Fmt::toFa($stats['favorites']) }}</div>
            <div class="text-[9px] text-slate-400">علاقه‌مندی</div>
        </div>
    </a>
    <a href="{{ route('shop.cart') }}" wire:navigate
       class="flex flex-col items-center gap-1.5 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm transition hover:border-primary-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-primary-800">
        <span class="grid size-10 place-items-center rounded-xl bg-primary-100 text-primary-700 dark:bg-primary-950 dark:text-primary-300">
            <x-icon name="cart" class="size-5" />
        </span>
        <div class="text-center">
            <div class="text-sm font-extrabold">{{ \App\Support\Fmt::toFa($stats['cart']) }}</div>
            <div class="text-[9px] text-slate-400">سبد خرید</div>
        </div>
    </a>
    <a href="{{ route('shop.orders') }}" wire:navigate
       class="flex flex-col items-center gap-1.5 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm transition hover:border-emerald-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-800">
        <span class="grid size-10 place-items-center rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">
            <x-icon name="inbox" class="size-5" />
        </span>
        <div class="text-center">
            <div class="text-sm font-extrabold">{{ \App\Support\Fmt::toFa($stats['orders']) }}</div>
            <div class="text-[9px] text-slate-400">سفارش‌ها</div>
        </div>
    </a>
</div>
