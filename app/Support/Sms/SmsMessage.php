<?php

namespace App\Support\Sms;

/**
 * Value object describing an outgoing SMS.
 * Carries either a plain text body or a template + data pair —
 * every real provider delivers through a REGISTERED PATTERN
 * (کاوه‌نگار Verify/Lookup، فراز/IPPanel pattern، sms.ir UltraFast،
 * ملی‌پیامک BaseServiceNumber) so the pattern code must always ride
 * along; the plain text body is only what the test/log driver shows.
 */
class SmsMessage
{
    /** Audit anchor: which SMS template produced this message (sms_templates.key). */
    public ?string $templateKey = null;

    /** v0.58.0 — disabled template: the send is skipped entirely (audit row only). */
    public bool $suppressed = false;

    /**
     * v0.68.0 — SLOT-INDEXED pattern values for the ملی‌پیامک
     * BaseServiceNumber contract: values[n] fills the panel's variable
     * {n} (each pattern variable «یک اندیس از آرایه» — the docs + the
     * owner's live panel: payload code;minutes;code rendered
     * «کد ورود شما: 5 / اعتبار: 930118 دقیقه» — shifted). Slot 0 carries
     * a harmless filler ({0} absent ⇒ the panel drops it); slot n ≥ 1 =
     * the n-th DISTINCT variable value in first-occurrence order; the
     * panel substitutes one value into EVERY occurrence of {n} (the
     * machine line #{1} repeats the code itself). Built by
     * SmsTemplates::make(); empty = fall back to the distinct data map.
     */
    public array $patternSegments = [];

    public function __construct(
        public string $to,
        public ?string $text = null,
        public ?string $template = null,
        public array $data = [],
        public string $panel = 'landing',
    ) {}

    public static function make(string $to): static
    {
        return new static(to: $to);
    }

    public function text(string $text): static
    {
        $this->text = $text;

        return $this;
    }

    public function template(string $template, array $data = []): static
    {
        $this->template = $template;
        $this->data = $data;

        return $this;
    }

    public function panel(string $panel): static
    {
        $this->panel = $panel;

        return $this;
    }

    /** Human-readable body (used for logging / body-text providers). */
    public function body(): string
    {
        if ($this->text !== null && $this->text !== '') {
            return $this->text;
        }

        return view('sms.'.$this->template, $this->data)->render();
    }
}
