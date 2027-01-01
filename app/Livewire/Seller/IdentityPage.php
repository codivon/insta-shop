<?php

namespace App\Livewire\Seller;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\SellerVerification;
use App\Models\SellerVerificationFile;
use App\Support\AdminNotifier;
use App\Support\Fmt;
use App\Support\IdentityInquiry;
use App\Support\JDate;
use App\Support\SellerIdentity;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * v0.84.0 — «اطلاعات شخصی» — the identity-verification page of the seller
 * panel (owner request: «خریدار به اعتبار سایت من از فروشنده خرید میکند پس
 * باید از یک راهی فروشنده را تایید کنم … فقط بتونیم از پنل مدیریت شخصی
 * سازی کنیم»).
 *
 * The schema is admin-driven (تنظیمات فروشگاه‌ها → دریافت مدارک و مجوزها):
 *   • 4 fixed personal fields (نام / نام خانوادگی / کد ملی / تاریخ تولد) —
 *     always visible, each optionally required;
 *   • the admin-built document/license list — text, number or image
 *     (upload), each optionally required.
 *
 * Lifecycle: the page has ONE action — «ذخیره» (v0.87.0 — owner: «برای
 * ذخیره یک دکمه باشه و دکمه ذخیره پیشنویس رو حذف کن، و وقتی فیلد های
 * اجباری تکمیل نشده، ذخیره نشه»). A save with any required item
 * incomplete writes NOTHING (and burns no paid inquiry); a complete save
 * is only accepted when the ACTIVE استعلام answers «تطبیق» (v0.88.0 —
 * owner: a mismatch OR a provider error must never save the info and
 * falsely complete the «تکمیل اطلاعات» step). The accepted save goes to
 * the review queue (draft/rejected → pending) and notifies the admin
 * once; a pending row stays EDITABLE (fresh saves just update it, without
 * re-notifying) — only an APPROVED row is read-only for the seller.
 * A rejected row is editable again and shows the admin's note.
 *
 * Privacy: uploaded scans live on the PRIVATE `local` disk — the page
 * previews them only through the seller-owned streaming route
 * (seller.profile.identity.file), never a public URL.
 */
#[Layout('layouts.seller-slot')]
class IdentityPage extends Component
{
    use NotifiesOnValidation;
    use WithFileUploads;

    /* ── personal fields ── */
    public string $firstName = '';

    public string $lastName = '';

    public string $nationalCode = '';

    /** Jalali birth date (۳ عدد انتخابی) — empty = unknown. */
    public string $birthYear = '';

    public string $birthMonth = '';

    public string $birthDay = '';

    /* ── document fields: field_id => value / field_id => temp upload ── */
    public array $docValues = [];

    public array $docFiles = [];

    /** file_id => bool — «فایل ثبت‌شده را عوض می‌کنم» is not needed: a new
        upload replaces the old one directly. Kept for future use. */
    public function mount(): void
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            $this->redirect(route('seller.login'), navigate: true);

            return;
        }

        if (! SellerIdentity::enabled()) {
            // قابلیت خاموش — صفحه وجود ندارد؛ به پروفایل برگرد.
            $this->redirect(route('seller.profile'), navigate: true);

            return;
        }

        $verification = SellerIdentity::ensureForSeller($seller);

        $this->firstName = (string) $verification->first_name;
        $this->lastName = (string) $verification->last_name;
        $this->nationalCode = (string) $verification->national_code;

        if ($verification->birth_date !== null) {
            [$jy, $jm, $jd] = JDate::toJalali(
                (int) $verification->birth_date->format('Y'),
                (int) $verification->birth_date->format('n'),
                (int) $verification->birth_date->format('j'),
            );

            $this->birthYear = (string) $jy;
            $this->birthMonth = (string) $jm;
            $this->birthDay = (string) $jd;
        }

        // پاسخ‌های ثبت‌شدهٔ فیلدهای متن/عدد (فقط فیلدهای فعلی خوانده می‌شوند)
        foreach (SellerIdentity::documentFields(onlyActive: true) as $field) {
            $answer = SellerIdentity::answerFor($verification, $field['id']);

            if ($answer !== null && $field['type'] !== 'image') {
                $this->docValues[$field['id']] = (string) ($answer->value ?? '');
            }
        }
    }

    /* ── computed ─────────────────────────────────────────────────── */

    public function getVerificationProperty(): SellerVerification
    {
        $seller = auth('seller')->user();

        return SellerVerification::query()->firstOrCreate(['seller_id' => $seller->id]);
    }

    public function getPersonalRequiredProperty(): array
    {
        return SellerIdentity::personalRequired();
    }

    /** Only ACTIVE document fields (the seller never sees paused ones). */
    public function getDocumentFieldsProperty(): array
    {
        return SellerIdentity::documentFields(onlyActive: true);
    }

    public function getMissingProperty(): array
    {
        return SellerIdentity::missingRequired($this->verification);
    }

    /**
     * v0.85.0 — نوارِ پیشرفتِ صفحه: از total مواردِ اجباری چند مورد کامل شده
     * (فیلدهای شخصی اجباری + مدارکِ فعالِ اجباری).
     *
     * @return array{done: int, total: int}
     */
    public function getProgressProperty(): array
    {
        $required = SellerIdentity::personalRequired();
        $total = count(array_filter($required));

        foreach (SellerIdentity::documentFields(onlyActive: true) as $field) {
            if ($field['required']) {
                $total++;
            }
        }

        return [
            'done' => max(0, $total - count($this->missing)),
            'total' => $total,
        ];
    }

    /** v0.86.0 — کد ملی با استعلام شاهکار تأیید و قفل شده؟ (بک‌اند + UI) */
    public function getNationalCodeLockedProperty(): bool
    {
        return $this->verification->isNationalCodeLocked();
    }

    /** شمارهٔ موبایلی که استعلام تأییدشده است (برای چیپِ «تأییدشده برای …»). */
    public function getVerifiedMobileProperty(): ?string
    {
        return $this->verification->verifiedMobile();
    }

    /** استعلام فعال و کامل تنظیم شده؟ (برای hintِ زیر فیلد کد ملی) */
    public function getInquiryActiveProperty(): bool
    {
        return IdentityInquiry::active();
    }

    public function getBirthYearsProperty(): array
    {
        $out = [];

        for ($y = JDate::currentJalaliYear(); $y >= 1300; $y--) {
            $out[(string) $y] = (string) $y;
        }

        return $out;
    }

    /* ── actions ─────────────────────────────────────────────────── */

    /**
     * v0.87.0 — دکمهٔ یکتای «ذخیره»: همانِ «ثبت برای بررسی» قدیم. ترتیب:
     *   ۱) گاردها (نشست/قابلیت/فقط‌خواندنی/قفلِ کد ملی)
     *   ۲) ولویدیشنِ فرمت‌ها
     *   ۳) کامل‌بودنِ مواردِ اجباری — ناقص یعنی هیچ چیزی ذخیره نمی‌شود
     *      (و هیچ استعلامِ هزینه‌داری هم زده نمی‌شود)
     *   ۴) استعلام شاهکار کد ملی ↔ موبایل — هر پاسخی جز «تطبیق» مانعِ
     *      ذخیره است (v0.88.0: «در صورت اشتباه بودن و یکسان نبودن شماره با
     *      کدملی، یا این که خطای اعتبارسنجی بده از طرف پرووایدر استعلام،
     *      اطلاعات شخصی ذخیره میشه و مرحله تکمیل اطلاعات از بین میره» —
     *      ناتوانیِ سرویس هم دیگر اجازهٔ ذخیره نمی‌گیرد)
     *   ۵) نوشتن + ارسال برای بررسی + اعلان به مدیر
     */
    public function save(): void
    {
        $seller = auth('seller')->user();

        if (! $seller || ! SellerIdentity::enabled()) {
            return;
        }

        if (! $this->verification->isEditable()) {
            // فقط ردیفِ تأییدشده فقط‌خواندنی است (v0.87.0: نوبتِ بررسی هم
            // قابل ویرایش است تا فروشنده پیش از تأیید، اطلاعات را به‌روز نگه دارد)
            $this->dispatch('panel-toast', type: 'warning',
                message: 'مدارک شما تأیید شده است؛ برای تغییر با پشتیبانی تماس بگیرید.');

            return;
        }

        // v0.86.0 — قفلِ بک‌اند: کدِ تأییدشده با استعلام قابل تغییر نیست، حتی
        // اگر disabled با DevTools حذف شود — دستکاریِ آشکار با خطای صادق رد
        // می‌شود و هر ورودی دیگری با مقدارِ ذخیره‌شده جایگزین می‌شود.
        if ($this->verification->isNationalCodeLocked()) {
            $incoming = SellerIdentity::normalizeNationalCode($this->nationalCode);

            if ($incoming !== null && $incoming !== (string) $this->verification->national_code) {
                $message = 'کد ملی شما با استعلام شاهکار تأیید شده و قابل تغییر نیست — برای تغییر، از پشتیبانی تیکت ارسال کنید.';

                $this->addError('nationalCode', $message);
                $this->dispatch('panel-toast', type: 'error', message: $message);

                return;
            }

            $this->nationalCode = (string) $this->verification->national_code;
        }

        $this->applyBirthDateGuard();

        $this->validateWithToast(fn () => $this->validate($this->rules(), $this->messages()));

        // v0.87.0 — «وقتی فیلد های اجباری تکمیل نشده، ذخیره نشه» — گاردِ
        // کامل‌بودن از روی وضعیتِ فرم (نه ردیفِ دیتابیس): ناقص یعنی هیچ
        // چیزی نوشته نمی‌شود و استعلامِ هزینه‌دار هم زده نمی‌شود.
        $missing = $this->formMissingRequired();

        if ($missing !== []) {
            $this->dispatch('panel-toast', type: 'error',
                message: 'ذخیره انجام نشد — این موارد اجباری هنوز کامل نشده‌اند: '.implode('، ', $missing).'.');

            return;
        }

        $verification = $this->verification;

        $birthDate = $this->resolvedBirthDate();

        // v0.86.0 — استعلام شاهکار: کد ملیِ سالم و قفل‌نشده با شمارهٔ موبایلِ
        // فروشنده تطبیق داده می‌شود (هر استعلام هزینه دارد؛ فقط همین‌جا و فقط
        // وقتی هنوز تأیید نشده صدا می‌شود — پس از تأیید، کد قفل است و دیگر
        // استعلامی در کار نیست).
        // v0.88.0 — قاعدهٔ صاحب سایت: وقتی استعلام فعال است، فقط «تطبیق»
        // اجازهٔ ذخیره می‌دهد؛ ناهمخوانی یا خطای سرویس‌دهنده یا قطعیِ اتصال
        // یعنی هیچ چیزی ذخیره نمی‌شود — تا «اطلاعات شخصی» ناقص نمانَد و
        // گامِ «تکمیل اطلاعات» چک‌لیست اشتباهی از بین نرود.
        $inquiryMatched = false;
        $code = $this->normalizedNationalCode();

        if ($code !== null
            && ! $verification->isNationalCodeLocked()
            && IdentityInquiry::active()
            && $seller->phone) {
            $result = IdentityInquiry::match($code, (string) $seller->phone);

            if ($result['ok'] && $result['matched'] === true) {
                $inquiryMatched = true;
            } elseif ($result['ok'] && $result['matched'] === false) {
                // پاسخِ قطعیِ «نمی‌خواند» — هیچ چیزی ذخیره نمی‌شود تا فروشنده
                // کد را اصلاح کند؛ نتیجهٔ هزینه‌شده بی‌صدا دور ریخته نمی‌شود.
                $message = 'استعلام شاهکار: شمارهٔ موبایل شما ('.SellerIdentity::normalizeMobile((string) $seller->phone)
                    .') به نام این کد ملی ثبت نشده است — کد ملی را اصلاح کنید؛ اگر شمارهٔ موبایل به نام شما نیست، از پشتیبانی تیکت ارسال کنید.';

                $this->addError('nationalCode', $message);
                $this->dispatch('panel-toast', type: 'error', message: $message);

                return;
            } else {
                // ناتوانیِ سرویس‌دهنده (قطعیِ اتصال/کلیدِ نامعتبر/پاسخِ نامفهوم) —
                // v0.88.0: ذخیره انجام نمی‌شود و ردیف دست‌نخورده می‌ماند تا
                // فروشنده بعد از رفعِ مشکل سرویس، دوباره «ذخیره» را بزند.
                $message = 'استعلام شاهکار انجام نشد — '.$result['message'].' هیچ چیزی ذخیره نشد؛ پس از رفع مشکل سرویس، دوباره «ذخیره اطلاعات» را بزنید.';

                $this->addError('nationalCode', $message);
                $this->dispatch('panel-toast', type: 'error', message: $message);

                return;
            }
        }

        $verification->update([
            'first_name' => trim($this->firstName) !== '' ? trim($this->firstName) : null,
            'last_name' => trim($this->lastName) !== '' ? trim($this->lastName) : null,
            'national_code' => $code,
            'birth_date' => $birthDate,
        ]);

        if ($inquiryMatched) {
            // قفلِ دائمیِ کد ملی — فقط مدیر (بعد از تیکت) می‌تواند بازش کند
            $verification->forceFill([
                'national_code_verified_at' => now(),
                'national_code_verified_mobile' => SellerIdentity::normalizeMobile((string) $seller->phone),
            ])->save();
        }

        $this->syncDocumentAnswers($verification);

        // دکمهٔ «ذخیره»ی یکتا — وضعیت‌گذاری:
        //   پیش‌نویس/ردشده → نوبتِ بررسی + اعلانِ مدیر (ارسال برای بررسی)
        //   نوبتِ بررسی → فقط به‌روزرسانیِ همان ردیف (بدون اعلانِ تکراری)
        $wasInQueue = $verification->status === SellerVerification::STATUS_PENDING;

        if (! $wasInQueue) {
            $verification->forceFill([
                'status' => SellerVerification::STATUS_PENDING,
                'admin_note' => null,
                'reviewed_at' => null,
            ])->save();

            AdminNotifier::notify(
                'seller.verification',
                'مدارک احراز هویت ارسال شد 🛡️ '.($seller->full_name ?: '@'.$seller->instagram_username),
                'برای تأیید یا رد، صفحهٔ فروشنده را باز کنید.',
                route('admin.users.sellers.show', ['seller' => $seller->id]),
                'shield-check',
                $seller,
            );
        }

        SellerIdentity::flushOnboarding($seller->id);

        $this->dispatch('panel-toast', type: 'success', message: $inquiryMatched
            ? 'اطلاعات شخصی ذخیره شد و کد ملی با استعلام شاهکار تأیید شد — کد ملی شما قفل شد. 🔒'
            : 'اطلاعات شخصی ذخیره و برای بررسی ثبت شد؛ نتیجه به‌صورت اعلان اطلاع داده می‌شود.');
    }

    /**
     * v0.87.0 — گاردِ کامل‌بودن از روی وضعیتِ فرم: نام‌ها از ورودی، کد ملی
     * از ورودیِ نرمال‌شده، تاریخ تولد از سه انتخاب، مدارک متنی از پاسخِ
     * تایپ‌شده و مدارک تصویری از آپلودِ تازه یا فایلِ ثبت‌شدهٔ قبلی (که
     * با آپلودِ تازه جایگزین می‌شود). این فهرست هم پیامِ خطاست و هم
     * سدِ جلوی هر نوشتن و هر استعلامِ هزینه‌دار.
     *
     * @return array<string> لیبل‌های فارسی هنوز ناقص
     */
    private function formMissingRequired(): array
    {
        $missing = [];
        $required = SellerIdentity::personalRequired();

        if ($required['first_name'] && trim($this->firstName) === '') {
            $missing[] = 'نام';
        }

        if ($required['last_name'] && trim($this->lastName) === '') {
            $missing[] = 'نام خانوادگی';
        }

        if ($required['national_code']) {
            $code = $this->normalizedNationalCode();

            if ($code === null || ! SellerIdentity::isValidNationalCode($code)) {
                $missing[] = 'کد ملی';
            }
        }

        if ($required['birth_date'] && $this->resolvedBirthDate() === null) {
            $missing[] = 'تاریخ تولد';
        }

        foreach (SellerIdentity::documentFields(onlyActive: true) as $field) {
            if (! $field['required']) {
                continue;
            }

            if ($field['type'] === 'image') {
                $answer = SellerIdentity::answerFor($this->verification, $field['id']);

                $hasOld = $answer !== null && SellerIdentity::answerPresent($answer);

                if (! $hasOld && ($this->docFiles[$field['id']] ?? null) === null) {
                    $missing[] = $field['label'];
                }

                continue;
            }

            $raw = SellerIdentity::normalizeValueFor($field['type'], $this->docValues[$field['id']] ?? '');

            if ($raw === '') {
                $missing[] = $field['label'];
            }
        }

        return $missing;
    }

    /* ── validation ───────────────────────────────────────────────── */

    protected function rules(): array
    {
        $rules = [
            'firstName' => ['nullable', 'string', 'max:80'],
            'lastName' => ['nullable', 'string', 'max:80'],
            'nationalCode' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $normalized = SellerIdentity::normalizeNationalCode((string) $value);

                    if ($normalized === null) {
                        $fail('کد ملی باید ۱۰ رقم باشد.');

                        return;
                    }

                    // v0.86.0 — قفلِ بک‌اند: کدِ تأییدشده با استعلام قابل تغییر
                    // نیست، حتی اگر disabled با DevTools حذف شود (save() مقدارِ
                    // ذخیره‌شده را هم مجدداً می‌نویسد؛ این closure پیامِ صادق می‌دهد)
                    $locked = $this->verification->isNationalCodeLocked();

                    if ($locked
                        && $normalized !== (string) $this->verification->national_code) {
                        $fail('کد ملی شما با استعلام شاهکار تأیید شده و قابل تغییر نیست — برای تغییر، از پشتیبانی تیکت ارسال کنید.');

                        return;
                    }

                    if ($locked) {
                        return; // همان کدِ قبلی — یکتایی به‌هرحال حفظ است
                    }

                    if (! SellerIdentity::isValidNationalCode($normalized)) {
                        $fail('کد ملی واردشده معتبر نیست — لطفاً صحت آن را بررسی کنید.');

                        return;
                    }

                    // کد ملی هر فروشنده یکتاست (خودِ فروشنده مستثنا)
                    $taken = SellerVerification::query()
                        ->where('national_code', $normalized)
                        ->where('seller_id', '!=', auth('seller')->id())
                        ->exists();

                    if ($taken) {
                        $fail('این کد ملی قبلاً برای فروشندهٔ دیگری ثبت شده است.');
                    }
                },
            ],
        ];

        // تاریخ تولد: یا هر سه انتخاب خالی، یا هر سه پر و تاریخ معتبر.
        // قاعده روی یک قلابِ after() سوار می‌شود — چون rule تکیِ nullable
        // برای فیلدِ خالی اصلاً اجرا نمی‌شد و «سال بدون ماه» بی‌صدا رد می‌شد.
        $rules['birthYear'] = ['nullable', 'string'];
        $rules['birthMonth'] = ['nullable', 'string'];
        $rules['birthDay'] = ['nullable', 'string'];

        // فیلدهای مدارکِ فعال — فرمتِ هر پاسخ طبق تایپش (v0.85.0: موبایل/ایمیل/
        // لینک/متن بلند هم تایپ داریم و بر اساس تایپ در همین‌جا اعتبارسنجی می‌شود)
        foreach ($this->documentFields as $field) {
            if ($field['type'] === 'image') {
                $rules['docFiles.'.$field['id']] = [
                    'nullable',
                    'file',
                    'mimes:png,jpg,jpeg,webp,pdf',
                    'max:4096',
                ];
            } else {
                $rules['docValues.'.$field['id']] = SellerIdentity::valueRulesFor($field['type'], $field['label']);
            }
        }

        return $rules;
    }

    protected function messages(): array
    {
        $messages = [
            'firstName.max' => 'نام حداکثر ۸۰ کاراکتر است.',
            'lastName.max' => 'نام خانوادگی حداکثر ۸۰ کاراکتر است.',
            'docFiles.max' => 'حجم فایل حداکثر ۴ مگابایت است.',
            'docFiles.mimes' => 'فایل مدرک باید تصویر (JPG/PNG/WebP) یا PDF باشد.',
        ];

        foreach ($this->documentFields as $field) {
            if ($field['type'] === 'image') {
                continue;
            }

            foreach (SellerIdentity::valueMessagesFor($field['type'], $field['label']) as $ruleKey => $message) {
                $messages['docValues.'.$field['id'].'.'.$ruleKey] = $message;
            }
        }

        return $messages;
    }

    /**
     * تولدِ نیمه‌کاره یا نامعتبر باید حتی وقتی خودِ فیلد خالی است هم خطا
     * بدهد — rule تکیِ nullable برای فیلدِ خالی اجرا نمی‌شود؛ پس با قلابِ
     * withValidatorِ لایووایر (قبل از validate) به after() ولویدیتور می‌نشیند.
     */
    private function applyBirthDateGuard(): void
    {
        $this->withValidator(function ($validator): void {
            // قلابِ رسمی after() — خطای آن در جریانِ validate حفظ می‌شود
            // (errors()->add() مستقیم پیش از validate، دوباره‌ساخته می‌شود)
            $validator->after(function ($v): void {
                // هیچی انتخاب نشده → اوکی (اختیاری)؛ چیزی انتخاب شده ولی تاریخِ
                // معتبر درنمی‌آید (نیمه‌کاره یا روزِ ناموجود در ماه) → خطا
                if ($this->hasAnyBirthPart() && $this->resolvedBirthDate() === null) {
                    $v->errors()->add('birthDay', 'تاریخ تولد را کامل و معتبر انتخاب کنید (یا همه را خالی بگذارید).');
                }
            });
        });
    }

    /* ── internals ────────────────────────────────────────────────── */

    /** Has the seller picked ANY part of the birth date? */
    private function hasAnyBirthPart(): bool
    {
        return $this->birthYear !== '' || $this->birthMonth !== '' || $this->birthDay !== '';
    }

    /** Jalali select → Carbon (Gregorian); null when nothing picked OR invalid. */
    private function resolvedBirthDate(): ?Carbon
    {
        if (! $this->hasAnyBirthPart()) {
            return null;
        }

        $jy = (int) Fmt::toLatin($this->birthYear);
        $jm = (int) Fmt::toLatin($this->birthMonth);
        $jd = (int) Fmt::toLatin($this->birthDay);

        if ($jy < 1300 || $jm < 1 || $jm > 12 || $jd < 1) {
            return null;
        }

        // اعتبارسنجی واقعی: تبدیل رفت‌وبرگشت — روزِ ناموجود در ماه، جایی نمی‌رود
        [$gy, $gm, $gd] = JDate::toGregorian($jy, $jm, $jd);

        try {
            $carbon = Carbon::create($gy, $gm, $gd, 0, 0, 0);
        } catch (\Throwable) {
            return null;
        }

        [$rjy, $rjm, $rjd] = JDate::toJalali((int) $carbon->format('Y'), (int) $carbon->format('n'), (int) $carbon->format('j'));

        return ($rjy === $jy && $rjm === $jm && $rjd === $jd) ? $carbon : null;
    }

    /** 10-digit latin national code, or null (empty/invalid stays null — the closure reports why). */
    private function normalizedNationalCode(): ?string
    {
        return SellerIdentity::normalizeNationalCode($this->nationalCode);
    }

    /**
     * Persist the document answers of the ACTIVE fields: text-family types
     * into value (normalized per type — latin digits for number, canonical
     * 0-mobile, trimmed email/url), image uploads onto the private disk
     * (old file replaced and deleted). label/type are snapshotted from the
     * CURRENT admin config.
     */
    private function syncDocumentAnswers(SellerVerification $verification): void
    {
        $disk = Storage::disk('local');
        $directory = 'seller-documents/'.$verification->seller_id;

        foreach (SellerIdentity::documentFields(onlyActive: true) as $field) {
            $answer = SellerVerificationFile::query()->firstOrNew([
                'seller_verification_id' => $verification->id,
                'field_id' => $field['id'],
            ]);

            if ($field['type'] === 'image') {
                $upload = $this->docFiles[$field['id']] ?? null;

                if (! $upload) {
                    continue; // فایل تازه‌ای نیامده — پاسخِ قبلی دست‌نخورده می‌ماند
                }

                $oldPath = $answer->file_path;

                $answer->fill([
                    'label' => $field['label'],
                    'type' => $field['type'],
                    'file_path' => $upload->store($directory, 'local'),
                    'value' => null,
                ])->save();

                if ($oldPath && $oldPath !== $answer->file_path) {
                    $disk->delete($oldPath);
                }

                continue;
            }

            // انواعِ متنی (متن/متن بلند/عدد/موبایل/ایمیل/لینک) — خالی شدن فیلد،
            // پاسخ قبلی را هم پاک می‌کند تا کامل‌بودن از حقیقت بخواند
            $raw = SellerIdentity::normalizeValueFor($field['type'], $this->docValues[$field['id']] ?? '');

            if ($raw === '') {
                if ($answer->exists) {
                    $answer->delete(); // ردیف بی‌مقدار نباشد
                }

                continue;
            }

            $answer->fill([
                'label' => $field['label'],
                'type' => $field['type'],
                'value' => mb_substr($raw, 0, SellerIdentity::valueCapFor($field['type'])),
            ])->save();
        }
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller || ! SellerIdentity::enabled()) {
            $this->redirect(route($seller ? 'seller.profile' : 'seller.login'), navigate: true);

            return view('livewire.partials.seller-page-skeleton');
        }

        return view('livewire.seller.identity-page', [
            'verification' => $this->verification,
            'personalRequired' => $this->personalRequired,
            'documentFields' => $this->documentFields,
            'missing' => $this->missing,
            'progress' => $this->progress,
            'birthYears' => $this->birthYears,
            'nationalCodeLocked' => $this->nationalCodeLocked,
            'verifiedMobile' => $this->verifiedMobile,
            'inquiryActive' => $this->inquiryActive,
        ])->title('اطلاعات شخصی');
    }
}
