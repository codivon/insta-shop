<?php

namespace Tests\Feature;

use App\Livewire\Admin\Support\TicketShow;
use App\Livewire\Customer\Support\TicketShowPage as CustomerTicketShowPage;
use App\Livewire\Seller\Support\TicketShowPage as SellerTicketShowPage;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Seller;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreatesCheckoutFixtures;
use Tests\TestCase;

/**
 * v0.77.0 — «گفتگوی تیکت باید زنده باشد».
 *
 * v0.72.0 بستِ listener فهرست را بست (تیکتِ ثبت‌شده بالای فهرست می‌نشیند)،
 * اما خودِ «صفحهٔ گفتگو» هنوز یک‌طرفه بود: پاسخِ طرف مقابل تا رفرشِ دستی
 * هرگز به نخِ باز نمی‌رسید — سه‌گانهٔ فروشنده/مشتری/ادمین هر سه همین
 * رخنه را داشتند (تنها جهتِ «ارسالِ خودم» بلافاصله دیده می‌شد).
 *
 * مکانیزم تازه: wire:poll.visible.15s="$refresh" روی ریشهٔ هر سه صفحهٔ
 * نخ. ایمنیِ همین تصمیم، سورسِ Livewire v4.4.8 (interceptAction) تضمین
 * می‌کند: وقتی اکشنِ واقعیِ کاربر در جریان است، cancel-شونده «poll» است
 * نه ارسالِ کاربر — پس کلاسِ AbortErrorِ نسخهٔ v0.17.15 (حذف pollهای
 * badge) دیگر ساختنی نیست.
 *
 * این Suite همان مسیر را از زبانِ HTTP شبیه‌سازی می‌کند: پیامِ طرفِ
 * مقابل «بعد از» باز شدنِ صفحه ثبت می‌شود و یک commit تازه (همان کاری
 * که poll هر ۱۵ ثانیه می‌کند) باید پیام را در نخ بیاورد — بدون رفرش.
 */
class TicketThreadLiveTest extends TestCase
{
    use CreatesCheckoutFixtures;
    use RefreshDatabase;

    public function test_seller_thread_polls_and_the_support_reply_lands_without_a_refresh(): void
    {
        $seller = $this->createShopFixture()['seller'];
        $ticket = $this->makeTicket(Seller::class, $seller->id);

        // is_super is NOT mass-assignable (v0.20.0) — forceFill is the only door
        $admin = Admin::create([
            'name' => 'مدیر آزمون',
            'email' => 'thread-seller@local.test',
            'password' => 'Adm!n-Test-1405',
        ])->forceFill(['is_super' => true]);
        $admin->save();

        $this->actingAs($seller, 'seller');

        // the seller thread page is #[Lazy] — the FIRST paint is a skeleton and
        // the real DOM (with the poll) only exists once the browser resumes it;
        // the poll itself also only starts post-resume, so assert the loaded state
        Livewire::withoutLazyLoading();

        $component = Livewire::test(SellerTicketShowPage::class, ['ticket' => $ticket]);

        // the page carries the live-thread poll and shows the thread itself
        $component->assertSee('wire:poll.visible.15s');
        $component->assertSee('تیکت آزمون');

        // the support answer arrives AFTER the seller opened the thread…
        $this->actingAs($admin, 'admin');
        $this->postReply($ticket, Admin::class, $admin->id, 'پاسخ پشتیبانی آزمون');

        // …the poll's next commit (a plain $refresh) must surface it — no reload
        $component->call('$refresh')
            ->assertSee('پاسخ پشتیبانی آزمون')
            ->assertSee('پاسخ داده شد');
    }

    public function test_customer_thread_polls_and_the_support_reply_lands_without_a_refresh(): void
    {
        $customer = $this->createCustomerFixture();
        $ticket = $this->makeTicket(Customer::class, $customer->id);

        // is_super is NOT mass-assignable (v0.20.0) — forceFill is the only door
        $admin = Admin::create([
            'name' => 'مدیر آزمون',
            'email' => 'thread-customer@local.test',
            'password' => 'Adm!n-Test-1405',
        ])->forceFill(['is_super' => true]);
        $admin->save();

        $this->actingAs($customer, 'customer');

        $component = Livewire::test(CustomerTicketShowPage::class, ['ticket' => $ticket]);

        $component->assertSee('wire:poll.visible.15s');
        $component->assertSee('تیکت آزمون');

        $this->actingAs($admin, 'admin');
        $this->postReply($ticket, Admin::class, $admin->id, 'پاسخ پشتیبانی آزمون');

        $component->call('$refresh')->assertSee('پاسخ پشتیبانی آزمون');
    }

    public function test_admin_thread_polls_and_the_seller_reply_lands_without_a_refresh(): void
    {
        $seller = $this->createShopFixture()['seller'];
        $ticket = $this->makeTicket(Seller::class, $seller->id);

        // is_super is NOT mass-assignable (v0.20.0) — forceFill is the only door
        $admin = Admin::create([
            'name' => 'مدیر آزمون',
            'email' => 'thread-admin@local.test',
            'password' => 'Adm!n-Test-1405',
        ])->forceFill(['is_super' => true]);
        $admin->save();

        $this->actingAs($admin, 'admin');

        $component = Livewire::test(TicketShow::class, ['ticket' => $ticket]);

        $component->assertSee('wire:poll.visible.15s');
        $component->assertSee('تیکت آزمون');

        // the seller replies AFTER the admin opened the thread…
        $this->actingAs($seller, 'seller');
        $this->postReply($ticket, Seller::class, $seller->id, 'پاسخ فروشندهٔ آزمون');

        // …and the admin's next poll commit surfaces it in the open thread
        $component->call('$refresh')
            ->assertSee('پاسخ فروشندهٔ آزمون')
            ->assertSee('تیکت آزمون');
    }

    /** Register one thread message with an explicit author (no panel auth needed). */
    private function postReply(SupportTicket $ticket, string $authorType, int $authorId, string $body): void
    {
        SupportTicketMessage::query()->create([
            'ticket_id' => $ticket->id,
            'author_type' => $authorType,
            'author_id' => $authorId,
            'body' => $body,
        ]);

        $ticket->update([
            'status' => $authorType === Admin::class
                ? SupportTicket::STATUS_ANSWERED
                : SupportTicket::STATUS_OPEN,
            'last_reply_at' => now(),
        ]);
    }

    private function makeTicket(string $type, int $id): SupportTicket
    {
        return SupportTicket::create([
            'subject' => 'تیکت آزمون',
            'category' => 'other',
            'status' => SupportTicket::STATUS_OPEN,
            'ticketable_type' => $type,
            'ticketable_id' => $id,
            'last_reply_at' => now(),
        ]);
    }
}
