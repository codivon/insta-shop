<?php

namespace App\Livewire\Customer\Support;

use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Customer;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Support\AdminNotifier;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Customer — «پشتیبانی» — static shell (v0.42 batch 2-b, mirror of the
 * seller TicketsPage/TicketsList split).
 *
 * NOT #[Lazy]: the SHELL (header, «تیکت جدید» button, flash toast and the
 * create-ticket modal with all its fields) renders inline with the page
 * HTML — client rule: «موارد ثابت هایی که گفتم اول کار باید لود بشه». The
 * tickets LIST is a separate #[Lazy] child: TicketsList, which streams in
 * behind a same-height skeleton. Threads open in shop.support.show
 * (CustomerTicketShowPage — untouched).
 *
 * Bridge (no orphaned pairs):
 *  • parent → child : submitTicket() dispatches 'customer-tickets-changed'
 *    → the child re-queries its list (the old single-render covered it).
 */
#[Layout('layouts.customer-slot')]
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
        $this->createOpen = false;
        $this->resetErrorBag();

        $this->skipRender(); // بستن مودال فقط فلگ است — رندر مجدد لازم نیست (v0.48.0)
    }

    public function submitTicket(): void
    {
        $customerId = (int) auth('customer')->id();

        if ($customerId === 0) {
            // نشست منقضی روی مسیر update — ریدایرکت به ورود، نه خطا
            $this->redirect(route('shop.login'), navigate: true);

            return;
        }

        // Rate limit (v0.21.0): 5 tickets/hour per author — each ticket
        // fires an admin notification + web push, floods must not reach it.
        if (RateLimiter::tooManyAttempts('ticket-customer:'.$customerId, 5)) {
            $this->dispatch('panel-toast', message: 'تعداد تیکت‌های شما زیاد است — بعداً تلاش کنید.', type: 'error');

            return;
        }

        RateLimiter::hit('ticket-customer:'.$customerId);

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
            'ticketable_type' => Customer::class,
            'ticketable_id' => $customerId,
            'last_reply_at' => now(),
        ]);

        SupportTicketMessage::query()->create([
            'ticket_id' => $ticket->id,
            'author_type' => Customer::class,
            'author_id' => $customerId,
            'body' => trim($this->body),
        ]);

        $customer = auth('customer')->user();

        AdminNotifier::notify(
            'ticket.new',
            'تیکت پشتیبانی جدید از مشتری',
            ($customer?->full_name ?: 'مشتری').' — '.$ticket->categoryLabel().' — '.mb_substr($ticket->subject, 0, 80),
            route('admin.tickets.show', $ticket),
            'headset',
            $ticket,
        );

        $this->createOpen = false;

        // the list lives in the #[Lazy] TicketsList child now — tell it
        // to re-query (the old single-render covered it)
        $this->dispatch('customer-tickets-changed');

        $this->dispatch('panel-toast', type: 'success', message: 'تیکت شما ثبت شد؛ پاسخ پشتیبانی در همین صفحه نمایش داده می‌شود.');
    }

    public function render()
    {
        return view('livewire.customer.support.tickets-page', [
            'customerId' => (int) auth('customer')->id(),
            'categories' => SupportTicket::CATEGORIES,
        ])->title('پشتیبانی');
    }
}
