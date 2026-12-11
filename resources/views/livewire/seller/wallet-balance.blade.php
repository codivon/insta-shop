{{-- عدد موجودی کیف پول — رندر فرزند Lazy یعنی App\Livewire\Seller\WalletBalance پس از لود صفحه.
     پوستهٔ کارت موجودی (عنوان، چیپ «در انتظار تأیید» و دکمه‌های واریز/درخواست برداشت) لحظه‌ای
     از والد می‌آید و فقط همین عدد لودینگ دارد؛ تازه‌سازی پس از برداشت: ایونت «wallet-updated». --}}
<span class="text-2xl font-black tracking-tight">{{ \App\Support\Fmt::fa($balance) }}</span>
