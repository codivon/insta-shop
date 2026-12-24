{{-- OTP verification SMS body (body-text providers + log driver) --}}
سلام!
کد تأیید شما در {{ \App\Support\Theme::resolve()['app_name'] }}: {{ $code }}
اعتبار کد: {{ $minutes }} دقیقه
