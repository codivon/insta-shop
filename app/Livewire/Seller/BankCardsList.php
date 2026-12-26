<?php

namespace App\Livewire\Seller;

use App\Models\BankCard;
use Illuminate\Support\Collection;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * فهرست کارت‌های بانکی فروشنده — فرزند #[Lazy] جدا از پوستهٔ صفحهٔ
 * BankCardsPage (الگوی تأییدشدهٔ ProfilePage + ProfileStats، بچ R2-6b).
 *
 * The page shell (header, add-card button, add-card modal fields) renders
 * INSTANTLY with the page HTML; only this data list streams in after page
 * load behind a same-height skeleton. The add-card modal is bound to the
 * PARENT's state ($wire.addOpen / submitCard) so it stays there; this child
 * owns the list + its row actions (delete confirm, set default).
 *
 * Null-seller guard: #[Lazy] children render via /livewire/update which
 * BYPASSES panel.auth → expired session must redirect to login (the
 * ProfileStats precedent) instead of TypeError-ing.
 */
#[Lazy]
class BankCardsList extends Component
{
    public int $sellerId = 0;

    public ?int $confirmDeleteId = null;

    public function mount(int $sellerId): void
    {
        $this->sellerId = $sellerId;
    }

    public function placeholder()
    {
        return view('livewire.partials.bank-cards-list-skeleton');
    }

    /* ───────────────────────── actions ───────────────────────── */

    public function askDelete(int $cardId): void
    {
        $this->confirmDeleteId = $cardId;
    }

    public function cancelDelete(): void
    {
        $this->confirmDeleteId = null;
    }

    public function deleteCard(int $cardId): void
    {
        $card = BankCard::query()
            ->where('seller_id', $this->sellerId)
            ->find($cardId);

        if ($card) {
            $wasDefault = $card->is_default;
            $card->delete();

            // promote the first remaining card when the default is gone
            if ($wasDefault) {
                BankCard::query()
                    ->where('seller_id', $this->sellerId)
                    ->orderBy('id')
                    ->first()
                    ?->update(['is_default' => true]);
            }
        }

        unset($this->cards); // bust the per-request computed cache

        $this->confirmDeleteId = null;

        $this->dispatch('panel-toast', type: 'success', message: 'کارت حذف شد.');

        // the shell's «X از ۵» counter + empty-state warning live on the
        // parent — let it re-render (flash is readable in the same request)
        $this->dispatch('ip-cards-count-changed');
    }

    public function makeDefault(int $cardId): void
    {
        BankCard::query()
            ->where('seller_id', $this->sellerId)
            ->update(['is_default' => false]);

        BankCard::query()
            ->where('seller_id', $this->sellerId)
            ->whereKey($cardId)
            ->update(['is_default' => true]);

        unset($this->cards);

        $this->dispatch('panel-toast', type: 'success', message: 'کارت پیش‌فرض برداشت تغییر کرد. ✅');

        $this->dispatch('ip-cards-count-changed');
    }

    /** The parent's add-card modal created a card → re-query the list. */
    #[On('ip-cards-changed')]
    public function refreshList(): void
    {
        unset($this->cards); // bust the per-request computed cache
    }

    /* ───────────────────────── data ───────────────────────── */

    public function getCardsProperty(): Collection
    {
        return BankCard::query()
            ->where('seller_id', $this->sellerId)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه TypeError
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.bank-cards-list-skeleton');
        }

        return view('livewire.seller.bank-cards-list', [
            'cards' => $this->cards,
        ]);
    }
}
