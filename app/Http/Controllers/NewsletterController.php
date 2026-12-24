<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * v0.51.0 — public newsletter signup (landing footer).
 * Email-only, rate-limited, idempotent (re-subscribing is a silent success —
 * never leak whether an address is already on the list to avoid enumeration).
 */
class NewsletterController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
        ]);

        NewsletterSubscriber::firstOrCreate(
            ['email' => Str::of($data['email'])->lower()->trim()->toString()],
            ['source' => 'landing'],
        );

        return response()->json([
            'ok' => true,
            'message' => 'ایمیلت ثبت شد! خبرهای خوب Mallona به‌زودی می‌رسد.',
        ]);
    }
}
