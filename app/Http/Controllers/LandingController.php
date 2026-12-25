<?php

namespace App\Http\Controllers;

use App\Support\Growth;
use Illuminate\Http\Request;

/**
 * Landing (v0.53.0) — the intro page got a tiny controller so the
 * acquisition funnel can record its FIRST step («چند نفر وارد صفحهٔ اصلی
 * می‌شوند؟») without touching the page itself. Analytics is wrapped in
 * try/catch inside Growth — the landing always renders.
 */
class LandingController extends Controller
{
    public function __invoke(Request $request)
    {
        Growth::trackAnonymous(Growth::LANDING_VIEW);

        return view('landing');
    }
}
