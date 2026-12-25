<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Faq;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin — «مدیریت سوالات متداول» (v0.56.0). The owner asked for full
 * control («این امکان هم بزا در مدیریت که بتونم اضافه یا ویرایش یا حذف
 * کنم»): add/edit/delete FAQ rows, reorder them, toggle active/featured.
 *
 * is_featured rows feed the homepage teaser section (up to 8, deep-link
 * «مشاهدهٔ همهٔ سوالات» → /faq); every active row shows on the full /faq
 * page. Deleting is allowed with a wire:confirm guard.
 */
#[Layout('layouts.admin-slot')]
#[Title('مدیریت سوالات متداول')]
class FaqManager extends Component
{
    use GuardsPermissions;
    use NotifiesOnValidation;

    protected static string $permission = 'admin.faqs';

    public string $search = '';

    /* ── modal state ── */
    public bool $modalOpen = false;

    /** null = create, int = editing id */
    public ?int $editingId = null;

    public string $question = '';

    public string $answer = '';

    public bool $isActive = true;

    public bool $isFeatured = true;

    public function updatedSearch(): void
    {
        // live search re-renders the list; nothing else to reset
    }

    public function getFaqsProperty(): Collection
    {
        return Faq::query()
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($w) => $w->where('question', 'like', $term)->orWhere('answer', 'like', $term));
            })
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
        $this->question = '';
        $this->answer = '';
        $this->isActive = true;
        $this->isFeatured = true;
    }

    public function openEdit(int $id): void
    {
        $faq = Faq::query()->find($id);

        if (! $faq) {
            return;
        }

        $this->resetErrorBag();
        $this->editingId = $faq->id;
        $this->question = $faq->question;
        $this->answer = $faq->answer;
        $this->isActive = $faq->is_active;
        $this->isFeatured = $faq->is_featured;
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
            'question' => ['required', 'string', 'min:3', 'max:500'],
            'answer' => ['required', 'string', 'min:3', 'max:5000'],
            'isActive' => ['boolean'],
            'isFeatured' => ['boolean'],
        ], [
            'question.required' => 'متن سوال را وارد کنید.',
            'answer.required' => 'پاسخ سوال را وارد کنید.',
        ]));

        $wasEditing = $this->editingId !== null;

        if ($wasEditing) {
            $faq = Faq::query()->find($this->editingId);

            if ($faq) {
                $faq->fill([
                    'question' => trim($this->question),
                    'answer' => trim($this->answer),
                    'is_active' => $this->isActive,
                    'is_featured' => $this->isFeatured,
                ])->save();
            }
        } else {
            Faq::query()->create([
                'question' => trim($this->question),
                'answer' => trim($this->answer),
                'sort_order' => (int) Faq::query()->max('sort_order') + 1,
                'is_active' => $this->isActive,
                'is_featured' => $this->isFeatured,
            ]);
        }

        $this->closeModal();
        $this->dispatch('panel-toast', message: $wasEditing ? 'سوال به‌روزرسانی شد.' : 'سوال جدید اضافه شد.');
    }

    public function toggleActive(int $id): void
    {
        $faq = Faq::query()->find($id);

        if ($faq) {
            $faq->update(['is_active' => ! $faq->is_active]);
        }
    }

    public function toggleFeatured(int $id): void
    {
        $faq = Faq::query()->find($id);

        if ($faq) {
            $faq->update(['is_featured' => ! $faq->is_featured]);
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
        $faqs = $this->faqs->values();
        $index = $faqs->search(fn ($f) => $f->id === $id);

        if ($index === false || $index + $dir < 0 || $index + $dir >= $faqs->count()) {
            return;
        }

        $a = $faqs[$index];
        $b = $faqs[$index + $dir];

        [$a->sort_order, $b->sort_order] = [$b->sort_order, $a->sort_order];
        $a->save();
        $b->save();
    }

    public function deleteFaq(int $id): void
    {
        Faq::query()->find($id)?->delete();
        $this->dispatch('panel-toast', message: 'سوال حذف شد.');
    }

    public function render()
    {
        return view('livewire.admin.faq-manager', [
            'faqs' => $this->faqs,
        ])->title('مدیریت سوالات متداول');
    }
}
