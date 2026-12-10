<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v0.33.0 — «مجوزها» (Verifications & trust badges):
 *
 * Admin-managed entries rendered on the public site:
 *  - type=image → a badge image (uploaded or by URL) with an optional link,
 *    rendered in the storefront/landing footer (نماد اعتماد، مجوزها، لوگوهای
 *    تأییدیه) — clicking opens the certificate link.
 *  - type=html  → a raw HTML/script snippet (webmaster verification tags,
 *    third-party widget scripts) injected into <head> (or end of <body>).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifications', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('type', 12)->default('image'); // image | html
            $table->string('image_path')->nullable();     // uploaded file (public disk)
            $table->string('image_url', 500)->nullable(); // external image address
            $table->string('link', 500)->nullable();      // image badge destination
            $table->longText('code')->nullable();         // raw HTML snippet
            $table->string('position', 20)->default('head'); // html: head | body_end
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifications');
    }
};
