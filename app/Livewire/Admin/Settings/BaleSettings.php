<?php

namespace App\Livewire\Admin\Settings;

use App\Livewire\Admin\Concerns\GuardsPermissions;
use App\Livewire\Concerns\NotifiesOnValidation;
use App\Models\Setting;
use App\Models\SmsTemplate;
use App\Support\ActivityLogger;
use App\Support\Bale\BaleService;
use App\Support\Sms\SmsTemplates;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Admin — «ربات بله» (v0.94.0): the Bale messenger bot as the SECOND
 * notification channel beside SMS, on ONE page as the owner asked
 * («یک صفحه هم برای بله در تنظیمات مدیریت میخوایم… و پیام‌ها دقیقاً همون
 * چیزی که در قالب‌های پیامک داریم… با فعال کردن و غیرفعال کردن و امکان
 * ویرایش پیام، پیش‌فرض همون چیزی هست»).
 *
 *  ① Connection card — master enable switch, bot token (write-only
 *     secret, same contract as the SMS credentials), target chat id
 *     (manual or auto-discovered through getUpdates), a real test send
 *     and the last relay outcome.
 *  ② Messages grid — every sms_templates row (the SAME registry), each
 *     with its own Bale switch (bale_enabled) + editable Bale text
 *     (bale_body; empty state = the SMS body verbatim) + live preview
 *     + real test send to the configured chat.
 */
#[Layout('layouts.admin-slot')]
class BaleSettings extends Component
{
    use GuardsPermissions;
    use NotifiesOnValidation;

    protected static string $permission = 'admin.settings.bale';

    /* ── connection ── */
    public bool $enabled = false;

    public string $chatId = '';

    public string $token = '';

    /* ── messages grid filter ── */
    public string $search = '';

    /* ── edit modal ── */
    public bool $editOpen = false;

    public ?int $editId = null;

    public string $editKey = '';

    public string $editTitle = '';

    public string $editBody = '';

    public bool $editHasCustomBody = false;

    public bool $editEnabled = true;

    /* ── test modal ── */
    public bool $testOpen = false;

    public string $testKey = '';

    public string $testText = '';

    public function mount(): void
    {
        $this->enabled = BaleService::enabled();
        $this->chatId = BaleService::chatId();

        // SECURITY: the token is a secret — it is never hydrated back into
        // the Livewire snapshot (same contract as the SMS driver fields);
        // an empty input keeps the stored value.
        $this->token = '';
    }

    /* ───────────────────────── connection ───────────────────────── */

    public function toggleEnabled(): void
    {
        $this->enabled = ! $this->enabled;

        Setting::set('bale.enabled', $this->enabled ? '1' : '0');
        BaleService::forgetSettings();

        ActivityLogger::logSettingsChanged(
            'ربات بله '.($this->enabled ? 'فعال' : 'غیرفعال').' شد.',
            ['bale.enabled'],
            ['bale.enabled' => $this->enabled ? '1' : '0'],
        );

        $this->dispatch('panel-toast', type: 'success', message: $this->enabled
            ? 'ربات بله فعال شد'.(BaleService::configured() ? ' — پیام‌ها از همین حالا به گفتگوی تنظیم‌شده ارسال می‌شوند.' : ' — حالا توکن و شناسهٔ گفتگو را تنظیم کنید.')
            : 'ربات بله غیرفعال شد؛ هیچ پیامی در بله ارسال نمی‌شود.');
    }

    public function saveConnection(): void
    {
        $pairs = [];

        if (trim($this->chatId) !== '') {
            $chatId = str_replace(' ', '', trim($this->chatId));

            if (! preg_match('/^\-?\d+$/', $chatId)) {
                $this->addError('chatId', 'شناسهٔ گفتگو باید عددی باشد (نمونه: 123456789 یا برای گروه -987654321).');

                return;
            }

            $pairs['bale.chat_id'] = $chatId;
            $this->chatId = $chatId;
        }

        // write-only secret: an empty input keeps the stored token
        if (trim($this->token) !== '') {
            if (! preg_match('/^\d{6,12}:[A-Za-z0-9_\-]{30,}$/', trim($this->token))) {
                $this->addError('token', 'توکن ربات معتبر نیست — توکن بله شبیه «123456789:AAAAAAAA...» است و از @BotFather گرفته می‌شود.');

                return;
            }

            $pairs['bale.token'] = trim($this->token);
        }

        if ($pairs === []) {
            $this->dispatch('panel-toast', type: 'info', message: 'چیز جدیدی برای ذخیره نبود — توکن و شناسهٔ گفتگو را وارد کنید.');

            return;
        }

        $snapshot = ActivityLogger::settingsSnapshot(array_keys($pairs));

        Setting::setMany($pairs);
        BaleService::forgetSettings();

        ActivityLogger::logSettingsChanged('اعتبارنامهٔ ربات بله ویرایش شد.', $snapshot, $pairs);

        $this->token = ''; // never echo the secret back

        $this->dispatch('panel-toast', type: 'success', message: 'اتصال ربات بله ذخیره شد.'.(! BaleService::configured() ? ' برای شروع، کلید ربات را هم روشن کنید.' : ''));
    }

    /** «دریافت خودکار شناسهٔ گفتگو» — reads the bot's getUpdates. */
    public function discoverChatId(): void
    {
        $result = BaleService::discoverChatId();

        if ($result['ok']) {
            $this->chatId = $result['chat_id'];

            $this->dispatch('panel-toast', type: 'success', message: 'شناسهٔ گفتگو پیدا شد'.($result['title'] !== '' ? ' («'.$result['title'].'»)' : '').' — دکمهٔ «ذخیرهٔ اتصال» را بزنید.');
        } else {
            $this->dispatch('panel-toast', type: 'error', message: $result['error']);
        }
    }

    public function sendTest(): void
    {
        if (! BaleService::configured()) {
            $this->dispatch('panel-toast', type: 'error', message: 'اول قابلیت ربات را روشن کنید، توکن بدهید و شناسهٔ گفتگو را ذخیره کنید.');

            return;
        }

        $this->validateWithToast(fn () => $this->validate([
            'testText' => ['required', 'min:2', 'max:4000'],
        ], [
            'testText.required' => 'متن پیام آزمایشی را وارد کنید.',
        ]));

        $result = BaleService::testSend($this->testText);

        if ($result['ok']) {
            $this->dispatch('panel-toast', type: 'success', message: 'پیام آزمایشی با موفقیت در بله ارسال شد — گفتگوی تنظیم‌شده را چک کنید.');
            $this->reset('testText');
        } else {
            $this->dispatch('panel-toast', type: 'error', message: 'ارسال آزمایشی ناموفق بود: '.($result['error'] ?: 'خطای ناشناخته'));
        }
    }

    /* ───────────────────────── messages grid ───────────────────────── */

    public function templates(): Collection
    {
        $order = array_keys(SmsTemplates::GROUPS);

        return SmsTemplate::query()->get()
            ->sort(function (SmsTemplate $a, SmsTemplate $b) use ($order) {
                $ga = array_search($a->group, $order, true) ?: 99;
                $gb = array_search($b->group, $order, true) ?: 99;

                return [$ga, $a->key] <=> [$gb, $b->key];
            })
            ->values();
    }

    public function filtered(): Collection
    {
        $q = $this->templates();

        if (trim($this->search) === '') {
            return $q;
        }

        $needle = mb_strtolower(trim($this->search));

        return $q->filter(fn (SmsTemplate $t) => str_contains(mb_strtolower($t->title), $needle)
            || str_contains(mb_strtolower($t->key), $needle)
            || str_contains(mb_strtolower((string) ($t->bale_body ?? $t->body)), $needle))->values();
    }

    public function toggleTemplate(int $id): void
    {
        $tpl = SmsTemplate::query()->findOrFail($id);
        $tpl->bale_enabled = ! $tpl->bale_enabled;
        $tpl->save();

        SmsTemplates::flush($tpl->key);

        $this->dispatch('panel-toast', type: 'success', message: ($tpl->bale_enabled ? 'پیام «' : 'پیام «').$tpl->title.'» در بله '.($tpl->bale_enabled ? 'فعال' : 'غیرفعال').' شد.');
    }

    /* ── edit modal ── */

    public function openEdit(int $id): void
    {
        $tpl = SmsTemplate::query()->findOrFail($id);

        $this->editId = $tpl->id;
        $this->editKey = $tpl->key;
        $this->editTitle = $tpl->title;
        $this->editBody = (string) ($tpl->bale_body ?? '');
        $this->editHasCustomBody = (string) ($tpl->bale_body ?? '') !== '';
        $this->editEnabled = $tpl->bale_enabled;

        $this->resetErrorBag();
        $this->editOpen = true;
    }

    public function closeEdit(): void
    {
        $this->skipRender();
        $this->editOpen = false;
        $this->reset(['editId', 'editKey', 'editTitle', 'editBody', 'editHasCustomBody', 'editEnabled']);
        $this->resetErrorBag();
    }

    public function editVariables(): array
    {
        return SmsTemplate::query()->find($this->editId)?->variables ?? [];
    }

    /** Live preview: the edited text, or the SMS body when no Bale text set. */
    public function editPreview(): string
    {
        $sample = SmsTemplate::query()->find($this->editId)?->sample_data ?? [];

        $data = array_merge(['app_name' => (string) Setting::get('theme.app_name', 'Mallona')], $sample);

        $body = trim($this->editBody) !== '' ? $this->editBody : (string) (SmsTemplate::query()->find($this->editId)?->body ?? '');

        $pairs = [];

        foreach ($this->editVariables() as $var) {
            $pairs['{'.$var.'}'] = (string) ($data[$var] ?? '{'.$var.'}');
        }

        if (isset($data['app_name'])) {
            $pairs['{app_name}'] = (string) $data['app_name'];
        }

        return strtr($body, $pairs);
    }

    public function saveTemplate(): void
    {
        $this->validateWithToast(fn () => $this->validate([
            'editBody' => ['nullable', 'min:2', 'max:3000'],
        ], [
            'editBody.min' => 'متن پیام باید حداقل ۲ کاراکتر باشد — برای بازگشت به متن پیامک، خالی‌اش بگذارید.',
        ]));

        $tpl = SmsTemplate::query()->findOrFail($this->editId);

        $custom = trim($this->editBody) !== '';

        $tpl->bale_body = $custom ? $this->editBody : null;
        $tpl->bale_enabled = $this->editEnabled;
        $tpl->save();

        SmsTemplates::flush($tpl->key);

        $this->editOpen = false;
        $this->reset(['editId', 'editKey', 'editTitle', 'editBody', 'editHasCustomBody', 'editEnabled']);

        $this->dispatch('baletpl-close-edit');

        $this->dispatch('panel-toast', type: 'success', message: $custom
            ? 'متن بلهٔ «'.$tpl->title.'» ذخیره شد.'
            : 'متن بلهٔ «'.$tpl->title.'» به متن پیامک بازگشت (پیش‌فرض).');
    }

    /* ── test modal ── */

    public function openTest(string $key, bool $fromEdit = false): void
    {
        $this->testKey = $key;
        $this->testText = SmsTemplates::preview($key);

        if ($fromEdit) {
            $this->editOpen = false;
        }

        $this->resetErrorBag();
        $this->testOpen = true;
    }

    public function closeTest(): void
    {
        $this->skipRender();
        $this->testOpen = false;
        $this->reset(['testKey', 'testText']);
        $this->resetErrorBag();
    }

    public function sendTemplateTest(): void
    {
        if (! BaleService::configured()) {
            $this->dispatch('panel-toast', type: 'error', message: 'اول قابلیت ربات را روشن کنید، توکن بدهید و شناسهٔ گفتگو را ذخیره کنید.');

            return;
        }

        $this->validateWithToast(fn () => $this->validate([
            'testText' => ['required', 'min:2', 'max:4000'],
        ], [
            'testText.required' => 'متن پیام آزمایشی را وارد کنید.',
        ]));

        $result = BaleService::testSend($this->testText);

        $this->testOpen = false;
        $this->reset(['testKey', 'testText']);

        $this->dispatch('baletpl-close-test');

        if ($result['ok']) {
            $this->dispatch('panel-toast', type: 'success', message: 'پیام آزمایشی در بله ارسال شد — گفتگوی تنظیم‌شده را چک کنید.');
        } else {
            $this->dispatch('panel-toast', type: 'error', message: 'ارسال آزمایشی ناموفق بود: '.($result['error'] ?: 'خطای ناشناخته'));
        }
    }

    /* ───────────────────────── view data ───────────────────────── */

    public function lastSend(): ?array
    {
        return BaleService::lastSend();
    }

    public function render()
    {
        return view('livewire.admin.settings.bale-settings', [
            'templates' => $this->filtered(),
            'hasToken' => BaleService::hasToken(),
            'configured' => BaleService::configured(),
            'last' => $this->lastSend(),
        ])->title('ربات بله')
            ->layout('layouts.admin-slot', ['breadcrumb' => 'مدیریت کل — تنظیمات — ربات بله']);
    }
}
