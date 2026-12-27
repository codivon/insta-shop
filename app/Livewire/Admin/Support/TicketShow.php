<?php

namespace App\Livewire\Admin\Support;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Seller;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Support\Fmt;
use App\Support\SellerNotifier;
use App\Support\Sms\SmsTemplates;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin — threaded view of ONE support ticket: reply to the
 * seller/customer, close or reopen the ticket.
 *
 * Layout «chat» mode: no page scroll — the message list is the only
 * scroller and the composer is pinned to the bottom (chat-like).
 */
#[Layout('layouts.admin-slot', ['chat' => true])]
#[Title('جزئیات تیکت')]
class TicketShow extends Component
{
    use GuardsPermissions;
    use NotifiesOnValidation;

    protected static string $permission = 'admin.tickets.show';

    public SupportTicket $ticket;

    public string $replyBody = '';

    public function mount(SupportTicket $ticket): void
    {
        // ticketable may be a Seller OR a Customer — only sellers have a
        // shop relation, so eager-load it per class (a plain
        // ticketable.shop would throw on customer tickets).
        $this->ticket = $ticket->load('messages.author');
        $this->ticket->loadMorph('ticketable', [
            Seller::class => ['shop'],
        ]);
    }

    public function submitReply(): void
    {
        $this->validateWithToast(fn () => $this->validate([
            'replyBody' => ['required', 'string', 'min:2', 'max:3000'],
        ], [
            'replyBody.required' => 'متن پاسخ را بنویسید.',
            'replyBody.min' => 'متن پاسخ حداقل ۲ کاراکتر است.',
            'replyBody.max' => 'متن پاسخ حداکثر ۳۰۰۰ کاراکتر است.',
        ]), 'ارسال پاسخ ناموفق بود');

        SupportTicketMessage::query()->create([
            'ticket_id' => $this->ticket->id,
            'author_type' => Admin::class,
            'author_id' => auth('admin')->id(),
            'body' => trim($this->replyBody),
        ]);

        $this->ticket->update([
            'status' => SupportTicket::STATUS_ANSWERED,
            'last_reply_at' => now(),
        ]);

        // notify the author on their side (seller bell; customers read it in the thread)
        if ($this->ticket->ticketable instanceof Seller) {
            SellerNotifier::notify(
                $this->ticket->ticketable,
                'ticket.reply',
                'پاسخ پشتیبانی به تیکت شما',
                mb_substr($this->ticket->subject, 0, 90),
                route('seller.support.show', $this->ticket),
                'headset',
                $this->ticket,
            );
        } elseif ($this->ticket->ticketable instanceof Customer) {
            // customers have no bell yet — keep the admin-side audit only
        }

        // v0.59.0 — «پاسخ به تیکت» SMS to the ticket author's own phone,
        // seller or customer alike (best-effort — an SMS failure never
        // breaks the reply).
        $ticketAuthor = $this->ticket->ticketable;
        $authorPhone = (string) ($ticketAuthor?->phone ?? '');

        if ($authorPhone !== '') {
            try {
                // v0.65.0 — the SMS panel can NOT fill a pattern placeholder
                // with the free-text subject; the TICKET NUMBER goes out
                // instead (Persian digits, like every other reference
                // number), matching the «تیکت شماره {ticket_id}» template.
                SmsTemplates::send('ticket.replied', $authorPhone, [
                    'ticket_id' => Fmt::toFa($this->ticket->id),
                ], $ticketAuthor instanceof Seller ? 'seller' : 'landing');
            } catch (\Throwable $e) {
                logger()->warning('ticket.replied SMS failed: '.$e->getMessage());
            }
        }

        $this->replyBody = '';
        $this->ticket->refresh()->load('messages.author');
        $this->ticket->loadMorph('ticketable', [
            Seller::class => ['shop'],
        ]);

        $this->dispatch('panel-toast', type: 'success', message: 'پاسخ ارسال شد.');
    }

    public function closeTicket(): void
    {
        $this->ticket->update(['status' => SupportTicket::STATUS_CLOSED]);
    }

    public function reopenTicket(): void
    {
        $this->ticket->update(['status' => SupportTicket::STATUS_OPEN]);
    }

    /** Author display name (store name for sellers, name for customers). */
    public function authorName(SupportTicket $ticket): string
    {
        $author = $ticket->ticketable;

        if ($author === null) {
            return '—';
        }

        if ($author instanceof Seller) {
            return (string) ($author->shop?->name ?: $author->full_name ?: '—');
        }

        return (string) ($author->full_name ?? '—');
    }

    public function render()
    {
        return view('livewire.admin.support.ticket-show');
    }
}
