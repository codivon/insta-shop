<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SellerVerificationFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * v0.84.0 — the ADMIN previews one uploaded verification document
 * (اسکن کارت ملی/مجوز) from the seller-detail «احراز هویت» card.
 *
 * Files live on the PRIVATE `local` disk — never web-accessible. This
 * route streams them INLINE (so <img> can render the scan) behind the
 * admin panel.auth + admin.permission guard of the admin group.
 */
class VerificationFileView extends Controller
{
    public function __invoke(SellerVerificationFile $file): StreamedResponse
    {
        abort_if($file->type !== 'image' || ! $file->file_path, 404, 'فایل یافت نشد.');

        abort_unless(Storage::disk('local')->exists($file->file_path), 404, 'فایل روی دیسک یافت نشد.');

        return Storage::disk('local')->response($file->file_path, null, [
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
