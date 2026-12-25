{{-- OTP verification SMS body (legacy fallback for body-text/test drivers —
     the live template lives in the «قالب‌های پیامک» center) --}}
سلام!
کد تأیید شما: {{ $code }}
اعتبار کد: {{ $minutes }} دقیقه
{{ \App\Support\Theme::resolve()['app_name'] }}
