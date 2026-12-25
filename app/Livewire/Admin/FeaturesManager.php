<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\FeatureGroup;
use App\Models\FeatureItem;
use App\Support\Fmt;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin — «مدیریت امکانات» (v0.57.0). The owner asked for FULL control
 * over the public /features catalog: «بتونیم امکانات جدید را وارد یا
 * ویرایش یا حذف کنیم یا وضعیت نمایش را تغییر دهیم».
 *
 * Two levels of CRUD (mirroring the page's own structure):
 *   • GROUPS  (icon + title + desc + active + order)
 *   • ITEMS   (title + hint + active + order, inside a group)
 *
 * is_active=false hides from the PUBLIC page only — the manager always
 * sees everything. Deleting a group cascades its items (guarded by a
 * wire:confirm). Like TermsManager/FaqManager this page never rewrites
 * the seeded rows — firstOrCreate semantics live in the migration.
 */
#[Layout('layouts.admin-slot')]
#[Title('مدیریت امکانات')]
class FeaturesManager extends Component
{
    use GuardsPermissions;
    use NotifiesOnValidation;

    protected static string $permission = 'admin.features';

    /* ── group modal state ── */
    public bool $groupModalOpen = false;

    public ?int $editingGroupId = null;

    public string $groupIcon = 'star';

    public string $groupTitle = '';

    public string $groupDesc = '';

    public bool $groupActive = true;

    /* ── item modal state ── */
    public bool $itemModalOpen = false;

    public ?int $editingItemId = null;

    public int $itemGroupId = 0;

    public string $itemTitle = '';

    public string $itemHint = '';

    public bool $itemActive = true;

    /** Suggested icon names for the group icon field (x-icon set subset). */
    public function getSuggestedIconsProperty(): array
    {
        return ['store', 'package', 'cart', 'truck', 'zap', 'chart', 'layers', 'bell', 'crown', 'shield', 'sliders', 'star', 'sparkles', 'wallet', 'users', 'info', 'settings', 'trending-up', 'image', 'clock'];
    }

    public function getGroupsProperty(): Collection
    {
        return FeatureGroup::query()
            ->with('items')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /* ─────────────── group modal ─────────────── */

    public function openGroupCreate(): void
    {
        $this->resetErrorBag();
        $this->editingGroupId = null;
        $this->groupIcon = 'star';
        $this->groupTitle = '';
        $this->groupDesc = '';
        $this->groupActive = true;
        $this->groupModalOpen = true;
    }

    public function openGroupEdit(int $id): void
    {
        $group = FeatureGroup::query()->find($id);

        if (! $group) {
            return;
        }

        $this->resetErrorBag();
        $this->editingGroupId = $group->id;
        $this->groupIcon = (string) $group->icon;
        $this->groupTitle = (string) $group->title;
        $this->groupDesc = (string) ($group->desc ?? '');
        $this->groupActive = $group->is_active;
        $this->groupModalOpen = true;
    }

    public function saveGroup(): void
    {
        $this->validateWithToast(fn () => $this->validate([
            'groupIcon' => ['required', 'string', 'max:40'],
            'groupTitle' => ['required', 'string', 'min:2', 'max:120'],
            'groupDesc' => ['nullable', 'string', 'max:300'],
            'groupActive' => ['boolean'],
        ], [
            'groupTitle.required' => 'عنوان گروه را وارد کنید.',
            'groupIcon.required' => 'آیکون گروه را وارد کنید.',
        ]));

        $wasEditing = $this->editingGroupId !== null;

        if ($wasEditing) {
            $group = FeatureGroup::query()->find($this->editingGroupId);

            if ($group) {
                $group->fill([
                    'icon' => trim($this->groupIcon),
                    'title' => trim($this->groupTitle),
                    'desc' => trim($this->groupDesc) !== '' ? trim($this->groupDesc) : null,
                    'is_active' => $this->groupActive,
                ])->save();
            }
        } else {
            FeatureGroup::query()->create([
                'icon' => trim($this->groupIcon),
                'title' => trim($this->groupTitle),
                'desc' => trim($this->groupDesc) !== '' ? trim($this->groupDesc) : null,
                'sort_order' => (int) FeatureGroup::query()->max('sort_order') + 1,
                'is_active' => $this->groupActive,
            ]);
        }

        $this->groupModalOpen = false; // NOT closeModal() — save must render the new list
        $this->editingGroupId = null;
        $this->dispatch('panel-toast', message: $wasEditing ? 'گروه به‌روزرسانی شد.' : 'گروه جدید اضافه شد.');
    }

    public function closeGroupModal(): void
    {
        $this->skipRender();
        $this->groupModalOpen = false;
        $this->editingGroupId = null;
    }

    /* ─────────────── item modal ─────────────── */

    public function openItemCreate(int $groupId): void
    {
        $this->resetErrorBag();
        $this->editingItemId = null;
        $this->itemGroupId = $groupId;
        $this->itemTitle = '';
        $this->itemHint = '';
        $this->itemActive = true;
        $this->itemModalOpen = true;
    }

    public function openItemEdit(int $id): void
    {
        $item = FeatureItem::query()->find($id);

        if (! $item) {
            return;
        }

        $this->resetErrorBag();
        $this->editingItemId = $item->id;
        $this->itemGroupId = (int) $item->feature_group_id;
        $this->itemTitle = (string) $item->title;
        $this->itemHint = (string) ($item->hint ?? '');
        $this->itemActive = $item->is_active;
        $this->itemModalOpen = true;
    }

    public function saveItem(): void
    {
        $this->validateWithToast(fn () => $this->validate([
            'itemGroupId' => ['required', 'integer', 'exists:feature_groups,id'],
            'itemTitle' => ['required', 'string', 'min:2', 'max:160'],
            'itemHint' => ['nullable', 'string', 'max:300'],
            'itemActive' => ['boolean'],
        ], [
            'itemTitle.required' => 'عنوان امکان را وارد کنید.',
            'itemGroupId.required' => 'گروه را انتخاب کنید.',
        ]));

        $wasEditing = $this->editingItemId !== null;

        if ($wasEditing) {
            $item = FeatureItem::query()->find($this->editingItemId);

            if ($item) {
                $item->fill([
                    'feature_group_id' => $this->itemGroupId,
                    'title' => trim($this->itemTitle),
                    'hint' => trim($this->itemHint) !== '' ? trim($this->itemHint) : null,
                    'is_active' => $this->itemActive,
                ])->save();
            }
        } else {
            FeatureItem::query()->create([
                'feature_group_id' => $this->itemGroupId,
                'title' => trim($this->itemTitle),
                'hint' => trim($this->itemHint) !== '' ? trim($this->itemHint) : null,
                'sort_order' => (int) FeatureItem::query()->where('feature_group_id', $this->itemGroupId)->max('sort_order') + 1,
                'is_active' => $this->itemActive,
            ]);
        }

        $this->itemModalOpen = false; // NOT closeItemModal() — save must render the new list
        $this->editingItemId = null;
        $this->dispatch('panel-toast', message: $wasEditing ? 'امکان به‌روزرسانی شد.' : 'امکان جدید اضافه شد.');
    }

    public function closeItemModal(): void
    {
        $this->skipRender();
        $this->itemModalOpen = false;
        $this->editingItemId = null;
    }

    /* ─────────────── toggles ─────────────── */

    public function toggleGroup(int $id): void
    {
        $group = FeatureGroup::query()->find($id);

        if ($group) {
            $group->update(['is_active' => ! $group->is_active]);
        }
    }

    public function toggleItem(int $id): void
    {
        $item = FeatureItem::query()->find($id);

        if ($item) {
            $item->update(['is_active' => ! $item->is_active]);
        }
    }

    /* ─────────────── reordering ─────────────── */

    public function moveGroupUp(int $id): void
    {
        $this->swapGroupOrder($id, -1);
    }

    public function moveGroupDown(int $id): void
    {
        $this->swapGroupOrder($id, +1);
    }

    private function swapGroupOrder(int $id, int $dir): void
    {
        $groups = $this->groups->values();
        $index = $groups->search(fn ($g) => $g->id === $id);

        if ($index === false || $index + $dir < 0 || $index + $dir >= $groups->count()) {
            return;
        }

        [$a, $b] = [$groups[$index], $groups[$index + $dir]];
        [$a->sort_order, $b->sort_order] = [$b->sort_order, $a->sort_order];
        $a->save();
        $b->save();
    }

    public function moveItemUp(int $id): void
    {
        $this->swapItemOrder($id, -1);
    }

    public function moveItemDown(int $id): void
    {
        $this->swapItemOrder($id, +1);
    }

    private function swapItemOrder(int $id, int $dir): void
    {
        $item = FeatureItem::query()->find($id);

        if (! $item) {
            return;
        }

        $siblings = $this->groups->firstWhere('id', $item->feature_group_id)?->items->values();

        if ($siblings === null) {
            return;
        }

        $index = $siblings->search(fn ($i) => $i->id === $id);

        if ($index === false || $index + $dir < 0 || $index + $dir >= $siblings->count()) {
            return;
        }

        [$a, $b] = [$siblings[$index], $siblings[$index + $dir]];
        [$a->sort_order, $b->sort_order] = [$b->sort_order, $a->sort_order];
        $a->save();
        $b->save();
    }

    /* ─────────────── deletes ─────────────── */

    public function deleteGroup(int $id): void
    {
        $group = FeatureGroup::query()->find($id);

        if (! $group) {
            return;
        }

        $count = $group->items()->count();
        $group->delete(); // items cascade via FK

        $this->dispatch('panel-toast', message: 'گروه حذف شد'.($count > 0 ? ' (با '.Fmt::toFa($count).' امکان داخلش).' : '.'));
    }

    public function deleteItem(int $id): void
    {
        FeatureItem::query()->find($id)?->delete();
        $this->dispatch('panel-toast', message: 'امکان حذف شد.');
    }

    public function render()
    {
        return view('livewire.admin.features-manager', [
            'groups' => $this->groups,
            'suggestedIcons' => $this->suggestedIcons,
        ])->title('مدیریت امکانات');
    }
}
