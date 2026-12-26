<?php

namespace App\Livewire\Seller\Support;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Seller;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Support\AdminNotifier;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Seller — «پشتیبانی» — static shell (v0.38.0 R2-6b, linked from the
 * profile page).
 *
 * NOT #[Lazy] anymore: the SHELL (header, «تیکت جدید» button, hint box and
 * the create-ticket modal with all its fields) renders inline with the
 * page HTML — client rule: «هدر، عنوان ها، متن ها، دکمه ها، فلد ها جزو
 * موارد ثابت هستند». The tickets LIST is a separate #[Lazy] child:
 * TicketsList, which streams in behind a same-height skeleton. Threads
 * open in seller.support.show (TicketShowPage — focused chat, untouched).
 *
 * Bridge (no orphaned pairs):
 *  • parent → child : submitTicket() dispatches 'ip-tickets-changed' →
 *    the child re-queries its list (the old single-render covered it).
 */
#[Layout('layouts.seller-slot')]
class TicketsPage extends Component
{
    use NotifiesOnValidation;

    public bool $createOpen = false;

    public string $subject = '';

    public string $category = 'other';

    public string $body = '';

    /* perPage / hasMore / loadMore → moved to TicketsList (lazy list child) */

    /* ── create-ticket modal ── */

    public function openCreate(): void
    {
        $this->resetErrorBag();
        $this->subject = '';
        $this->category = 'other';
        $this->body = '';
        $this->createOpen = true;
    }

    public function closeCreate(): void
    {
        // بستن مودال در کلاینت انجام شده (__ipOpen) — رندر مجدد سرور لازم نیست (v0.48.0)
        $this->skipRender();

        $this->createOpen = false;
        $this->resetErrorBag();
    }

    public function submitTicket(): void
    {
        $sellerId = (int) auth('seller')->id();

        if ($sellerId === 0) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return;
        }

        // Rate limit (v0.21.0): 5 tickets/hour per author — each ticket
        // fires an admin notification + web push, floods must not reach it.
        if (RateLimiter::tooManyAttempts('ticket-seller:'.$sellerId, 5)) {
            $this->dispatch('panel-toast', message: 'تعداد تیکت‌های شما زیاد است — بعداً تلاش کنید.', type: 'error');

            return;
        }

        RateLimiter::hit('ticket-seller:'.$sellerId);

        $this->validateWithToast(fn () => $this->validate([
            'subject' => ['required', 'string', 'min:3', 'max:120'],
            'category' => ['required', 'in:'.implode(',', array_keys(SupportTicket::CATEGORIES))],
            'body' => ['required', 'string', 'min:5', 'max:3000'],
        ], [
            'subject.required' => 'موضوع تیکت را بنویسید.',
            'subject.min' => 'موضوع تیکت حداقل ۳ کاراکتر است.',
            'subject.max' => 'موضوع تیکت حداکثر ۱۲۰ کاراکتر است.',
            'category.required' => 'دسته‌بندی تیکت را انتخاب کنید.',
            'category.in' => 'دسته‌بندی نامعتبر است.',
            'body.required' => 'متن تیکت را بنویسید.',
            'body.min' => 'متن تیکت حداقل ۵ کاراکتر است.',
            'body.max' => 'متن تیکت حداکثر ۳۰۰۰ کاراکتر است.',
        ]));

        $ticket = SupportTicket::query()->create([
            'subject' => trim($this->subject),
            'category' => $this->category,
            'status' => SupportTicket::STATUS_OPEN,
            'ticketable_type' => Seller::class,
            'ticketable_id' => $sellerId,
            'last_reply_at' => now(),
        ]);

        SupportTicketMessage::query()->create([
            'ticket_id' => $ticket->id,
            'author_type' => Seller::class,
            'author_id' => $sellerId,
            'body' => trim($this->body),
        ]);

        AdminNotifier::notify(
            'ticket.new',
            'تیکت پشتیبانی جدید از فروشنده',
            ($this->shop()?->name ?: 'فروشنده').' — '.$ticket->categoryLabel().' — '.mb_substr($ticket->subject, 0, 80),
            route('admin.tickets.show', $ticket),
            'headset',
            $ticket,
        );

        $this->createOpen = false;

        // the list lives in the #[Lazy] TicketsList child now — tell it
        // to re-query (the old single-render covered it)
        $this->dispatch('ip-tickets-changed');

        $this->dispatch('panel-toast', type: 'success', message: 'تیکت شما ثبت شد؛ پاسخ پشتیبانی در همین صفحه نمایش داده می‌شود.');
    }

    private function shop(): ?object
    {
        return auth('seller')->user()?->shop;
    }

    public function render()
    {
        $seller = auth('seller')->user();

        if (! $seller) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('seller.login'), navigate: true);

            return view('livewire.partials.seller-page-skeleton');
        }

        return view('livewire.seller.support.tickets-page', [
            'sellerId' => (int) $seller->id,
            'categories' => SupportTicket::CATEGORIES,
        ])->title('پشتیبانی');
    }
}
