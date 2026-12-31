<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\SellerVerificationFile;
use App\Models\Shop;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * v0.84.0 — the seller previews THEIR OWN uploaded verification document
 * (the small thumbnail on «اطلاعات شخصی»).
 *
 * Ownership is enforced against the seller's shop row — same contract as
 * ProductFileDownload. Files live on the PRIVATE `local` disk and stream
 * INLINE behind the seller panel.auth guard.
 */
class VerificationFileView extends Controller
{
    public function __invoke(SellerVerificationFile $file): StreamedResponse
    {
        $verification = $file->verification;

        $shop = Shop::query()->where('seller_id', auth('seller')->id())->first();

        abort_if(
            ! $shop || ! $verification || $verification->seller_id !== $shop->seller_id,
            404,
            'فایل یافت نشد.',
        );

        abort_if($file->type !== 'image' || ! $file->file_path, 404, 'فایل یافت نشد.');

        abort_unless(Storage::disk('local')->exists($file->file_path), 404, 'فایل روی دیسک یافت نشد.');

        return Storage::disk('local')->response($file->file_path, null, [
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
