{{-- سه باکس آماری پروفایل (محصول / سفارش / موجودی کیف پول) — رندر فرزند
     Lazy یعنی App\Livewire\Seller\ProfileStats پس از لود صفحه؛ صفحهٔ
     پروفایل خودش (منوها و کارت هویت) لحظه‌ای رندر می‌شود. --}}
<div class="mt-4 grid grid-cols-3 gap-3">
    <a href="{{ route('seller.shop') }}" wire:navigate.hover
       class="flex flex-col items-center gap-1.5 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm transition hover:border-primary-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-primary-800">
        <span class="grid size-10 place-items-center rounded-xl bg-primary-100 text-primary-700 dark:bg-primary-950 dark:text-primary-300">
            <x-icon name="package" class="size-5" />
        </span>
        <div class="text-center">
            <div class="text-sm font-extrabold">{{ \App\Support\Fmt::toFa($stats['products']) }}</div>
            <div class="text-[9px] text-slate-400">محصول</div>
        </div>
    </a>
    <a href="{{ route('seller.orders') }}" wire:navigate.hover
       class="flex flex-col items-center gap-1.5 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm transition hover:border-emerald-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-800">
        <span class="grid size-10 place-items-center rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">
            <x-icon name="bag" class="size-5" />
        </span>
        <div class="text-center">
            <div class="text-sm font-extrabold">{{ \App\Support\Fmt::toFa($stats['orders']) }}</div>
            <div class="text-[9px] text-slate-400">سفارش</div>
        </div>
    </a>
    <a href="{{ route('seller.wallet') }}" wire:navigate.hover
       class="flex flex-col items-center gap-1.5 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm transition hover:border-amber-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-amber-800">
        <span class="grid size-10 place-items-center rounded-xl bg-amber-100 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400">
            <x-icon name="wallet" class="size-5" />
        </span>
        <div class="text-center">
            <div class="text-sm font-extrabold">{{ \App\Support\Fmt::toFa($stats['balance']) }}</div>
            <div class="text-[9px] text-slate-400">موجودی کیف پول (تومان)</div>
        </div>
    </a>
</div>
