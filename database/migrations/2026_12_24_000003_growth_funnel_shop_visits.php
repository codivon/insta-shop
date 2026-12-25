<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v0.53.0 — «رشد، دورهٔ معرفی و نگهداشت» — five client asks in one wave:
 *
 * ① growth_events        — the SELLER-ACQUISITION FUNNEL (لندینگ ← کلیک CTA ←
 *                          ثبت‌نام ← ساخت فروشگاه ← اولین محصول ← اولین سفارش)
 *                          so the admin sees WHERE the funnel leaks.
 * ② seller_subscriptions.campaign — tags a subscription as the intro campaign
 *                          («دورهٔ معرفی مالونا») or the follow-up trial, so
 *                          slots («اولین ۵۰-۱۰۰ فروشگاه») are countable.
 * ③ shop_visits          — daily per-shop visit counter for the seller-facing
 *                          value report («چند نفر وارد فروشگاه شدند»).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('growth_events', function (Blueprint $table) {
            $table->id();
            $table->string('event', 40);                    // landing_view|cta_click|seller_registered|shop_created|first_product|first_order
            $table->unsignedBigInteger('seller_id')->nullable(); // set once the visitor BECAME a seller
            $table->string('visitor_token', 64)->nullable()->index(); // anonymous session fingerprint (unique-visitor counting)
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->nullable();    // events are write-once — no updated_at

            $table->index(['event', 'created_at']);
            $table->index(['seller_id']);
        });

        Schema::table('seller_subscriptions', function (Blueprint $table) {
            // intro | trial | null — NULL = ordinary plan row (admin grant / wallet buy)
            $table->string('campaign', 20)->nullable()->after('source')->index();
        });

        Schema::create('shop_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('count')->default(0);
            $table->timestamps();

            $table->unique(['shop_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_visits');
        Schema::table('seller_subscriptions', function (Blueprint $table) {
            $table->dropColumn('campaign');
        });
        Schema::dropIfExists('growth_events');
    }
};
