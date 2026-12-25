<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Setting;
use App\Models\TermSection;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin — «مدیریت قوانین» (v0.56.0). The owner asked for FULL control
 * over the /terms page («صفحهٔ قوانین میخوام از طریق پنل مدیریت کامل
 * کنتلر شود تا بتوانم هر بخش را خودم میخواهم ویرایش کنم»): every section
 * of the legal document is a DB row now — edit title/icon/lead/body,
 * reorder, hide, add or delete sections. Deleting a seeded section is
 * allowed but warns (anchors are public deep-links).
 *
 * Body format (line-based textarea, same convention as the seeder):
 *   • non-empty line          → numbered paragraph (inline <b> allowed)
 *   • line starting with "- " → dashed sub-item of the previous paragraph
 *
 * The §17 contact cards ride the landing footer settings (already
 * editable from تنظیمات صفحهٔ اصلی); the three owner-only fields are
 * settings terms.owner_* — editable right here.
 */
#[Layout('layouts.admin-slot')]
#[Title('مدیریت قوانین')]
class TermsManager extends Component
{
    use GuardsPermissions;
    use NotifiesOnValidation;

    protected static string $permission = 'admin.terms';

    /* ── modal state ── */
    public bool $modalOpen = false;

    /** null = create, int = editing id */
    public ?int $editingId = null;

    public string $slug = '';

    public string $icon = 'file-text';

    public string $title = '';

    public string $lead = '';

    public string $body = '';

    public bool $isActive = true;

    /* ── owner-only fields (§17 amber block) ── */
    public string $ownerName = '';

    public string $ownerNationalId = '';

    public string $ownerAddress = '';

    public function mount(): void
    {
        $this->ownerName = (string) Setting::get('terms.owner_name', '');
        $this->ownerNationalId = (string) Setting::get('terms.owner_national_id', '');
        $this->ownerAddress = (string) Setting::get('terms.owner_address', '');
    }

    public function getSectionsProperty(): Collection
    {
        return TermSection::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /* ─────────────── modal lifecycle ─────────────── */

    public function openCreate(): void
    {
        $this->resetErrorBag();
        $this->modalOpen = true;
        $this->editingId = null;
        $this->slug = '';
        $this->icon = 'file-text';
        $this->title = '';
        $this->lead = '';
        $this->body = '';
        $this->isActive = true;
    }

    public function openEdit(int $id): void
    {
        $section = TermSection::query()->find($id);

        if (! $section) {
            return;
        }

        $this->resetErrorBag();
        $this->editingId = $section->id;
        $this->slug = $section->slug;
        $this->icon = $section->icon;
        $this->title = $section->title;
        $this->lead = (string) $section->lead;
        $this->body = $section->body;
        $this->isActive = $section->is_active;
        $this->modalOpen = true;
    }

    public function closeModal(): void
    {
        $this->skipRender();
        $this->modalOpen = false;
        $this->editingId = null;
    }

    /* ─────────────── persistence ─────────────── */

    public function save(): void
    {
        $this->validateWithToast(fn () => $this->validate([
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => $this->editingId ? ['nullable'] : ['required', 'string', 'max:64', 'regex:/^[a-z0-9-]+$/'],
            'icon' => ['required', 'string', 'max:32'],
            'lead' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:60000'],
            'isActive' => ['boolean'],
        ], [
            'title.required' => 'عنوان بخش را وارد کنید.',
            'slug.required' => 'شناسهٔ انکر (لینک مستقیم) لازم است.',
            'slug.regex' => 'شناسهٔ انکر فقط حروف انگلیسی کوچک، عدد و خط تیره.',
            'body.required' => 'متن بخش را وارد کنید.',
        ]));

        if ($this->editingId) {
            $section = TermSection::query()->find($this->editingId);

            if ($section) {
                $section->fill([
                    'icon' => trim($this->icon),
                    'title' => trim($this->title),
                    'lead' => trim($this->lead) ?: null,
                    'body' => $this->body,
                    'is_active' => $this->isActive,
                ])->save();
            }
        } else {
            $slug = trim($this->slug);

            if (TermSection::query()->where('slug', $slug)->exists()) {
                $this->addError('slug', 'این شناسهٔ انکر قبلاً استفاده شده است.');

                return;
            }

            TermSection::query()->create([
                'slug' => $slug,
                'icon' => trim($this->icon),
                'title' => trim($this->title),
                'lead' => trim($this->lead) ?: null,
                'body' => $this->body,
                'sort_order' => (int) TermSection::query()->max('sort_order') + 1,
                'is_active' => $this->isActive,
            ]);
        }

        $wasEditing = $this->editingId !== null;
        $this->closeModal();
        $this->dispatch('panel-toast', message: $wasEditing ? 'بخش قوانین به‌روزرسانی شد.' : 'بخش جدید اضافه شد.');
    }

    public function toggleActive(int $id): void
    {
        $section = TermSection::query()->find($id);

        if ($section) {
            $section->update(['is_active' => ! $section->is_active]);
        }
    }

    public function moveUp(int $id): void
    {
        $this->swapOrder($id, -1);
    }

    public function moveDown(int $id): void
    {
        $this->swapOrder($id, +1);
    }

    private function swapOrder(int $id, int $dir): void
    {
        $sections = $this->sections->values();
        $index = $sections->search(fn ($s) => $s->id === $id);

        if ($index === false || $index + $dir < 0 || $index + $dir >= $sections->count()) {
            return;
        }

        $a = $sections[$index];
        $b = $sections[$index + $dir];

        [$a->sort_order, $b->sort_order] = [$b->sort_order, $a->sort_order];
        $a->save();
        $b->save();
    }

    public function deleteSection(int $id): void
    {
        TermSection::query()->find($id)?->delete();
        $this->dispatch('panel-toast', message: 'بخش حذف شد. اگر لینک مستقیمش جایی استفاده می‌شد، دیگر کار نمی‌کند.');
    }

    public function saveOwner(): void
    {
        $this->validateWithToast(fn () => $this->validate([
            'ownerName' => ['nullable', 'string', 'max:120'],
            'ownerNationalId' => ['nullable', 'string', 'max:60'],
            'ownerAddress' => ['nullable', 'string', 'max:400'],
        ]));

        Setting::setMany([
            'terms.owner_name' => trim($this->ownerName),
            'terms.owner_national_id' => trim($this->ownerNationalId),
            'terms.owner_address' => trim($this->ownerAddress),
        ]);

        $this->dispatch('panel-toast', message: 'اطلاعات مالک در بخش ۱۷ قوانین به‌روزرسانی شد.');
    }

    public function render()
    {
        return view('livewire.admin.terms-manager', [
            'sections' => $this->sections,
        ])->title('مدیریت قوانین');
    }
}
