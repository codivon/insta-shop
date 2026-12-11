{{-- ۴ باکس آمار صفحهٔ «فروشگاه من» (محصول / منتشرشده / ویژه / ناموجود) —
     رندر فرزند #[Lazy] یعنی App\Livewire\Seller\ShopStats پس از لود صفحه؛
     کارت فروشگاه (بنر/لوگو/نام/دکمه‌ها) لحظه‌ای رندر می‌شود (split R2-3). --}}
<div class="mt-3 grid grid-cols-4 gap-2">
    @foreach ([
        ['value' => \App\Support\Fmt::fa($stats['total']),      'label' => 'محصول'],
        ['value' => \App\Support\Fmt::fa($stats['published']),  'label' => 'منتشرشده'],
        ['value' => \App\Support\Fmt::fa($stats['special']),    'label' => 'ویژه'],
        ['value' => \App\Support\Fmt::fa($stats['outOfStock']), 'label' => 'ناموجود'],
    ] as $st)
        <div class="rounded-2xl bg-slate-50 p-2 text-center dark:bg-slate-800/60">
            <div class="text-sm font-black">{{ $st['value'] }}</div>
            <div class="mt-0.5 text-[9px] font-semibold text-slate-400">{{ $st['label'] }}</div>
        </div>
    @endforeach
</div>
