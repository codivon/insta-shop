{{-- Fallback view: mount() of the component always redirects to the market
     with a payment_result session — this markup only renders when that
     flow is bypassed (e.g. direct navigation). --}}
<div class="flex flex-col items-center justify-center gap-3 px-4 py-16 text-center">
    <span class="grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
        <x-icon name="info" class="size-7" />
    </span>
    <p class="text-sm font-bold">نتیجهٔ پرداخت</p>
    <p class="max-w-sm text-xs leading-6 text-slate-400">
        اگر از درگاه پرداخت به اینجا برگشته‌اید، نتیجه به‌صورت خودکار در صفحهٔ بازار نمایش داده می‌شود.
    </p>
    <a href="{{ route('admin.packages') }}" wire:navigate class="text-xs font-bold text-primary-600 underline underline-offset-4">رفتن به بازار پکیج‌ها</a>
</div>
