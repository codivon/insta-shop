<?php

namespace App\Http\Controllers;

use App\Support\Growth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Growth CTA beacon (v0.53.0) — receives navigator.sendBeacon() pings from
 * the landing «ساخت فروشگاه» buttons (fire-and-forget: the browser must
 * navigate away without waiting). Funnel step 2: «چند نفر روی شروع ثبت‌نام
 * کلیک می‌کنند؟». Rate-limited + session-deduped inside Growth::trackAnonymous.
 */
class GrowthCtaController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Growth::trackAnonymous(Growth::CTA_CLICK);

        return response('ok', 204);
    }
}
