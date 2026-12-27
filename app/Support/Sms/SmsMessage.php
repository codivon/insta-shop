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
     * v0.67.0 — pattern values for EVERY variable occurrence, in order of
     * appearance (positional providers — the official ملی‌پیامک docs map
     * one array slot per occurrence; the panel substitutes the same value
     * into every repeat of that variable). The owner's OTP panel patterns
     * repeat the code variable (…↵@mallona.ir #{1}) so the payload is
     * code;minutes;code — the distinct-variable payload of v0.64–v0.66 was
     * rejected by the panel with Value=-5. Built by SmsTemplates::make()
     * from the template body; empty = fall back to the distinct data map.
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
