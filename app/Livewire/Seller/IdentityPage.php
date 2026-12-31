<?php

namespace App\Livewire\Seller;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\SellerVerification;
use App\Models\SellerVerificationFile;
use App\Support\AdminNotifier;
use App\Support\Fmt;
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
 * Lifecycle: draft (تکمیل نشده) → submit «برای بررسی» → pending → the
 * admin approves / rejects (with a note) from the seller-detail page.
 * approved/pending rows are READ-ONLY for the seller; a rejected row is
 * editable again and shows the admin's note.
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

    public function getBirthYearsProperty(): array
    {
        $out = [];

        for ($y = JDate::currentJalaliYear(); $y >= 1300; $y--) {
            $out[(string) $y] = (string) $y;
        }

        return $out;
    }

    /* ── actions ──────────────────────────────────────────────────── */

    /** ذخیرهٔ پیش‌نویس — هرچه پر شده ذخیره می‌شود؛ کامل‌بودن لازم نیست. */
    public function save(): void
    {
        $seller = auth('seller')->user();

        if (! $seller || ! SellerIdentity::enabled()) {
            return;
        }

        if (! $this->verification->isEditable()) {
            // pending/approved فقط خواندنی است — هیچ چیزی تغییر نکند
            $this->dispatch('panel-toast', type: 'warning',
                message: $this->verification->status === SellerVerification::STATUS_PENDING
                    ? 'مدارک شما در انتظار بررسی است و فعلاً قابل تغییر نیست.'
                    : 'مدارک شما تأیید شده است؛ برای تغییر با پشتیبانی تماس بگیرید.');

            return;
        }

        $this->applyBirthDateGuard();

        $this->validateWithToast(fn () => $this->validate($this->rules(), $this->messages()));

        $verification = $this->verification;

        $birthDate = $this->resolvedBirthDate();

        $verification->update([
            'first_name' => trim($this->firstName) !== '' ? trim($this->firstName) : null,
            'last_name' => trim($this->lastName) !== '' ? trim($this->lastName) : null,
            'national_code' => $this->normalizedNationalCode(),
            'birth_date' => $birthDate,
        ]);

        $this->syncDocumentAnswers($verification);

        SellerIdentity::flushOnboarding($seller->id);

        $this->dispatch('panel-toast', type: 'success', message: 'اطلاعات شخصی ذخیره شد.');
    }

    /** ثبت برای بررسی — همهٔ مواردِ اجباری باید پر شده باشند. */
    public function submit(): void
    {
        $seller = auth('seller')->user();

        if (! $seller || ! SellerIdentity::enabled()) {
            return;
        }

        if (! $this->verification->isEditable()) {
            $this->dispatch('panel-toast', type: 'warning', message: 'این مدارک قبلاً ثبت شده است.');

            return;
        }

        // اول همان ولویدیشن فرمتِ ذخیره + بعد کامل‌بودن مواردِ اجباری.
        // (save() با ولویدیشنِ شکسته ValidationException می‌اندازد که لاراول
        // همان‌جا می‌گیرد — پس رسیدن به اینجا یعنی فرمت‌ها سالم‌اند.)
        $this->save();

        $verification = $this->verification->refresh();

        $missing = SellerIdentity::missingRequired($verification);

        if ($missing !== []) {
            $this->dispatch('panel-toast', type: 'error',
                message: 'برای ثبت، این موارد اجباری هنوز کامل نشده‌اند: '.implode('، ', $missing).'.');

            return;
        }

        $verification->forceFill([
            'status' => SellerVerification::STATUS_PENDING,
            'admin_note' => null,
            'reviewed_at' => null,
        ])->save();

        // پس از ثبت، صفحه فقط‌خواندنی است — مورف را تازه کنیم
        $this->dispatch('$refresh');

        AdminNotifier::notify(
            'seller.verification',
            'مدارک احراز هویت ارسال شد 🛡️ '.($seller->full_name ?: '@'.$seller->instagram_username),
            'برای تأیید یا رد، صفحهٔ فروشنده را باز کنید.',
            route('admin.users.sellers.show', ['seller' => $seller->id]),
            'shield-check',
            $seller,
        );

        SellerIdentity::flushOnboarding($seller->id);

        $this->dispatch('panel-toast', type: 'success',
            message: 'مدارک شما برای بررسی ثبت شد؛ نتیجه به‌صورت اعلان اطلاع داده می‌شود.');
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
        ])->title('اطلاعات شخصی');
    }
}
