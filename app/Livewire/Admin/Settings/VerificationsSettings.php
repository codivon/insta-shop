<?php

namespace App\Livewire\Admin\Settings;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Verification;
use App\Support\ActivityLogger;
use App\Support\ImagePayload;
use App\Support\TrustBadges;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Admin — «مجوزها» (Verifications & trust badges): a list of entries the
 * admin adds for ownership verifications and trust badges:
 *
 *  - type=image → badge picture (direct upload OR external address) plus an
 *    optional certificate link;
 *  - type=html  → raw HTML/script snippet (e.g. enamad script, third-party
 *    widget).
 *
 *  BOTH types render in the SAME dedicated spot: the public footer of the
 *  main pages (storefront + landing) via partials/trust-badges — no manual
 *  placement choice anymore (v0.34.0: the «محل قرارگیری کد» select was
 *  removed per client request).
 *
 * One «افزودن مجوز جدید» button opens the modal; each type reveals its own
 * fields. Active entries are rendered by partials/trust-badges (footer).
 */
#[Layout('layouts.admin-slot')]
#[Title('مجوزها')]
class VerificationsSettings extends Component
{
    use GuardsPermissions;
    use NotifiesOnValidation;
    use WithFileUploads;

    protected static string $permission = 'admin.settings.verifications';

    /** modal state: null = closed */
    public ?int $editingId = null;

    public bool $showModal = false;

    /* ── entry form ── */
    public string $title = '';

    public string $type = 'image';

    /** image source mode: upload | url */
    public string $source = 'upload';

    public $image; // Livewire temporary upload

    public string $imageUrl = '';

    public string $link = '';

    public string $code = '';

    public bool $isActive = true;

    public int $sort = 0;

    public function mount(): void
    {
        // list is rendered from the DB directly
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'min:2', 'max:120'],
            'type' => ['required', 'in:image,html'],
            'source' => ['required', 'in:upload,url'],
            'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048', ImagePayload::rule()],
            'imageUrl' => ['nullable', 'url', 'max:500'],
            'link' => ['nullable', 'url', 'max:500'],
            'code' => ['nullable', 'string', 'max:10000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    protected $messages = [
        'title.required' => 'نام مجوز را وارد کنید.',
        'imageUrl.url' => 'آدرس تصویر باید یک لینک معتبر باشد (با https شروع شود).',
        'link.url' => 'لینک مجوز باید یک آدرس معتبر باشد.',
        'image.image' => 'فایل انتخابی باید تصویر باشد.',
        'image.max' => 'حجم تصویر حداکثر ۲ مگابایت است.',
    ];

    public function updatedImage(): void
    {
        $this->validateOnly('image');
    }

    public function updatedType(): void
    {
        // switching type mid-form keeps the shared fields sane
    }

    /** «افزودن مجوز جدید» */
    public function create(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $entry = Verification::query()->findOrFail($id);

        $this->editingId = $entry->id;
        $this->title = $entry->title;
        $this->type = $entry->type;
        $this->source = $entry->image_path ? 'upload' : 'url';
        $this->imageUrl = (string) $entry->image_url;
        $this->link = (string) $entry->link;
        $this->code = (string) $entry->code;
        $this->isActive = $entry->is_active;
        $this->sort = $entry->sort;
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validateWithToast(fn () => $this->validate());

        $isNew = $this->editingId === null;

        $payload = [
            'title' => $this->title,
            'type' => $this->type,
            'link' => trim($this->link) ?: null,
            'position' => 'footer',
            'is_active' => $this->isActive,
            'sort' => $this->sort,
            'image_path' => null,
            'image_url' => null,
            'code' => null,
        ];

        if ($this->type === 'image') {
            if ($this->image) {
                $payload['image_path'] = $this->image->store('verifications', 'public');
            } elseif ($this->editingId !== null) {
                // keep the existing upload when editing without a new file
                $existing = Verification::query()->find($this->editingId);

                $payload['image_path'] = $this->source === 'upload' ? $existing?->image_path : null;
            }

            $payload['image_url'] = $this->source === 'url' ? (trim($this->imageUrl) ?: null) : null;

            if (empty($payload['image_path']) && empty($payload['image_url'])) {
                // v0.34.1 — report the error on the field the admin actually
                // sees in the CURRENT source mode: the old code always keyed
                // it to «image», which renders only in upload mode → switching
                // to URL mode and saving with an empty address silently did
                // nothing (the reported «مجوز در فوتر نمایش داده نمی‌شود»).
                $this->addError(
                    $this->source === 'url' ? 'imageUrl' : 'image',
                    $this->source === 'url'
                        ? 'آدرس تصویر را وارد کنید (یا «آپلود مستقیم» را انتخاب کنید).'
                        : 'یک تصویر آپلود کنید یا «آدرس تصویر» را انتخاب و آدرس را وارد کنید.'
                );

                return;
            }
        } else {
            $payload['code'] = $this->code;

            if (trim((string) $payload['code']) === '') {
                $this->addError('code', 'کد HTML را وارد کنید.');

                return;
            }
        }

        $entry = $isNew
            ? Verification::query()->create($payload)
            : tap(Verification::query()->findOrFail($this->editingId))->update($payload);

        TrustBadges::forget(); // FIX A8: the public footer re-reads it at once

        // remove a replaced upload
        if ($isNew === false && $entry->wasChanged('image_path')) {
            $old = $entry->getOriginal('image_path');

            if ($old && $old !== $entry->image_path) {
                Storage::disk('public')->delete($old);
            }
        }

        ActivityLogger::log(
            'settings.updated',
            ($isNew ? 'مجوز جدید «' : 'مجوز «').$this->title.'» '.($isNew ? 'ایجاد' : 'ویرایش').' شد',
            after: ['id' => $entry->id, 'type' => $entry->type, 'active' => $entry->is_active],
        );

        $this->showModal = false;
        $this->resetForm();

        $this->dispatch('panel-toast', type: 'success', message: $isNew ? 'مجوز جدید اضافه شد.' : 'مجوز ویرایش شد.');
    }

    public function toggle(int $id): void
    {
        $entry = Verification::query()->findOrFail($id);
        $entry->update(['is_active' => ! $entry->is_active]);

        TrustBadges::forget(); // FIX A8: activation state is cached forever

        $this->dispatch('panel-toast', type: 'success', message: $entry->is_active ? 'مجوز فعال شد.' : 'مجوز غیرفعال شد.');
    }

    public function delete(int $id): void
    {
        $entry = Verification::query()->findOrFail($id);

        if ($entry->image_path) {
            Storage::disk('public')->delete($entry->image_path);
        }

        ActivityLogger::log('settings.updated', 'مجوز «'.$entry->title.'» حذف شد', before: ['id' => $entry->id]);

        $entry->delete();

        TrustBadges::forget(); // FIX A8: the public footer re-reads it at once

        $this->dispatch('panel-toast', type: 'success', message: 'مجوز حذف شد.');
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->title = '';
        $this->type = 'image';
        $this->source = 'upload';
        $this->image = null;
        $this->imageUrl = '';
        $this->link = '';
        $this->code = '';
        $this->isActive = true;
        $this->sort = 0;
    }

    public function render()
    {
        return view('livewire.admin.settings.verifications-settings', [
            'entries' => Verification::query()->orderBy('sort')->orderBy('id')->get(),
        ])
            ->title('مجوزها')
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — تنظیمات — مجوزها']);
    }
}
