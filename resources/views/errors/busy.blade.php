{{-- ═════════════════════════════════════════════════════════════════════
  errors/busy — MySQL saturation page (v0.71.0)
  Rendered by the exception handler when a request dies with
  1040 «Too many connections» / 1203 «max_user_connections» / 1226
  «exceeded … resource» AFTER the connector's backoff retries
  (App\Database\RetryingMySqlConnector) are exhausted.

  DELIBERATELY DB-FREE: every stock error shell (errors.partials.error-shell,
  maintenance503) reads Theme::resolve() / Branding — the settings table —
  and would 500 the very same way exactly when this page must render.
  Zero queries here: static Vazirmatn CSS file + inline styles + inline JS
  that re-tries the page once after 6s (the cap clears as other requests
  finish — usually the very next load is back to normal).
═══════════════════════════════════════════════════════════════════ --}}
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>سرور لحظه‌ای شلوغ است | Mallona</title>
    <link rel="stylesheet" href="/fonts/vazirmatn.css">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        :root { color-scheme: light dark; }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100dvh; display: grid; place-items: center;
            padding: 24px; font-family: Vazirmatn, Tahoma, sans-serif;
            background: #f8f6fc; color: #10091c;
        }
        .card {
            width: 100%; max-width: 430px; text-align: center;
            background: rgba(255,255,255,.85); border: 1px solid rgba(16,9,28,.08);
            border-radius: 28px; padding: 44px 32px;
            box-shadow: 0 24px 60px -24px rgba(16,9,28,.25);
        }
        .badge {
            display: inline-grid; place-items: center; width: 64px; height: 64px;
            border-radius: 20px; color: #fff; margin-bottom: 20px;
            background: linear-gradient(135deg, #6d28d9, #c026d3, #e83eaa);
            box-shadow: 0 12px 30px -10px rgba(109,40,217,.55);
        }
        h1 { margin: 0 0 10px; font-size: 20px; font-weight: 800; }
        p { margin: 0; font-size: 13.5px; line-height: 2.1; opacity: .75; }
        .dot {
            display: inline-block; width: 7px; height: 7px; border-radius: 50%;
            background: #10b981; margin-inline-start: 6px;
            animation: pulse 1.4s ease-in-out infinite;
        }
        @@keyframes pulse { 0%,100% { opacity: .35 } 50% { opacity: 1 } }
        @@media (prefers-color-scheme: dark) {
            body { background: #10091c; color: #f8f6fc; }
            .card {
                background: rgba(23,14,38,.9);
                border-color: rgba(255,255,255,.12);
            }
        }
    </style>
    <script>setTimeout(function () { location.reload(); }, 6000);</script>
</head>
<body>
    <main class="card">
        <div class="badge" aria-hidden="true">
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                 aria-hidden="true"><path d="m12 14 4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/></svg>
        </div>
        <h1>سرور لحظه‌ای شلوغ است</h1>
        <p>درخواست شما در لحظهٔ اوج ترافیک جا نشد؛ چند ثانیهٔ دیگر همین صفحه خودش دوباره تلاش می‌کند — معمولاً همان بار اول جواب می‌دهد. <span class="dot"></span></p>
    </main>
</body>
</html>
